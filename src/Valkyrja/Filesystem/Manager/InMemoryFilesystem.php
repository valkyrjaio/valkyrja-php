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

use Override;
use Valkyrja\Filesystem\Data\InMemoryFile;
use Valkyrja\Filesystem\Data\InMemoryMetadata;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemResourceReadException;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemUnableToReadContentsException;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemUnableToRetrieveMetadataException;

use function feof;
use function fread;
use function rtrim;
use function str_contains;
use function str_starts_with;
use function strlen;
use function substr;
use function time;

class InMemoryFilesystem implements FilesystemContract
{
    /**
     * @var array<string, InMemoryFile>
     */
    protected array $files = [];

    public function __construct(
        InMemoryFile ...$files
    ) {
        foreach ($files as $file) {
            $this->files[$file->name] = $file;
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function exists(string $path): bool
    {
        return isset($this->files[$path]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function read(string $path): string
    {
        return $this->files[$path]->contents
            ?? throw new FilesystemUnableToReadContentsException("Error reading file contents for $path");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function write(string $path, string $contents): bool
    {
        if ($this->exists($path)) {
            return false;
        }

        return $this->store($path, $contents);
    }

    /**
     * @inheritDoc
     *
     * @param resource $resource The resource
     */
    #[Override]
    public function writeStream(string $path, $resource): bool
    {
        if ($this->exists($path)) {
            return false;
        }

        return $this->store($path, $this->readWholeResource($resource));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function update(string $path, string $contents): bool
    {
        if (! $this->exists($path)) {
            return false;
        }

        return $this->store($path, $contents);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function updateStream(string $path, $resource): bool
    {
        if (! $this->exists($path)) {
            return false;
        }

        return $this->store($path, $this->readWholeResource($resource));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function put(string $path, string $contents): bool
    {
        return $this->store($path, $contents);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function putStream(string $path, $resource): bool
    {
        return $this->store($path, $this->readWholeResource($resource));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function rename(string $path, string $newPath): bool
    {
        $newName = rtrim($newPath, '/');
        $files   = $this->getFilesAt($path);

        if ($newName === '' || $files === [] || $this->getFilesAt($newPath) !== [] || $this->isInDirectory($newPath, $path)) {
            return false;
        }

        foreach ($files as $file) {
            $name = $newName . substr($file->name, strlen(rtrim($path, '/')));

            unset($this->files[$file->name]);

            $this->files[$name] = new InMemoryFile($name, $file->contents, $file->metadata, $file->timestamp);
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function copy(string $path, string $newPath): bool
    {
        if (rtrim($newPath, '/') === '' || ! $this->exists($path) || $this->getFilesAt($newPath) !== []) {
            return false;
        }

        $file = $this->files[$path];

        $this->files[$newPath] = new InMemoryFile($newPath, $file->contents, clone $file->metadata, $file->timestamp);

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function delete(string $path): bool
    {
        unset($this->files[$path]);

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function metadata(string $path): array
    {
        return $this->getMetadataInternal($path)->toArray();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function mimetype(string $path): string
    {
        return $this->getMetadataInternal($path)->mimetype;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function size(string $path): int
    {
        return $this->getMetadataInternal($path)->size;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function timestamp(string $path): int
    {
        return $this->files[$path]->timestamp
            ?? throw new FilesystemUnableToRetrieveMetadataException("Error retrieving the timestamp for $path");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function visibility(string $path): Visibility
    {
        return $this->getMetadataInternal($path)->visibility;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVisibility(string $path, Visibility $visibility): bool
    {
        if (! $this->exists($path)) {
            return false;
        }

        $this->files[$path]->metadata->visibility = $visibility;

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVisibilityPublic(string $path): bool
    {
        return $this->setVisibility($path, Visibility::PUBLIC);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVisibilityPrivate(string $path): bool
    {
        return $this->setVisibility($path, Visibility::PRIVATE);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function createDir(string $path): bool
    {
        $this->files[$path] = new InMemoryFile($path, timestamp: time());

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function deleteDir(string $path): bool
    {
        foreach ($this->getFilesAt($path) as $file) {
            unset($this->files[$file->name]);
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function listContents(string|null $directory = null, bool $recursive = false): array
    {
        $directory ??= '';

        $contents = [];

        foreach ($this->files as $filePath => $file) {
            if ($this->isInDirectory($filePath, $directory, $recursive)) {
                $contents[] = [
                    'path'     => $filePath,
                    'contents' => $file->contents,
                ];
            }
        }

        return $contents;
    }

    /**
     * Store the contents of a file.
     *
     * @param string $path     The path
     * @param string $contents The contents
     */
    protected function store(string $path, string $contents): bool
    {
        $this->files[$path] = new InMemoryFile($path, $contents, new InMemoryMetadata(size: strlen($contents)), time());

        return true;
    }

    /**
     * Get the file or the directory at a path, and everything under it.
     *
     * @param string $path The path
     *
     * @return list<InMemoryFile>
     */
    protected function getFilesAt(string $path): array
    {
        $files = [];

        foreach ($this->files as $file) {
            if (rtrim($file->name, '/') === rtrim($path, '/') || $this->isInDirectory($file->name, $path)) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * Determine whether a directory holds a file, itself or in one of its directories.
     *
     * @param string $path      The file path
     * @param string $directory The directory, or an empty string for the root
     * @param bool   $recursive [optional] Whether to include the files of the directories in the directory
     */
    protected function isInDirectory(string $path, string $directory, bool $recursive = true): bool
    {
        $prefix = $directory === ''
            ? ''
            : rtrim($directory, '/') . '/';

        $entry = rtrim(substr($path, strlen($prefix)), '/');

        return $entry !== ''
            && str_starts_with($path, $prefix)
            && ($recursive || ! str_contains($entry, '/'));
    }

    /**
     * Read a resource to its end.
     *
     * @param resource $resource The resource
     */
    protected function readWholeResource($resource): string
    {
        $contents = '';

        do {
            $chunk = $this->readFromResource($resource, 4096);

            if ($chunk === false) {
                throw new FilesystemResourceReadException('Failed to read provided resource');
            }

            $contents .= $chunk;
        } while ($chunk !== '');

        // A resource that does not block gives an empty read while it waits for more data
        if (! feof($resource)) {
            throw new FilesystemResourceReadException('Failed to read provided resource to its end');
        }

        return $contents;
    }

    /**
     * Read from a resource.
     *
     * @param resource    $resource The resource
     * @param int<1, max> $length   The length to read
     */
    protected function readFromResource($resource, int $length): string|false
    {
        return fread($resource, $length);
    }

    protected function getMetadataInternal(string $path): InMemoryMetadata
    {
        return $this->files[$path]->metadata
            ?? throw new FilesystemUnableToRetrieveMetadataException("Error retrieving the metadata for $path");
    }
}
