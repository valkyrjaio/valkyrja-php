<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\File\Factory;

use Psr\Http\Message\UploadedFileInterface;
use Valkyrja\Http\Message\File\Collection\Contract\UploadedFileCollectionContract;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\File\Psr\UploadedFile as PsrUploadedFile;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;
use Valkyrja\Http\Message\Stream\Factory\PsrStreamFactory;

use function array_map;
use function is_array;

abstract class PsrUploadedFileFactory
{
    /**
     * Get an UploadedFile from a PSR UploadedFileInterface object.
     */
    public static function fromPsr(UploadedFileInterface $file): UploadedFileContract
    {
        return new UploadedFile(
            stream: PsrStreamFactory::fromPsr($file->getStream()),
            uploadError: UploadError::from($file->getError()),
            size: $file->getSize() ?? 0,
            fileName: $file->getClientFilename() ?? '',
            mediaType: $file->getClientMediaType() ?? '',
        );
    }

    /**
     * Get an UploadedFileCollection object from a nested array of PSR UploadedFileInterface objects.
     *
     * @param array<array-key, mixed> $files The files
     */
    public static function fromPsrArray(array $files): UploadedFileCollectionContract
    {
        return UploadedFileCollection::fromArray(static::fromPsrTree($files));
    }

    /**
     * Get a nested array of PSR UploadedFileInterface objects from an UploadedFileCollection object.
     *
     * @return array<array-key, mixed>
     */
    public static function toPsrArray(UploadedFileCollectionContract $collection): array
    {
        $files = array_map(
            static fn (array $items): array => array_map(
                static fn (UploadedFileContract $item): PsrUploadedFile => new PsrUploadedFile($item),
                $items
            ),
            $collection->getAll()
        );

        return ParamFactory::getNested($files);
    }

    /**
     * Replace each PSR UploadedFileInterface object in a nested array with an UploadedFile object.
     *
     * @param array<array-key, mixed> $files The files
     *
     * @return array<array-key, mixed>
     */
    protected static function fromPsrTree(array $files): array
    {
        /** @var scalar|object|array<array-key, mixed>|null $file */
        foreach ($files as $key => $file) {
            $files[$key] = match (true) {
                is_array($file)                        => static::fromPsrTree($file),
                $file instanceof UploadedFileInterface => static::fromPsr($file),
                default                                => $file,
            };
        }

        return $files;
    }
}
