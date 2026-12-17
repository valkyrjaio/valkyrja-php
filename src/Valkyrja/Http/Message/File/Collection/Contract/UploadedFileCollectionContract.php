<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\File\Collection\Contract;

use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidKeyException;

interface UploadedFileCollectionContract
{
    /**
     * Determine if a file exists.
     *
     * @param non-empty-string|int $key The file name
     */
    public function has(string|int $key): bool;

    /**
     * Get the first file of a name.
     *
     * @param non-empty-string|int $key The file name
     *
     * @throws UploadedFileInvalidKeyException
     */
    public function get(string|int $key): UploadedFileContract;

    /**
     * Get every file of a name, in order.
     *
     * @param non-empty-string|int $key The file name
     *
     * @return list<UploadedFileContract>
     */
    public function getValues(string|int $key): array;

    /**
     * Get each file name with the list of its files.
     *
     * @return array<array-key, non-empty-list<UploadedFileContract>>
     */
    public function getAll(): array;

    /**
     * Get only the specified file names, each with the list of its files.
     *
     * @param non-empty-string|int ...$keys The file names
     *
     * @return array<array-key, non-empty-list<UploadedFileContract>>
     */
    public function getOnly(string|int ...$keys): array;

    /**
     * Get all the file names except the specified ones, each with the list of its files.
     *
     * @param non-empty-string|int ...$keys The file names
     *
     * @return array<array-key, non-empty-list<UploadedFileContract>>
     */
    public function getAllExcept(string|int ...$keys): array;

    /**
     * Get a new instance with the specified files.
     *
     * @param array<array-key, non-empty-list<UploadedFileContract>> $collection The file names, each with the list of its files
     */
    public function with(array $collection): static;

    /**
     * Get a new instance with the files appended to each name's list.
     *
     * @param array<array-key, non-empty-list<UploadedFileContract>> $collection The file names, each with the list of its files
     */
    public function withAdded(array $collection): static;
}
