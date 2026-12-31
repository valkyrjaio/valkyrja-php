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
use Valkyrja\Orm\Entity\Abstract\Entity;

/**
 * Entity class with a readonly id for testing.
 */
final class EntityReadonlyIdFixture extends Entity
{
    public readonly string $id;
    public string $name;

    public static function withId(string $id): self
    {
        $entity     = new self();
        $entity->id = $id;

        return $entity;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getTableName(): string
    {
        return 'test';
    }
}
