<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Param\Contract;

interface ListParamCollectionContract
{
    /**
     * Determine if a param exists.
     *
     * @param non-empty-string|int $key The param name
     */
    public function has(string|int $key): bool;

    /**
     * Get the first value of a param.
     *
     * @param non-empty-string|int $key The param name
     */
    public function get(string|int $key): string|null;

    /**
     * Get every value of a param, in order.
     *
     * @param non-empty-string|int $key The param name
     *
     * @return list<string>
     */
    public function getValues(string|int $key): array;

    /**
     * Get each param name with the list of its values.
     *
     * @return array<array-key, non-empty-list<string>>
     */
    public function getAll(): array;

    /**
     * Get only the specified params, each with the list of its values.
     *
     * @param non-empty-string|int ...$keys The param names
     *
     * @return array<array-key, non-empty-list<string>>
     */
    public function getOnly(string|int ...$keys): array;

    /**
     * Get all the params except the specified ones, each with the list of its values.
     *
     * @param non-empty-string|int ...$keys The param names
     *
     * @return array<array-key, non-empty-list<string>>
     */
    public function getAllExcept(string|int ...$keys): array;

    /**
     * Get a new instance with the specified params.
     *
     * @param array<array-key, non-empty-list<string>> $params The params, each with the list of its values
     */
    public function with(array $params): static;

    /**
     * Get a new instance with the values appended to each param's list.
     *
     * @param array<array-key, non-empty-list<string>> $params The params, each with the list of its values
     */
    public function withAdded(array $params): static;
}
