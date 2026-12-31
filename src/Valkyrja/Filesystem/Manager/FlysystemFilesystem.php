<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Filesystem\Manager;

use Closure;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperationFailed;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\WhitespacePathNormalizer;
use Override;
use RuntimeException;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemResourceReadException;

use function array_any;
use function array_map;
use function array_slice;
use function explode;
use function str_contains;
use function str_starts_with;
use function stream_get_meta_data;

class FlysystemFilesystem implements FilesystemContract
{
    public function __construct(
        protected FilesystemOperator $flysystem
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function exists(string $path): bool
    {
        // An adapter can refuse a question about an empty path, and the root is no file
        return ! $this->isRoot($path) && $this->flysystem->fileExists($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function read(string $path): string
    {
        if ($this->isRoot($path)) {
            throw UnableToReadFile::fromLocation($path, 'The path is empty');
        }

        return $this->flysystem->read($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function write(string $path, string $contents): bool
    {
        return $this->attempt(function () use ($path, $contents): bool {
            if ($this->exists($path) || ! $this->canHoldFile($path)) {
                return false;
            }

            $this->flysystem->write($path, $contents);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function writeStream(string $path, $resource): bool
    {
        return $this->attempt(function () use ($path, $resource): bool {
            if ($this->exists($path) || ! $this->canHoldFile($path)) {
                return false;
            }

            $this->validateResource($resource);

            $this->flysystem->writeStream($path, $resource);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function update(string $path, string $contents): bool
    {
        return $this->attempt(function () use ($path, $contents): bool {
            if (! $this->exists($path)) {
                return false;
            }

            $this->flysystem->write($path, $contents);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function updateStream(string $path, $resource): bool
    {
        return $this->attempt(function () use ($path, $resource): bool {
            if (! $this->exists($path)) {
                return false;
            }

            $this->validateResource($resource);

            $this->flysystem->writeStream($path, $resource);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function put(string $path, string $contents): bool
    {
        return $this->attempt(function () use ($path, $contents): bool {
            if (! $this->exists($path) && ! $this->canHoldFile($path)) {
                return false;
            }

            $this->flysystem->write($path, $contents);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function putStream(string $path, $resource): bool
    {
        return $this->attempt(function () use ($path, $resource): bool {
            if (! $this->exists($path) && ! $this->canHoldFile($path)) {
                return false;
            }

            $this->validateResource($resource);

            $this->flysystem->writeStream($path, $resource);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function rename(string $path, string $newPath): bool
    {
        return $this->attempt(function () use ($path, $newPath): bool {
            $from = $this->getNormalizedPath($path);
            $to   = $this->getNormalizedPath($newPath);

            if ($from === '' || $from === $to || ! $this->canHoldFile($to)) {
                return false;
            }

            if ($this->exists($from)) {
                $this->flysystem->move($from, $to);

                return true;
            }

            if (
                str_starts_with($to, "$from/")
                || ! $this->flysystem->directoryExists($from)
                || $this->exists($to)
            ) {
                return false;
            }

            $this->renameDirectory($from, $to);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function copy(string $path, string $newPath): bool
    {
        return $this->attempt(function () use ($path, $newPath): bool {
            if (
                ! $this->exists($path)
                || $this->getNormalizedPath($path) === $this->getNormalizedPath($newPath)
                || ! $this->canHoldFile($newPath)
            ) {
                return false;
            }

            $this->flysystem->copy($path, $newPath);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function delete(string $path): bool
    {
        return $this->attempt(function () use ($path): bool {
            if (! $this->exists($path)) {
                return false;
            }

            $this->flysystem->delete($path);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function metadata(string $path): array
    {
        // The size comes first, because a missing file fails here, and not as an unknown mime type
        $size = $this->size($path);

        return [
            'mimetype'   => $this->getKnownMimetype($path),
            'size'       => $size,
            'visibility' => $this->visibility($path)->value,
        ];
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function mimetype(string $path): string
    {
        if ($this->isRoot($path)) {
            throw UnableToRetrieveMetadata::mimeType($path, 'The path is empty');
        }

        return $this->flysystem->mimeType($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function size(string $path): int
    {
        if ($this->isRoot($path)) {
            throw UnableToRetrieveMetadata::fileSize($path, 'The path is empty');
        }

        return $this->flysystem->fileSize($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function timestamp(string $path): int
    {
        if ($this->isRoot($path)) {
            throw UnableToRetrieveMetadata::lastModified($path, 'The path is empty');
        }

        return $this->flysystem->lastModified($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function visibility(string $path): Visibility
    {
        if ($this->isRoot($path)) {
            throw UnableToRetrieveMetadata::visibility($path, 'The path is empty');
        }

        return Visibility::from($this->flysystem->visibility($path));
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function setVisibility(string $path, Visibility $visibility): bool
    {
        return $this->attempt(function () use ($path, $visibility): bool {
            if (! $this->isChangeable($path)) {
                return false;
            }

            $this->flysystem->setVisibility($path, $visibility->value);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function setVisibilityPublic(string $path): bool
    {
        return $this->setVisibility($path, Visibility::PUBLIC);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function setVisibilityPrivate(string $path): bool
    {
        return $this->setVisibility($path, Visibility::PRIVATE);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function createDir(string $path): bool
    {
        return $this->attempt(function () use ($path): bool {
            $directory = $this->getNormalizedPath($path);

            if ($directory === '' || $this->exists($directory) || $this->isUnderFile($directory)) {
                return false;
            }

            $this->makeDirectory($directory);

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function deleteDir(string $path): bool
    {
        return $this->attempt(function () use ($path): bool {
            // The root is a directory too, and it always stays
            if ($this->isRoot($path) || ! $this->flysystem->directoryExists($path)) {
                return false;
            }

            try {
                $this->flysystem->deleteDirectory($path);
            } catch (RuntimeException) {
                // The local adapter lets the exception of PHP through for a directory that it cannot open
                return false;
            }

            return true;
        });
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     *
     * @psalm-suppress MixedReturnTypeCoercion
     */
    #[Override]
    public function listContents(string $directory = '', bool $recursive = false): array
    {
        return array_map(
            /**
             * @return array<string, string|int>
             */
            static fn (StorageAttributes $attributes): array => (array) $attributes->jsonSerialize(),
            $this->flysystem->listContents($directory, $recursive)->toArray()
        );
    }

    /**
     * @inheritDoc
     */
    public function getFlysystem(): FilesystemOperator
    {
        return $this->flysystem;
    }

    /**
     * Make a change, and report whether it went.
     *
     * @param Closure(): bool $change Makes the change, and returns false when the path does not allow it
     *
     * @throws FilesystemException
     */
    protected function attempt(Closure $change): bool
    {
        try {
            return $change();
        } catch (FilesystemOperationFailed) {
            return false;
        }
    }

    /**
     * Validate that a resource can be read.
     *
     * @param resource $resource The resource
     *
     * @throws FilesystemResourceReadException
     */
    protected function validateResource($resource): void
    {
        $mode = stream_get_meta_data($resource)['mode'];

        if (! str_contains($mode, 'r') && ! str_contains($mode, '+')) {
            throw new FilesystemResourceReadException('The provided resource is not open for reading');
        }
    }

    /**
     * Get a file's mime type, or null when the adapter cannot tell it.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function getKnownMimetype(string $path): string|null
    {
        try {
            return $this->mimetype($path);
        } catch (UnableToRetrieveMetadata $exception) {
            // An adapter gives a reason or a cause for a failure, and neither for a type that it cannot tell
            if ($exception->reason() !== '' || $exception->getPrevious() !== null) {
                throw $exception;
            }

            return null;
        }
    }

    /**
     * Move a directory and everything under it.
     *
     * @param string $from The normalized path of the directory
     * @param string $to   The normalized new path, which holds nothing
     *
     * @throws FilesystemException
     */
    protected function renameDirectory(string $from, string $to): void
    {
        $this->flysystem->move($from, $to);
    }

    /**
     * Make a directory, and each missing directory of its path.
     *
     * @param string $path The normalized path, which holds no file
     *
     * @throws FilesystemException
     */
    protected function makeDirectory(string $path): void
    {
        // Flysystem resets the visibility of a directory that exists
        if (! $this->flysystem->directoryExists($path)) {
            $this->makeMissingDirectory($path);
        }
    }

    /**
     * Make a directory that did not exist when it was checked.
     *
     * @param string $path The normalized path, which holds no file
     *
     * @throws FilesystemException
     */
    protected function makeMissingDirectory(string $path): void
    {
        try {
            $this->flysystem->createDirectory($path);
        } catch (UnableToCreateDirectory $exception) {
            // Another request can have made the directory since the check
            if (! $this->flysystem->directoryExists($path)) {
                throw $exception;
            }
        }
    }

    /**
     * Determine whether a path can hold a file: it is no directory, and it is not under a file.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function canHoldFile(string $path): bool
    {
        $normalized = $this->getNormalizedPath($path);

        return $normalized !== ''
            && ! $this->flysystem->directoryExists($normalized)
            && ! $this->isUnderFile($normalized);
    }

    /**
     * Determine whether a path runs through a file.
     *
     * @param string $path The normalized path
     *
     * @throws FilesystemException
     */
    protected function isUnderFile(string $path): bool
    {
        return array_any($this->getParents($path), $this->flysystem->fileExists(...));
    }

    /**
     * Get each directory above a path, from the root down.
     *
     * @param string $path The normalized path
     *
     * @return list<string>
     */
    protected function getParents(string $path): array
    {
        $parents = [];
        $parent  = '';

        foreach (array_slice(explode('/', $path), 0, -1) as $segment) {
            $parent .= $parent === '' ? $segment : "/$segment";

            $parents[] = $parent;
        }

        return $parents;
    }

    /**
     * Determine whether a path names the root.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function isRoot(string $path): bool
    {
        return $this->getNormalizedPath($path) === '';
    }

    /**
     * Get the one spelling of a path, so that two paths can be compared.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function getNormalizedPath(string $path): string
    {
        return new WhitespacePathNormalizer()->normalizePath($path);
    }

    /**
     * Determine whether a path holds something that can change its visibility.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function isChangeable(string $path): bool
    {
        // An adapter can refuse to change its root, so none of them does
        return ! $this->isRoot($path) && $this->flysystem->has($path);
    }
}
