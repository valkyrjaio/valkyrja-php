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

use ReflectionProperty;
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

use function array_keys;
use function array_map;
use function array_push;
use function is_array;
use function preg_match;
use function preg_quote;

final class QueryParameters
{
    /**
     * The names that a value uses.
     *
     * @var array<array-key, true>
     */
    private array $used = [];

    /**
     * The names that every value of the query renders before a value takes another name.
     *
     * @var array<array-key, true>
     */
    private array $plain = [];

    /**
     * The names of the values that cannot take another name.
     *
     * @var array<array-key, true>
     */
    private array $fixed = [];

    /**
     * Get the where clauses, each with a bind parameter that no other value in the query uses.
     *
     * @param Where ...$where The where clauses
     *
     * @return Where[]
     */
    public function getNamedWhere(Where ...$where): array
    {
        $this->reserveNames(false, ...$where);

        return $this->getNamedClauses(...$where);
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
        return array_map(
            static fn (Where $clause): Value => $clause->value,
            $this->getNamedWhere(...array_map(static fn (Value $value): Where => new Where($value), $values))
        );
    }

    /**
     * Get the values to bind to a query, with the values of each subquery.
     *
     * @param string $query     The query
     * @param Value  ...$values The values
     *
     * @return Value[]
     */
    public function getBindValues(string $query, Value ...$values): array
    {
        $bind = [];

        foreach ($values as $value) {
            if ($value instanceof ParameterValue) {
                array_push($bind, ...$this->getRenderedValues($query, $value->getBindValue()));

                continue;
            }

            $bind[] = $value;

            if ($value->value instanceof SqlQueryBuilder) {
                array_push($bind, ...$this->getSubqueryBindValues($query, ...$this->getSubqueryWhere($value->value)));
            }
        }

        return $bind;
    }

    /**
     * Get the values to bind for the where clauses of a subquery.
     *
     * @param string           $query    The query
     * @param Where|WhereGroup ...$where The where clauses
     *
     * @return Value[]
     */
    private function getSubqueryBindValues(string $query, Where|WhereGroup ...$where): array
    {
        $bind = [];

        foreach ($where as $clause) {
            if ($clause instanceof WhereGroup) {
                array_push($bind, ...$this->getSubqueryBindValues($query, ...$clause->where));
            } elseif ($clause->value->value instanceof QueryBuilderContract) {
                array_push($bind, ...$this->getBindValues($query, $clause->value));
            } elseif ($this->hasParameter($clause)) {
                array_push($bind, ...$this->getRenderedValues($query, $this->getBindValue($clause->value)));
            }
        }

        return $bind;
    }

    /**
     * Get the value when the query renders its bind parameter.
     *
     * @return Value[]
     */
    private function getRenderedValues(string $query, Value $value): array
    {
        // PDO rejects a value whose parameter the query does not hold, and a builder can render its own text.
        return $this->isRendered($query, $value)
            ? [$value]
            : [];
    }

    /**
     * Get a value under the name of its bind parameter.
     */
    private function getBindValue(Value $value): Value
    {
        return $value instanceof ParameterValue
            ? $value->getBindValue()
            : $value;
    }

    /**
     * Reserve the name of every value, so a generated name never takes one of them.
     *
     * @param bool             $isFixed  Whether the clauses are in a part of the query that renders its own text
     * @param Where|WhereGroup ...$where The where clauses
     */
    private function reserveNames(bool $isFixed, Where|WhereGroup ...$where): void
    {
        foreach ($where as $clause) {
            if ($clause instanceof WhereGroup) {
                $this->reserveNames($isFixed || $this->getGroupType($clause) === null, ...$clause->where);

                continue;
            }

            $content = $clause->value->value;

            if ($content instanceof SqlQueryBuilder) {
                $this->reserveNames($isFixed || ! $this->isPlain($clause), ...$this->getSubqueryWhere($content));

                continue;
            }

            if ($content instanceof QueryBuilderContract || ! $this->hasParameter($clause)) {
                continue;
            }

            foreach ($this->getParameterNames($this->getBindValue($clause->value)->name, $content) as $name) {
                $this->plain[$name] = true;

                if ($isFixed || ! $this->isPlain($clause)) {
                    $this->fixed[$name] = true;
                }
            }
        }
    }

