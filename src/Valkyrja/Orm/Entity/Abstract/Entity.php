<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Entity\Abstract;

use JsonException;
use Override;
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Repository\Repository;
use Valkyrja\Orm\Throwable\Exception\OrmArrayCastingException;
use Valkyrja\Orm\Throwable\Exception\OrmUnexpectedIdValueException;
use Valkyrja\Type\Array\Factory\ArrayFactory;
use Valkyrja\Type\Contract\TypeContract;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Model\Abstract\Model;
use Valkyrja\Type\Model\Trait\Castable;
use Valkyrja\Type\Model\Trait\ProtectedExposable;

use function array_intersect_key;
use function array_map;
use function array_merge;
use function array_walk;
use function get_object_vars;
use function gettype;
use function is_array;
use function is_int;
use function is_string;

/**
 * @psalm-import-type StorableValue from EntityContract
 *
 * @phpstan-import-type StorableValue from EntityContract
 */
abstract class Entity extends Model implements EntityContract
{
    use Castable;
    use ProtectedExposable;

    /**
     * The properties that a store wrote from this entity.
     *
     * @var array<string, true>
     */
    protected array $internalStoredProperties = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getExposable(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getIdField(): string
    {
        return 'id';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getRepository(): string
    {
        return Repository::class;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getRelationshipProperties(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getUnStorableFields(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    abstract public static function getTableName(): string;

    /**
     * Get the id field's value.
     */
    #[Override]
    public function getIdValue(): string|int
    {
        /** @var scalar|object|array<array-key, mixed>|resource|null $id */
        $id = $this->__get(static::getIdField());

        if (is_int($id) || (is_string($id) && $id !== '')) {
            /** @var non-empty-string|int $id */
            return $id;
        }

        throw new OrmUnexpectedIdValueException('Id field value should be a string or int');
    }

    /**
     * @inheritDoc
     *
     * @param string ...$properties [optional] An array of properties to return
     *
     * @throws JsonException
     *
     * @return array<non-empty-string, StorableValue>
     */
    #[Override]
    public function asStorableArray(string ...$properties): array
    {
        $unStorableFields = array_merge(static::getUnStorableFields(), static::getRelationshipProperties());
        // Get the public properties
        $allProperties = $this->internalAllPropertiesForStorage();
        $castings      = $this->internalGetCastings();

        $this->internalRemoveInternalProperties($allProperties);

        /** @var array<string, mixed> $allProperties */
        $allProperties = $this->internalPropertiesIntersect($allProperties, $properties);

        $this->internalRemoveUnStorableFields($allProperties, $unStorableFields);

        /** @var array<non-empty-string, StorableValue> $allProperties */
        $allProperties = $this->internalGetPropertyValuesForDataStore($allProperties, $castings);

        return $allProperties;
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function asStorableChangedArray(): array
    {
        $storable = $this->asStorableArray();

        /** @var array<non-empty-string, StorableValue> $properties */
        $properties = $this->internalGetChangedProperties($storable);

        // The original value of a stored property is out of date, so an equal value can still be a change.
        return $properties + array_intersect_key($storable, $this->internalStoredProperties);
    }

    /**
     * Mark properties as stored, and end the recording of original values, so a later write counts as a change.
     *
     * @internal
     *
     * @param string ...$properties [optional] The properties that a store wrote
     */
    public function internalMarkStored(string ...$properties): void
    {
        $this->internalHaveOriginalPropertiesSet = true;

        foreach ($properties as $property) {
            $this->internalStoredProperties[$property] = true;
        }
    }

    /**
     * Remove internal model properties from an array of properties.
     *
     * @param array<string, mixed> $properties The properties
     */
    #[Override]
    protected function internalRemoveInternalProperties(array &$properties): void
    {
        parent::internalRemoveInternalProperties($properties);

        // This method replaces the method of the Exposable trait, so it removes the property of the trait too.
        unset(
            $properties['internalExposed'],
            $properties['internalStoredProperties']
        );
    }

    /**
     * Get all properties for storage.
     *
     * @return array<string, mixed>
     */
    protected function internalAllPropertiesForStorage(): array
    {
        /** @var array<string, mixed> */
        return get_object_vars($this);
    }

    /**
     * Remove un-storable entity properties from an array of properties.
     *
     * @param array<string, mixed> $allProperties    The properties
     * @param string[]             $unStorableFields The un-storable fields
     */
    protected function internalRemoveUnStorableFields(array &$allProperties, array $unStorableFields): void
    {
        array_walk($unStorableFields, static function (string $unStorableHiddenField) use (&$allProperties): void {
            // Remove the un-storable field to the all properties array
            unset($allProperties[$unStorableHiddenField]);
        });
    }

    /**
     * Get property values for data store.
     *
     * @param array<string, mixed> $allProperties The properties
     * @param array<string, Cast>  $castings      The castings
     *
     * @throws JsonException
     *
     * @return array<non-empty-string, StorableValue>
     */
    protected function internalGetPropertyValuesForDataStore(array $allProperties, array $castings): array
    {
        array_walk(
            $allProperties,
            fn (mixed &$value, string $property): mixed => /** @var scalar|object|array<array-key, mixed>|resource|null $value */ $value
                = $this->internalGetPropertyValueForDataStore($castings, $property)
        );

        /** @var array<non-empty-string, StorableValue> $allProperties */
        return $allProperties;
    }

    /**
     * Get a property's value for data store.
     *
     * @param array<string, Cast> $castings The castings
     * @param string              $property The property name
     *
     * @throws JsonException
     */
    protected function internalGetPropertyValueForDataStore(array $castings, string $property): mixed
    {
        /** @var scalar|object|array<array-key, mixed>|resource|null $value */
        $value = $this->__get($property);

        // If there is no type specified or the value is null just return the value
        // Castings assignment is set in the if specifically to avoid an assignment
        // if the value is null, which would be an unneeded assigned variable
        if ($value === null || ($cast = $castings[$property] ?? null) === null) {
            return $value;
        }

        // An array would indicate an array of types
        if ($cast->isArray) {
            if (! is_array($value)) {
                $typeOf = gettype($value);

                throw new OrmArrayCastingException("Expecting array, $typeOf provided, for $property cast");
            }

            return ArrayFactory::toString(
                array_map(
                    fn (mixed $data): mixed => $this->internalGetTypeValueForDataStore($cast, $data),
                    $value
                )
            );
        }

        return $this->internalGetTypeValueForDataStore($cast, $value);
    }

    /**
     * Get a Type type cast value for data store.
     *
     * @param Cast  $cast  The cast for the property
     * @param mixed $value The value
     */
    protected function internalGetTypeValueForDataStore(Cast $cast, mixed $value): mixed
    {
        /** @var class-string<TypeContract> $type */
        $type = $cast->type;

        if ($value instanceof TypeContract) {
            return $value->asFlatValue();
        }

        $typeInstance = $type::fromValue($value);

        return $typeInstance->asFlatValue();
    }
}
