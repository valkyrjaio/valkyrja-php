<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Param\Abstract;

use InvalidArgumentException;
use Override;
use Valkyrja\Http\Message\Param\Contract\ListParamCollectionContract;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;

use function array_diff_key;
use function array_flip;
use function array_intersect_key;
use function array_is_list;
use function array_map;
use function is_array;
use function is_scalar;
use function is_string;

abstract class ListParamCollection implements ListParamCollectionContract
{
    /** @var array<array-key, non-empty-list<string>> */
    protected array $params = [];

    /**
     * @param array<array-key, non-empty-list<string>> $params The params, each with the list of its values
     */
    public function __construct(array $params = [])
    {
        $this->validateParams($params);

        $this->params = $params;
    }

    /**
     * Create a new instance from a nested array, such as a superglobal.
     *
     * @param array<array-key, mixed> $data The nested array
     */
    public static function fromArray(array $data): static
    {
        $params = array_map(
            static fn (array $values): array => array_map(
                static fn (mixed $value): string => is_scalar($value)
                    ? (string) $value
                    : throw new InvalidArgumentException('Param must be scalar'),
                $values
            ),
            ParamFactory::getFlattened($data)
        );

        return new static($params);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function has(int|string $key): bool
    {
        return isset($this->params[$key]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function get(int|string $key): string|null
    {
        return $this->params[$key][0] ?? null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getValues(int|string $key): array
    {
        return $this->params[$key] ?? [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAll(): array
    {
        return $this->params;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOnly(string|int ...$keys): array
    {
        return array_intersect_key($this->params, array_flip($keys));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAllExcept(string|int ...$keys): array
    {
        return array_diff_key($this->params, array_flip($keys));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function with(array $params): static
    {
        $this->validateParams($params);

        $new = clone $this;

        $new->params = $params;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAdded(array $params): static
    {
        $this->validateParams($params);

        $new = clone $this;

        foreach ($params as $name => $values) {
            foreach ($values as $value) {
                $new->params[$name][] = $value;
            }
        }

        return $new;
    }

    /**
     * Validate params.
     *
     * @param array<array-key, mixed> $params The params to validate
     *
     * @psalm-assert array<array-key, non-empty-list<string>> $params
     *
     * @phpstan-assert array<array-key, non-empty-list<string>> $params
     */
    protected function validateParams(array $params): void
    {
        /** @var mixed $values */
        foreach ($params as $values) {
            if (! is_array($values) || $values === [] || ! array_is_list($values)) {
                throw new InvalidArgumentException('Param must be a non-empty list of values');
            }

            /** @var mixed $value */
            foreach ($values as $value) {
                if (! is_string($value)) {
                    throw new InvalidArgumentException('Param value must be a string');
                }
            }
        }
    }
}
