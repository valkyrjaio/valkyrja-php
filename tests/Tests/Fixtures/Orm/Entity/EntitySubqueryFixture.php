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
use Valkyrja\Orm\QueryBuilder\Contract\QueryBuilderContract;

/**
 * Entity class with a property that can hold a subquery for testing.
 */
final class EntitySubqueryFixture extends Entity
{
    public int|string $id;
    public QueryBuilderContract|string $name;
    public int|null $id0  = null;
    public int|null $id_2 = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getTableName(): string
    {
        return 'test';
    }
}
