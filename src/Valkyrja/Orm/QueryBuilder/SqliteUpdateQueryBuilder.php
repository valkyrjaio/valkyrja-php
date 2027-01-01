<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\QueryBuilder;

use Override;
use Valkyrja\Orm\Constant\Statement;
use Valkyrja\Orm\QueryBuilder\Abstract\SqlUpdateFromQueryBuilder;

class SqliteUpdateQueryBuilder extends SqlUpdateFromQueryBuilder
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function getAliasQuery(): string
    {
        // SQLite requires AS in an update
        return $this->alias === ''
            ? ''
            : ' ' . Statement::AS . " $this->alias";
    }
}
