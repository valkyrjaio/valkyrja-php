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

use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use League\Flysystem\UnableToRetrieveMetadata;
use Override;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;

use function array_map;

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
        return $this->flysystem->has($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function read(string $path): string
    {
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
        if ($this->flysystem->fileExists($path)) {
            return false;
        }

        $this->flysystem->write($path, $contents);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function writeStream(string $path, $resource): bool
    {
        if ($this->flysystem->fileExists($path)) {
            return false;
        }

        $this->flysystem->writeStream($path, $resource);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function update(string $path, string $contents): bool
    {
        if (! $this->flysystem->fileExists($path)) {
            return false;
        }

        $this->flysystem->write($path, $contents);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function updateStream(string $path, $resource): bool
    {
        if (! $this->flysystem->fileExists($path)) {
            return false;
        }

        $this->flysystem->writeStream($path, $resource);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function put(string $path, string $contents): bool
    {
        $this->flysystem->write($path, $contents);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function putStream(string $path, $resource): bool
    {
        $this->flysystem->writeStream($path, $resource);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function rename(string $path, string $newPath): bool
    {
        if (! $this->isChangeable($path) || $this->flysystem->directoryExists($newPath)) {
            return false;
        }

        $this->flysystem->move($path, $newPath);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function copy(string $path, string $newPath): bool
    {
        if (! $this->flysystem->fileExists($path) || $this->flysystem->directoryExists($newPath)) {
            return false;
        }

        $this->flysystem->copy($path, $newPath);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function delete(string $path): bool
    {
        $this->flysystem->delete($path);

        return true;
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
        if (! $this->isChangeable($path)) {
            return false;
        }

        $this->flysystem->setVisibility($path, $visibility->value);

        return true;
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
        $this->flysystem->createDirectory($path);

        return true;
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function deleteDir(string $path): bool
    {
        $this->flysystem->deleteDirectory($path);

        return true;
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
     * Determine whether a path holds something that can be renamed or change its visibility.
     *
     * @param string $path The path
     *
     * @throws FilesystemException
     */
    protected function isChangeable(string $path): bool
    {
        return $this->exists($path);
    }
}
