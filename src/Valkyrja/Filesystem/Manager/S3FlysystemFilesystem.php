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

use League\Flysystem\Config;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\WhitespacePathNormalizer;
use Override;

use function array_keys;
use function str_starts_with;
use function strlen;
use function substr;

class S3FlysystemFilesystem extends FlysystemFilesystem
{
    public function __construct(
        FilesystemOperator $flysystem,
        protected FilesystemAdapter $adapter
    ) {
        parent::__construct($flysystem);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function rename(string $path, string $newPath): bool
    {
        $normalizer = new WhitespacePathNormalizer();
        $from       = $normalizer->normalizePath($path);
        $to         = $normalizer->normalizePath($newPath);

        if ($from === '' || $to === '' || $this->flysystem->directoryExists($to)) {
            return false;
        }

        if ($this->flysystem->fileExists($from)) {
            $this->flysystem->move($from, $to);

            return true;
        }

        return $this->renameDirectory($from, $to);
    }

    /**
     * Move each object under a directory.
     *
     * @param string $from The normalized path of the directory
     * @param string $to   The normalized new path, which holds no directory
     *
     * @throws FilesystemException
     */
    protected function renameDirectory(string $from, string $to): bool
    {
        if (str_starts_with($to, "$from/") || $this->flysystem->fileExists($to)) {
            return false;
        }

        $suffixes = $this->getObjectSuffixes($from, $to);

        if ($suffixes === []) {
            return false;
        }

        try {
            $this->copyObjects($from, $to, $suffixes);

            foreach ($suffixes as $suffix) {
                $this->adapter->delete($from . $suffix);
            }
        } catch (FilesystemException $exception) {
            throw UnableToMoveFile::fromLocationTo($from, $to, $exception);
        }

        return true;
    }

    /**
     * Get what follows the path of a directory in the key of each object under it.
     *
     * @param string $from The directory
     * @param string $to   The new directory
     *
     * @throws FilesystemException
     *
     * @return list<string>
     */
    protected function getObjectSuffixes(string $from, string $to): array
    {
        // Flysystem leaves the object that createDir makes for the directory out of the list
        $suffixes = $this->adapter->fileExists("$from/")
            ? ['/' => true]
            : [];

        foreach ($this->flysystem->listContents($from, true) as $attributes) {
            $suffix = substr($attributes->path(), strlen($from));

            if ($attributes->isDir()) {
                // The key of an object for a directory ends with a slash, and Flysystem removes each one
                $suffix .= '/';

                if (isset($suffixes[$suffix]) || ! $this->adapter->fileExists($from . $suffix)) {
                    throw UnableToMoveFile::because("the key of an object at $from$suffix ends with two slashes", $from, $to);
                }
            }

            $suffixes[$suffix] = true;
        }

        return array_keys($suffixes);
    }

    /**
     * Copy each object of a directory, and delete the copies when one of them fails.
     *
     * @param string       $from     The directory
     * @param string       $to       The new directory
     * @param list<string> $suffixes What follows the directory in the key of each object
     *
     * @throws FilesystemException
     */
    protected function copyObjects(string $from, string $to, array $suffixes): void
    {
        $copies = [];

        try {
            foreach ($suffixes as $suffix) {
                // S3 can make the copy and the response can still fail, so the copy counts from here
                $copies[] = $to . $suffix;

                $this->adapter->copy($from . $suffix, $to . $suffix, new Config());
            }
        } catch (FilesystemException $exception) {
            // Another rename of the directory can have deleted an original, and its copy is then the only one
            if ($this->hasEveryObject($from, $suffixes)) {
                $this->deleteCopies($copies);
            }

            throw $exception;
        }
    }

    /**
     * Determine whether each object of a directory still exists.
     *
     * @param string       $directory The directory
     * @param list<string> $suffixes  What follows the directory in the key of each object
     */
    protected function hasEveryObject(string $directory, array $suffixes): bool
    {
        try {
            foreach ($suffixes as $suffix) {
                if (! $this->adapter->fileExists($directory . $suffix)) {
                    return false;
                }
            }
        } catch (FilesystemException) {
            return false;
        }

        return true;
    }

    /**
     * Delete each copy, and go on after one that cannot be deleted.
     *
     * @param list<string> $copies The path of each copy
     */
    protected function deleteCopies(array $copies): void
    {
        foreach ($copies as $copy) {
            try {
                $this->adapter->delete($copy);
            } catch (FilesystemException) {
                // The caller reports the copy that failed, which is the cause
                continue;
            }
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function isChangeable(string $path): bool
    {
        // S3 has no visibility for a directory, only for each object
        return $this->flysystem->fileExists($path);
    }
}
