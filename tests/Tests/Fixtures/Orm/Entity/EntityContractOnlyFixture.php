<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Orm\Entity;

use Override;
use Valkyrja\Orm\Entity\Contract\SoftDeleteEntityContract;
use Valkyrja\Orm\Repository\Repository;
use Valkyrja\Type\Model\Abstract\Model;
use Valkyrja\Type\Model\Trait\Castable;
use Valkyrja\Type\Model\Trait\ProtectedExposable;

use function array_intersect_key;
use function array_key_exists;

/**
 * Implements the entity contract without the abstract entity, and remembers the properties that it returned as changed.
 */
final class EntityContractOnlyFixture extends Model implements SoftDeleteEntityContract
{
    use Castable;
    use ProtectedExposable;

    public string $id;
    public string $name;
    public string|null $deleted_at = null;

    /** @var array<string, mixed> */
    private array $fetched = [];

    /** @var array<string, true> */
    private array $updated = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public static function fromArray(array $properties): static
    {
        $entity = parent::fromArray($properties);

        $entity->fetched = $entity->asStorableArray();

        return $entity;
    }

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
    public static function getTableName(): string
    {
        return 'test';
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
    public function getIdValue(): string
    {
        /** @var non-empty-string */
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function asStorableArray(string ...$properties): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'deleted_at' => $this->deleted_at];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function asStorableChangedArray(): array
    {
        $storable = $this->asStorableArray();

        foreach ($storable as $name => $value) {
            // A new entity has no fetched value, so each of its properties counts as changed.
            if (! array_key_exists($name, $this->fetched) || $this->fetched[$name] !== $value) {
                $this->updated[$name] = true;
            }
        }

        return array_intersect_key($storable, $this->updated);
    }
}
