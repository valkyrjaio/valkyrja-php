<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\Manager\Abstract;

use PDO;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\QueryBuilder\Factory\SqlQueryBuilderFactory;
use Valkyrja\Tests\Fixtures\Orm\Manager\PdoManagerFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PdoManagerTest extends TestCase
{
    public function testAManagerThatOverridesNothingReturnsTheGenericFactory(): void
    {
        $manager = new PdoManagerFixture(new PDO('sqlite::memory:'), new Container());

        self::assertSame(SqlQueryBuilderFactory::class, $manager->createQueryBuilder()::class);
    }
}
