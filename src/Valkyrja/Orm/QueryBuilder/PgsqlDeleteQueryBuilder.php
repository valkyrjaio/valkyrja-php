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
use Valkyrja\Orm\Enum\JoinType;

class PgsqlDeleteQueryBuilder extends SqlDeleteQueryBuilder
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

        // USING lists the joined tables, so only an inner join keeps its meaning
        $this->validateJoinTypes('A PostgreSQL delete', JoinType::DEFAULT, JoinType::INNER);

        return Statement::DELETE
            . ' ' . Statement::FROM
            . " $this->from"
            . $this->getAliasQuery()
            . ' ' . Statement::USING . ' ' . $this->getJoinTables()
            . $this->getJoinWhereQuery();
    }
}
