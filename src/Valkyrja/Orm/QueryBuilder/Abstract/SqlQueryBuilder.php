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
use Valkyrja\Orm\Data\Join;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\Enum\JoinOperator;
use Valkyrja\Orm\Enum\JoinType;
use Valkyrja\Orm\QueryBuilder\Contract\QueryBuilderContract;
use Valkyrja\Orm\Throwable\Exception\OrmUnsupportedJoinException;

use function array_map;
use function array_merge;
use function implode;
use function in_array;

abstract class SqlQueryBuilder implements QueryBuilderContract
{
    /** @var string */
    protected string $alias = '';
    /** @var Join[] */
    protected array $joins = [];
    /** @var array<Where|WhereGroup> */
    protected array $where = [];

    /**
     * @param non-empty-string $from The table
     */
    public function __construct(
        protected string $from,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withFrom(string $table): static
    {
        $new = clone $this;

        $new->from = $table;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAlias(string $alias): static
    {
        $new = clone $this;

        $new->alias = $alias;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withJoin(Join ...$joins): static
    {
        $new = clone $this;

        $new->joins = $joins;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedJoin(Join ...$joins): static
    {
        $new = clone $this;

        $new->joins = array_merge($new->joins, $joins);

        return $new;
    }

    #[Override]
    public function withWhere(Where|WhereGroup ...$where): static
    {
        $new = clone $this;

        $new->where = $where;

        return $new;
    }

    #[Override]
    public function withAddedWhere(Where|WhereGroup ...$where): static
    {
        $new = clone $this;

        $new->where = array_merge($new->where, $where);

        return $new;
    }

    /**
     * Get the alias of a query statement.
     */
    protected function getAliasQuery(): string
    {
        return $this->alias === ''
            ? ''
            : " $this->alias";
    }

    /**
     * Get the name that a query statement gives to its own table.
     */
    protected function getTableName(): string
    {
        return $this->alias === ''
            ? $this->from
            : $this->alias;
    }

    /**
     * Get the where of a query statement.
     */
    protected function getWhereQuery(): string
    {
        return empty($this->where)
            ? ''
            : ' ' . Statement::WHERE . ' ' . implode(' ', $this->where);
    }

    /**
     * Get the joins of a query statement.
     */
    protected function getJoinQuery(): string
    {
        return empty($this->joins)
            ? ''
            : ' ' . implode(' ', $this->joins);
    }

    /**
     * Get the joins of a query statement, each with its condition after ON.
     */
    protected function getJoinOnQuery(): string
    {
        $joins = '';

        foreach ($this->joins as $join) {
            // No SET and no second WHERE can follow a join that has its condition after WHERE
            $joins .= ' ' . ($join->operator === JoinOperator::ON
                ? (string) $join
                : (string) new Join(
                    table: $join->table,
                    column: $join->column,
                    joinColumn: $join->joinColumn,
                    comparison: $join->comparison,
                    operator: JoinOperator::ON,
                    type: $join->type
                ));
        }

        return $joins;
    }

    /**
     * Get the joined tables as a list.
     */
    protected function getJoinTables(): string
    {
        return implode(', ', array_map(static fn (Join $join): string => $join->table, $this->joins));
    }

    /**
     * Get the where of a query statement that also holds the join conditions.
     */
    protected function getJoinWhereQuery(): string
    {
        $conditions = array_map(
            static fn (Join $join): string => "$join->column {$join->comparison->value} $join->joinColumn",
            $this->joins
        );

        if ($this->where !== []) {
            // An OR in the where must not release a row from the join conditions
            $conditions[] = '(' . implode(' ', $this->where) . ')';
        }

        return ' ' . Statement::WHERE . ' ' . implode(' ' . Statement::WHERE_AND . ' ', $conditions);
    }

    /**
     * Validate that each join has a type that the statement supports.
     *
     * @param non-empty-string $statement The statement to name in the message
     * @param JoinType         ...$types  The supported types
     */
    protected function validateJoinTypes(string $statement, JoinType ...$types): void
    {
        foreach ($this->joins as $join) {
            if (! in_array($join->type, $types, true)) {
                throw new OrmUnsupportedJoinException("$statement does not support the join `$join`");
            }
        }
    }
}
