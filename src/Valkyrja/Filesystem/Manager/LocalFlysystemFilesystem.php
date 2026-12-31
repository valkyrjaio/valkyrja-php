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
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use Override;
use Valkyrja\Filesystem\Enum\Visibility;

class LocalFlysystemFilesystem extends FlysystemFilesystem
{
    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function read(string $path): string
    {
        // PHP reads a directory as an empty file
        if ($this->flysystem->directoryExists($path)) {
            throw UnableToReadFile::fromLocation($path, 'The path is a directory');
        }

        return parent::read($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function timestamp(string $path): int
    {
        if ($this->flysystem->directoryExists($path)) {
            throw UnableToRetrieveMetadata::lastModified($path, 'The path is a directory');
        }

        return parent::timestamp($path);
    }

    /**
     * @inheritDoc
     *
     * @throws FilesystemException
     */
    #[Override]
    public function visibility(string $path): Visibility
    {
        if ($this->getNormalizedPath($path) === '') {
            throw UnableToRetrieveMetadata::visibility($path, 'The path is empty');
        }

        return parent::visibility($path);
    }
}
