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
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Enum\JoinType;

use function str_contains;

class MysqlUpdateQueryBuilder extends SqlUpdateQueryBuilder
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        $this->validateJoinTypes(
            'A MySQL update',
            JoinType::DEFAULT,
            JoinType::INNER,
            JoinType::LEFT,
            JoinType::RIGHT
        );

        return parent::__toString();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getSetColumn(Value $value): string
    {
        if ($this->joins === [] || str_contains($value->name, '.')) {
            return $value->name;
        }

        // MySQL updates every joined table, so an unqualified column can be ambiguous
        $table = $this->alias === ''
            ? $this->from
            : $this->alias;

        return "$table.$value->name";
    }
}
