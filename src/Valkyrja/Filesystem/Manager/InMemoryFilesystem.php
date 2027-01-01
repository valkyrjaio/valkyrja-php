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

use function array_any;
use function array_filter;
use function feof;
use function fread;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strrpos;
use function substr;
use function time;
use function trim;

class InMemoryFilesystem implements FilesystemContract
{
    /**
     * @var array<string, InMemoryFile>
     */
    protected array $files = [];

    /**
     * Each directory, as an entry with no contents.
     *
     * @var array<string, InMemoryFile>
     */
    protected array $directories = [];

    public function __construct(
        InMemoryFile ...$files
    ) {
        foreach ($files as $file) {
            $this->addFile($this->getRenamedFile($file, $this->getNormalizedPath($file->name)));
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function exists(string $path): bool
    {
        return isset($this->files[$this->getNormalizedPath($path)]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function read(string $path): string
    {
        $normalized = $this->getNormalizedPath($path);

        return $this->files[$normalized]->contents
            ?? throw new FilesystemUnableToReadContentsException("Error reading file contents for $path");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function write(string $path, string $contents): bool
    {
        if ($this->exists($path) || ! $this->canHoldFile($path)) {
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
        if ($this->exists($path) || ! $this->canHoldFile($path)) {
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
        if (! $this->canHoldFile($path)) {
            return false;
        }

        return $this->store($path, $contents);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function putStream(string $path, $resource): bool
    {
        if (! $this->canHoldFile($path)) {
            return false;
        }

        return $this->store($path, $this->readWholeResource($resource));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function rename(string $path, string $newPath): bool
    {
        $from = $this->getNormalizedPath($path);
        $to   = $this->getNormalizedPath($newPath);

        if ($from === $to || ! $this->canHoldFile($to)) {
            return false;
        }

        if (! $this->exists($from) && (! isset($this->directories[$from]) || $this->exists($to) || $this->isInDirectory($to, $from))) {
            return false;
        }

        $this->files       = $this->getMovedEntries($this->files, $from, $to);
        $this->directories = $this->getMovedEntries($this->directories, $from, $to);

        $this->addDirectories(...$this->getParents($to));

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function copy(string $path, string $newPath): bool
    {
        $from = $this->getNormalizedPath($path);
        $to   = $this->getNormalizedPath($newPath);

        if ($from === $to || ! $this->exists($from) || ! $this->canHoldFile($to)) {
            return false;
        }

        $file = $this->files[$from];

        $this->addFile(new InMemoryFile($to, $file->contents, clone $file->metadata, time()));

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function delete(string $path): bool
    {
        if (! $this->exists($path)) {
            return false;
        }

        unset($this->files[$this->getNormalizedPath($path)]);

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
        $normalized = $this->getNormalizedPath($path);

        return $this->files[$normalized]->timestamp
            ?? throw new FilesystemUnableToRetrieveMetadataException("Error retrieving the timestamp for $path");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function visibility(string $path): Visibility
    {
        $directory = $this->directories[$this->getNormalizedPath($path)] ?? null;

        return ($directory->metadata ?? $this->getMetadataInternal($path))->visibility;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVisibility(string $path, Visibility $visibility): bool
    {
        $path  = $this->getNormalizedPath($path);
        $entry = $this->files[$path] ?? $this->directories[$path] ?? null;

        if ($entry === null) {
            return false;
        }

        $entry->metadata->visibility = $visibility;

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
        $path = $this->getNormalizedPath($path);

        if ($path === '' || $this->exists($path) || $this->isUnderFile($path)) {
            return false;
        }

        $this->addDirectories($path, ...$this->getParents($path));

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function deleteDir(string $path): bool
    {
        $directory = $this->getNormalizedPath($path);

        if (! isset($this->directories[$directory])) {
            return false;
        }

        $stays = fn (InMemoryFile $entry): bool => $entry->name !== $directory && ! $this->isInDirectory($entry->name, $directory);

        $this->files       = array_filter($this->files, $stays);
        $this->directories = array_filter($this->directories, $stays);

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function listContents(string|null $directory = null, bool $recursive = false): array
    {
        $directory = $this->getNormalizedPath($directory ?? '');

        $contents = [];

        foreach (['file' => $this->files, 'dir' => $this->directories] as $type => $entries) {
            foreach ($entries as $entry) {
                if ($this->isInDirectory($entry->name, $directory, $recursive)) {
                    $contents[] = [
                        'type'     => $type,
                        'path'     => $entry->name,
                        'contents' => $entry->contents,
                    ];
                }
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
        $this->addFile(new InMemoryFile($this->getNormalizedPath($path), $contents, new InMemoryMetadata(size: strlen($contents)), time()));

        return true;
    }

    /**
     * Add a file, and each directory of its path.
     *
     * @param InMemoryFile $file The file
     */
    protected function addFile(InMemoryFile $file): void
    {
        $this->files[$file->name] = $file;

        $this->addDirectories(...$this->getParents($file->name));
    }

    /**
     * Add each directory that is not there.
     *
     * @param string ...$paths The normalized paths
     */
    protected function addDirectories(string ...$paths): void
    {
        foreach ($paths as $path) {
            $this->directories[$path] ??= new InMemoryFile($path, metadata: new InMemoryMetadata(visibility: Visibility::PRIVATE));
        }
    }

    /**
     * Determine whether a path can hold a file: it is no directory, and it is not under a file.
     *
     * @param string $path The path
     */
    protected function canHoldFile(string $path): bool
    {
        $path = $this->getNormalizedPath($path);

        return $path !== ''
            && ! isset($this->directories[$path])
            && ! $this->isUnderFile($path);
    }

    /**
     * Determine whether a path runs through a file.
     *
     * @param string $path The normalized path
     */
    protected function isUnderFile(string $path): bool
    {
        return array_any($this->getParents($path), fn (string $parent): bool => $this->exists($parent));
    }

    /**
     * Get each directory above a path, except the root.
     *
     * @param string $path The normalized path
     *
     * @return list<string>
     */
    protected function getParents(string $path): array
    {
        $parents = [];

        while (($end = (int) strrpos($path, '/')) > 0) {
            $path = substr($path, 0, $end);

            $parents[] = $path;
        }

        return $parents;
    }

    /**
     * Get the entries, with a file or a directory and everything under it at a new path.
     *
     * @param array<string, InMemoryFile> $entries The entries
     * @param string                      $from    The normalized path
     * @param string                      $to      The normalized new path
     *
     * @return array<string, InMemoryFile>
     */
    protected function getMovedEntries(array $entries, string $from, string $to): array
    {
        foreach ($entries as $entry) {
            if ($entry->name === $from || $this->isInDirectory($entry->name, $from)) {
                unset($entries[$entry->name]);

                $name = $to . substr($entry->name, strlen($from));

                $entries[$name] = $this->getRenamedFile($entry, $name);
            }
        }

        return $entries;
    }

    /**
     * Get a file under another name.
     *
     * @param InMemoryFile $file The file
     * @param string       $name The name
     */
    protected function getRenamedFile(InMemoryFile $file, string $name): InMemoryFile
    {
        return new InMemoryFile($name, $file->contents, $file->metadata, $file->timestamp);
    }

    /**
     * Get the one spelling of a path.
     *
     * @param string $path The path
     */
    protected function getNormalizedPath(string $path): string
    {
        return trim($path, '/');
    }

    /**
     * Determine whether a directory holds an entry, itself or in one of its directories.
     *
     * @param string $path      The normalized path of the entry
     * @param string $directory The normalized path of the directory, or an empty string for the root
     * @param bool   $recursive [optional] Whether to include the entries of the directories in the directory
     */
    protected function isInDirectory(string $path, string $directory, bool $recursive = true): bool
    {
        $prefix = $directory === ''
            ? ''
            : "$directory/";

        return str_starts_with($path, $prefix)
            && ($recursive || ! str_contains(substr($path, strlen($prefix)), '/'));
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
        $normalized = $this->getNormalizedPath($path);

        return $this->files[$normalized]->metadata
            ?? throw new FilesystemUnableToRetrieveMetadataException("Error retrieving the metadata for $path");
    }
}
