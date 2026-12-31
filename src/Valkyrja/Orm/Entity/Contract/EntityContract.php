<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Entity\Contract;

use Valkyrja\Orm\Repository\Contract\RepositoryContract;
use Valkyrja\Type\Model\Contract\CastableModelContract;
use Valkyrja\Type\Model\Contract\ExposableModelContract;

/**
 * @psalm-type StorableValue array<array-key, scalar|null>|scalar|null
 *
 * @phpstan-type StorableValue array<array-key, scalar|null>|scalar|null
 */
interface EntityContract extends CastableModelContract, ExposableModelContract
{
    /**
     * Get the table.
     *
     * @return non-empty-string
     */
    public static function getTableName(): string;

    /**
     * Get the id field.
     *
     * @return non-empty-string
     */
    public static function getIdField(): string;

    /**
     * Get the repository to use for this entity.
     *
     * @return class-string<RepositoryContract>
     */
    public static function getRepository(): string;

    /**
     * Entity relationship properties.
     *
     * <code>
     *      [
     *          'property_name',
     *          'property_name_alt',
     *          ...
     *      ]
     * </code>
     *
     * @return non-empty-string[]
     */
    public static function getRelationshipProperties(): array;

    /**
     * Get a list of fields we do not want for storage.
     *
     * @return non-empty-string[]
     */
    public static function getUnStorableFields(): array;

    /**
     * Get the id field's value.
     *
     * @return non-empty-string|int
     */
    public function getIdValue(): string|int;

    /**
     * Get the entity as an array for saving to the data store.
     *
     * @param string ...$properties [optional] An array of properties to return
     *
     * @return array<non-empty-string, StorableValue>
     */
    public function asStorableArray(string ...$properties): array;

    /**
     * Get the entity as an array for saving to the data store including only the properties to update.
     *
     * @return array<non-empty-string, StorableValue>
     */
    public function asStorableChangedArray(): array;
}
