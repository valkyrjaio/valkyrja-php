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
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Repository\Repository;
use Valkyrja\Type\Model\Abstract\Model;
use Valkyrja\Type\Model\Trait\Castable;
use Valkyrja\Type\Model\Trait\ProtectedExposable;

/**
 * Implements the entity contract without the abstract entity.
 */
final class EntityContractOnlyFixture extends Model implements EntityContract
{
    use Castable;
    use ProtectedExposable;

    public string $id;
    public string $name;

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
        return ['id' => $this->id, 'name' => $this->name];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function asStorableChangedArray(): array
    {
        return ['name' => $this->name];
    }
}
