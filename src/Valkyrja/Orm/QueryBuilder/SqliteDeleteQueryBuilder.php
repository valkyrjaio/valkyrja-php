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
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Enum\JoinType;

class SqliteDeleteQueryBuilder extends SqlDeleteQueryBuilder
{
    /** @var non-empty-string */
    protected const string ROW_ID = '_rowid_';

    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        if ($this->joins === []) {
            return parent::__toString();
        }

        $this->validateJoinTypes(
            'A SQLite delete',
            JoinType::DEFAULT,
            JoinType::INNER,
            JoinType::LEFT,
            JoinType::RIGHT,
            JoinType::FULL_OUTER
        );

        // A SQLite delete holds no join, so a subquery finds the rows
        $rows = Statement::SELECT
            . " {$this->getTableName()}." . self::ROW_ID
            . ' ' . Statement::FROM
            . " $this->from"
            . $this->getAliasQuery()
            . $this->getJoinOnQuery()
            . $this->getWhereQuery();

        return Statement::DELETE
            . ' ' . Statement::FROM
            . " $this->from"
            . ' ' . Statement::WHERE
            . ' ' . self::ROW_ID
            . ' ' . Comparison::IN->value
            . " ($rows)";
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getAliasQuery(): string
    {
        // SQLite requires AS in a delete
        return $this->alias === ''
            ? ''
            : ' ' . Statement::AS . " $this->alias";
    }
}
