<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\File\Collection;

use Override;
use Valkyrja\Http\Message\File\Collection\Contract\UploadedFileCollectionContract;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidKeyException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidParamException;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;

use function array_diff_key;
use function array_flip;
use function array_intersect_key;
use function array_is_list;
use function is_array;

class UploadedFileCollection implements UploadedFileCollectionContract
{
    /** @var array<array-key, non-empty-list<UploadedFileContract>> */
    protected array $files = [];

    /**
     * @param array<array-key, non-empty-list<UploadedFileContract>> $files The file names, each with the list of its files
     */
    public function __construct(array $files = [])
    {
        $this->validateFiles($files);

        $this->files = $files;
    }

    /**
     * Create a new instance from a nested array of files.
     *
     * @param array<array-key, mixed> $data The nested array
     */
    public static function fromArray(array $data): static
    {
        $files = ParamFactory::getFlattened($data);

        /** @var array<array-key, non-empty-list<UploadedFileContract>> $files */
        return new static($files);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function has(int|string $key): bool
    {
        return isset($this->files[$key]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function get(int|string $key): UploadedFileContract
    {
        return $this->files[$key][0]
            ?? throw new UploadedFileInvalidKeyException("The provided key '$key' does not exist in the collection");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getValues(int|string $key): array
    {
        return $this->files[$key] ?? [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAll(): array
    {
        return $this->files;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOnly(string|int ...$keys): array
    {
        return array_intersect_key($this->files, array_flip($keys));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAllExcept(string|int ...$keys): array
    {
        return array_diff_key($this->files, array_flip($keys));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function with(array $collection): static
    {
        $this->validateFiles($collection);

        $new = clone $this;

        $new->files = $collection;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAdded(array $collection): static
    {
        $this->validateFiles($collection);

        $new = clone $this;

        foreach ($collection as $name => $files) {
            foreach ($files as $file) {
                $new->files[$name][] = $file;
            }
        }

        return $new;
    }

    /**
     * Validate files.
     *
     * @param array<array-key, mixed> $collection The file names, each with the list of its files
     *
     * @psalm-assert array<array-key, non-empty-list<UploadedFileContract>> $collection
     *
     * @phpstan-assert array<array-key, non-empty-list<UploadedFileContract>> $collection
     */
    protected function validateFiles(array $collection): void
    {
        /** @var mixed $files */
        foreach ($collection as $files) {
            if (! is_array($files) || $files === [] || ! array_is_list($files)) {
                throw new UploadedFileInvalidParamException('Files must be a non-empty list of UploadedFileContract instances');
            }

            /** @var mixed $file */
            foreach ($files as $file) {
                if (! $file instanceof UploadedFileContract) {
                    throw new UploadedFileInvalidParamException('File must be an UploadedFileContract instance');
                }
            }
        }
    }
}
