<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Orm\QueryBuilder;

use Override;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\QueryBuilder\SqlSelectQueryBuilder;

/**
 * Select query builder that puts a clause of its own before the where clauses for testing.
 */
final class ScopedSelectFixture extends SqlSelectQueryBuilder
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function withWhere(Where|WhereGroup ...$where): static
    {
        return parent::withWhere(new Where(new Value('grade', 5)), ...$where);
    }
}
