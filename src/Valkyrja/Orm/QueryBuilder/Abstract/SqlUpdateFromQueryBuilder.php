<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\QueryBuilder\Abstract;

use Override;
use Valkyrja\Orm\Constant\Statement;
use Valkyrja\Orm\Enum\JoinType;
use Valkyrja\Orm\QueryBuilder\SqlUpdateQueryBuilder;

abstract class SqlUpdateFromQueryBuilder extends SqlUpdateQueryBuilder
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        if ($this->joins === []) {
            return parent::__toString();
        }

        // FROM lists the joined tables, so only an inner join keeps its meaning
        $this->validateJoinTypes('An update with FROM', JoinType::DEFAULT, JoinType::INNER);

        return Statement::UPDATE
            . " $this->from"
            . $this->getAliasQuery()
            . $this->getSetQuery()
            . ' ' . Statement::FROM . ' ' . $this->getJoinTables()
            . $this->getJoinWhereQuery();
    }
}
