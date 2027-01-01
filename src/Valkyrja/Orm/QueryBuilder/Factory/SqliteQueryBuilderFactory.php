<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\QueryBuilder\Factory;

use Override;
use Valkyrja\Orm\QueryBuilder\Contract\DeleteQueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\Contract\UpdateQueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\SqliteDeleteQueryBuilder;
use Valkyrja\Orm\QueryBuilder\SqliteUpdateQueryBuilder;

class SqliteQueryBuilderFactory extends SqlQueryBuilderFactory
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function update(string $table): UpdateQueryBuilderContract
    {
        return new SqliteUpdateQueryBuilder(from: $table);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function delete(string $table): DeleteQueryBuilderContract
    {
        return new SqliteDeleteQueryBuilder(from: $table);
    }
}
