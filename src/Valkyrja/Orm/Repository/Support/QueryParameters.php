<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Repository\Support;

use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Value\ParameterValue;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndNotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\NotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\OrNotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\OrWhereGroup;
use Valkyrja\Orm\Enum\WhereType;
use Valkyrja\Orm\QueryBuilder\Abstract\SqlQueryBuilder;
use Valkyrja\Orm\QueryBuilder\Contract\QueryBuilderContract;

use function array_key_exists;
use function array_keys;
use function array_map;
use function array_push;
use function is_array;
use function preg_match;
use function preg_quote;

final class QueryParameters
{
    /** @var array<array-key, true> */
    private array $used = [];

    /**
     * Get the where clauses, each with a bind parameter that no other value in the query uses.
     *
     * @param Where ...$where The where clauses
     *
     * @return Where[]
     */
    public function getNamedWhere(Where ...$where): array
    {
        $values = $this->getNamedValues(...array_map(static fn (Where $clause): Value => $clause->value, $where));

        foreach ($where as $key => $clause) {
            $where[$key] = $this->getWhereWithValue($clause, $values[$key]);
        }

        return $where;
    }

    /**
     * Get the values, each with a bind parameter that no other value in the query uses.
     *
     * @param Value ...$values The values
     *
     * @return Value[]
     */
    public function getNamedValues(Value ...$values): array
    {
        // Name the subqueries last, so a value of the outer query keeps its own name.
        foreach ($values as $key => $value) {
            if (! $value->value instanceof QueryBuilderContract) {
                $values[$key] = $this->getNamedValue($value, $value->value);
            }
        }

        foreach ($values as $key => $value) {
            if ($value->value instanceof SqlQueryBuilder) {
                $values[$key] = $this->getNamedSubquery($value, $value->value);
            }
        }

        return $values;
    }

    /**
     * Get the values to bind, with the values of each subquery.
     *
     * @param Value ...$values The values
     *
     * @return Value[]
     */
    public function getBindValues(Value ...$values): array
    {
        $bind = [];

        foreach ($values as $value) {
            $bind[] = $value instanceof ParameterValue
                ? $value->getBindValue()
                : $value;

            if ($value->value instanceof SqlQueryBuilder) {
                array_push($bind, ...$this->getSubqueryBindValues(...$value->value->getWhere()));
            }
        }

        return $bind;
    }

    /**
     * Get the values to bind for the where clauses of a subquery.
     *
     * @param Where|WhereGroup ...$where The where clauses
     *
     * @return Value[]
     */
    private function getSubqueryBindValues(Where|WhereGroup ...$where): array
    {
        $bind = [];

        foreach ($where as $clause) {
            if ($clause instanceof WhereGroup) {
                array_push($bind, ...$this->getSubqueryBindValues(...$clause->where));
            } elseif ($clause->value->value instanceof QueryBuilderContract || $this->hasParameter($clause)) {
                array_push($bind, ...$this->getBindValues($clause->value));
            }
        }

        return $bind;
    }

    /**
     * Determine whether a where clause renders the bind parameter of its value.
     */
    private function hasParameter(Where $where): bool
    {
        $value = $where->value instanceof ParameterValue
            ? $where->value->getBindValue()
            : $where->value;
        $names = $this->getParameterNames($value->name, $value->value);

        // PDO rejects a value whose parameter the query does not hold, and a clause can render its own text.
        return preg_match('/:' . preg_quote($names[0], '/') . '(?!\w)/', (string) $where) === 1;
    }

    /**
     * Get a value with a bind parameter that no other value in the query uses.
     *
     * @param array<array-key, scalar|null>|scalar|null $content The content of the value
     */
    private function getNamedValue(Value $value, array|string|float|int|bool|null $content): Value
    {
        $parameter = $value->name;

        for ($suffix = 2; $this->isUsed($parameter, $content); $suffix++) {
            $parameter = $value->name . '_' . ((string) $suffix);
        }

        // A value that renders its own text cannot take another name.
        if ($parameter !== $value->name && (string) $value !== (string) new Value($value->name, $content)) {
            $parameter = $value->name;
        }

        foreach ($this->getParameterNames($parameter, $content) as $name) {
            $this->used[$name] = true;
        }

        return $parameter === $value->name
            ? $value
            : new ParameterValue(name: $value->name, value: $content, parameter: $parameter);
    }

    /**
     * Get a value whose subquery holds only bind parameters that no other value in the query uses.
     */
    private function getNamedSubquery(Value $value, SqlQueryBuilder $subquery): Value
    {
        $where = $subquery->getWhere();
        $named = array_map(
            fn (Where|WhereGroup $clause): Where|WhereGroup => $clause instanceof WhereGroup
                ? $this->getNamedGroup($clause)
                : $this->getNamedWhere($clause)[0],
            $where
        );

        // A value that renders its own text cannot take another subquery.
        if ($named === $where || (string) $value !== (string) new Value($value->name, $subquery)) {
            return $value;
        }

        return new Value(name: $value->name, value: $subquery->withWhere(...$named));
    }

    /**
     * Get a where group whose clauses hold only bind parameters that no other value in the query uses.
     */
    private function getNamedGroup(WhereGroup $group): WhereGroup
    {
        $where = $this->getNamedWhere(...$group->where);

        if ($where === $group->where) {
            return $group;
        }

        $original = $this->getWhereGroup($group->getType(), ...$group->where);

        // A group that renders its own text cannot take other clauses.
        return (string) $group === (string) $original
            ? $this->getWhereGroup($group->getType(), ...$where)
            : $group;
    }

    /**
     * Get a where clause with another value.
     */
    private function getWhereWithValue(Where $where, Value $value): Where
    {
        if ($value === $where->value) {
            return $where;
        }

        $original = new Where($where->value, $where->comparison, $where->type);

        // A clause that renders its own text cannot take another value.
        return (string) $where === (string) $original
            ? new Where($value, $where->comparison, $where->type)
            : $where;
    }

    /**
     * Get the where group for a type.
     */
    private function getWhereGroup(WhereType $type, Where ...$where): WhereGroup
    {
        return match ($type) {
            WhereType::AND     => new AndWhereGroup(...$where),
            WhereType::OR      => new OrWhereGroup(...$where),
            WhereType::NOT     => new NotWhereGroup(...$where),
            WhereType::AND_NOT => new AndNotWhereGroup(...$where),
            WhereType::OR_NOT  => new OrNotWhereGroup(...$where),
            default            => new WhereGroup(...$where),
        };
    }

    /**
     * Determine whether another value in the query uses a bind parameter of a value.
     *
     * @param non-empty-string                          $parameter The name of the bind parameter
     * @param array<array-key, scalar|null>|scalar|null $content   The content of the value
     */
    private function isUsed(string $parameter, array|string|float|int|bool|null $content): bool
    {
        foreach ($this->getParameterNames($parameter, $content) as $name) {
            if (array_key_exists($name, $this->used)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the names of the bind parameters that a value renders.
     *
     * @param non-empty-string                                               $parameter The name of the bind parameter
     * @param QueryBuilderContract|array<array-key, scalar|null>|scalar|null $content   The content of the value
     *
     * @return non-empty-list<non-empty-string>
     */
    private function getParameterNames(string $parameter, QueryBuilderContract|array|string|float|int|bool|null $content): array
    {
        // An empty list renders one parameter with the plain name.
        if (! is_array($content) || $content === []) {
            return [$parameter];
        }

        return array_map(static fn (int|string $key): string => $parameter . ((string) $key), array_keys($content));
    }
}