    /**
     * Get the where clauses with named values.
     *
     * @return Where[]
     */
    private function getNamedClauses(Where ...$where): array
    {
        // Name the subqueries last, so a value of the outer query keeps its own name.
        foreach ($where as $key => $clause) {
            $content = $clause->value->value;

            if (! $content instanceof QueryBuilderContract && $this->isPlain($clause)) {
                $where[$key] = $this->getWhereWithValue($clause, $this->getNamedValue($clause->value, $content));
            }
        }

        foreach ($where as $key => $clause) {
            $content = $clause->value->value;

            if ($content instanceof SqlQueryBuilder && $this->isPlain($clause)) {
                $where[$key] = $this->getWhereWithValue($clause, $this->getNamedSubquery($clause->value, $content));
            }
        }

        return $where;
    }

    /**
     * Get a value with its name in the query.
     *
     * @param array<array-key, scalar|null>|scalar|null $content The content of the value
     */
    private function getNamedValue(Value $value, array|string|float|int|bool|null $content): Value
    {
        $parameter = $value->name;
        $names     = $this->getParameterNames($parameter, $content);

        if ($this->hasAny($names, $this->used + $this->fixed)) {
            for ($suffix = 2; $this->hasAny($names, $this->used + $this->plain); $suffix++) {
                $parameter = $value->name . '_' . ((string) $suffix);
                $names     = $this->getParameterNames($parameter, $content);
            }
        }

        foreach ($names as $name) {
            $this->used[$name] = true;
        }

        return $parameter === $value->name
            ? $value
            : new ParameterValue(name: $value->name, value: $content, parameter: $parameter);
    }

    /**
     * Get a value whose subquery holds named values.
     */
    private function getNamedSubquery(Value $value, SqlQueryBuilder $subquery): Value
    {
        $where = $this->getSubqueryWhere($subquery);
        $named = array_map(
            fn (Where|WhereGroup $clause): Where|WhereGroup => $clause instanceof WhereGroup
                ? $this->getNamedGroup($clause)
                : $this->getNamedClauses($clause)[0],
            $where
        );

        if ($named === $where) {
            return $value;
        }

        // An application can override withWhere() to add clauses, and the clauses here hold them already.
        $new = clone $subquery;
        $this->getWhereProperty()->setValue($new, $named);

        return new Value(name: $value->name, value: $new);
    }

    /**
     * Get the where group with named values.
     */
    private function getNamedGroup(WhereGroup $group): WhereGroup
    {
        $type = $this->getGroupType($group);

        if ($type === null) {
            return $group;
        }

        $where = $this->getNamedClauses(...$group->where);

        return $where === $group->where
            ? $group
            : $this->getWhereGroup($type, ...$where);
    }

    /**
     * Get a where clause with a value.
     */
    private function getWhereWithValue(Where $where, Value $value): Where
    {
        return $value === $where->value
            ? $where
            : new Where($value, $where->comparison, $where->type);
    }

    /**
     * Determine whether a where clause renders the text that the framework renders for it.
     *
     * Another clause can replace a plain clause, and nothing can replace a clause that renders its own text.
     */
    private function isPlain(Where $where): bool
    {
        $value = new Value($where->value->name, $where->value->value);

        return (string) $where === (string) new Where($value, $where->comparison, $where->type);
    }

    /**
     * Get the type of a where group, or null when the group renders its own text.
     */
    private function getGroupType(WhereGroup $group): WhereType|null
    {
        foreach (WhereType::cases() as $type) {
            if ((string) $group === (string) $this->getWhereGroup($type, ...$group->where)) {
                return $type;
            }
        }

        return null;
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
     * Get the where clauses of a subquery.
     *
     * @return array<Where|WhereGroup>
     */
    private function getSubqueryWhere(SqlQueryBuilder $subquery): array
    {
        /** @var array<Where|WhereGroup> $where */
        $where = $this->getWhereProperty()->getValue($subquery);

        return $where;
    }

    /**
     * Get the property of a query builder that holds the where clauses.
     */
    private function getWhereProperty(): ReflectionProperty
    {
        // A new accessor on the builder can clash with a method of an application's subclass.
        return new ReflectionProperty(SqlQueryBuilder::class, 'where');
    }

    /**
     * Determine whether a where clause renders the bind parameter of its value.
     */
    private function hasParameter(Where $where): bool
    {
        return $this->isRendered((string) $where, $this->getBindValue($where->value));
    }

    /**
     * Determine whether a text holds the bind parameter of a value.
     */
    private function isRendered(string $text, Value $value): bool
    {
        $names = $this->getParameterNames($value->name, $value->value);

        return preg_match('/:' . preg_quote($names[0], '/') . '(?!\w)/', $text) === 1;
    }

    /**
     * Determine whether a set holds any of the names.
     *
     * @param non-empty-string[]     $names The names
     * @param array<array-key, true> $set   The set
     */
    private function hasAny(array $names, array $set): bool
    {
        foreach ($names as $name) {
            if (isset($set[$name])) {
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
