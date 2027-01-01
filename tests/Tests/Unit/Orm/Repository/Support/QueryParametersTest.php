<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\Repository\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Value\ParameterValue;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\Where\AndWhere;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndNotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\NotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\OrNotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\OrWhereGroup;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\QueryBuilder\Contract\QueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\Contract\SelectQueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\SqlSelectQueryBuilder;
use Valkyrja\Orm\Repository\Support\QueryParameters;
use Valkyrja\Tests\Fixtures\Orm\Data\LowerValueFixture;
use Valkyrja\Tests\Fixtures\Orm\Data\LowerWhereFixture;
use Valkyrja\Tests\Fixtures\Orm\Data\LowerWhereGroupFixture;
use Valkyrja\Tests\Fixtures\Orm\Data\NullWhereFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function implode;
use function str_replace;

final class QueryParametersTest extends TestCase
{
    /**
     * @return iterable<string, array{Where[], string, array<array{string, mixed}>}>
     */
    public static function whereProvider(): iterable
    {
        yield 'a taken suffix' => [
            [
                new Where(new Value('id_2', 1)),
                new AndWhere(new Value('id', 2)),
                new AndWhere(new Value('id', 3)),
            ],
            'id_2 = :id_2 AND id = :id AND id = :id_3',
            [['id_2', 1], ['id', 2], ['id_3', 3]],
        ];

        yield 'a later column with the name of a suffix' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('id', 2)),
                new AndWhere(new Value('id_2', 3)),
            ],
            'id = :id AND id = :id_3 AND id_2 = :id_2',
            [['id', 1], ['id_3', 2], ['id_2', 3]],
        ];

        yield 'a column with the name of a suffix in a subquery' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('id', 2)),
                new AndWhere(new Value('id', self::subquery(new Where(new Value('id_2', 3))))),
            ],
            'id = :id AND id = :id_3 AND id = (SELECT * FROM sub WHERE id_2 = :id_2)',
            [['id', 1], ['id_3', 2], ['id', null], ['id_2', 3]],
        ];

        yield 'a value that already has another parameter' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('id', 2)),
                new AndWhere(new ParameterValue('name', 3, 'id_2')),
            ],
            'id = :id AND id = :id_3 AND name = :id_2',
            [['id', 1], ['id_3', 2], ['id_2', 3]],
        ];

        yield 'a list beside a column with the name of its parameter' => [
            [new Where(new Value('id', [1, 2]), Comparison::IN), new AndWhere(new Value('id0', 3))],
            'id IN (:id0, :id1) AND id0 = :id0_2',
            [['id', [1, 2]], ['id0_2', 3]],
        ];

        yield 'a list' => [
            [
                new Where(new Value('id', [1, 2]), Comparison::IN),
                new AndWhere(new Value('id', ['a' => 3, 0 => 4]), Comparison::IN),
            ],
            'id IN (:id0, :id1) AND id IN (:id_2a, :id_20)',
            [['id', [1, 2]], ['id_2', ['a' => 3, 0 => 4]]],
        ];

        yield 'an outer value after a subquery keeps its name' => [
            [
                new Where(new Value('id', self::subquery(new Where(new Value('id', 1)))), Comparison::IN),
                new AndWhere(new Value('id', 2)),
            ],
            'id IN (SELECT * FROM sub WHERE id = :id_2) AND id = :id',
            [['id', null], ['id_2', 1], ['id', 2]],
        ];

        yield 'a value that renders its own text keeps its name' => [
            [new Where(new LowerValueFixture('id', 1)), new AndWhere(new LowerValueFixture('id', 1))],
            'id = LOWER(:id) AND id = LOWER(:id)',
            [['id', 1], ['id', 1]],
        ];

        yield 'a clause that renders its own text keeps its value' => [
            [new Where(new Value('id', 1)), new LowerWhereFixture(new Value('id', 2))],
            'id = :id_2 LOWER(id) = :id',
            [['id_2', 1], ['id', 2]],
        ];

        yield 'a clause of a subquery that renders its own text' => [
            [new Where(new Value('id', self::subquery(new LowerWhereFixture(new Value('name', 'a')))), Comparison::IN)],
            'id IN (SELECT * FROM sub WHERE LOWER(name) = :name)',
            [['id', null], ['name', 'a']],
        ];

        yield 'a clause of a subquery that renders no parameter binds nothing' => [
            [
                new Where(
                    new Value('id', self::subquery(new NullWhereFixture(new Value('name')), new AndWhere(new Value('name2', 'a')))),
                    Comparison::IN
                ),
            ],
            'id IN (SELECT * FROM sub WHERE name IS NULL AND name2 = :name2)',
            [['id', null], ['name2', 'a']],
        ];

        yield 'a subquery in a value that renders its own text' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new LowerValueFixture('id', self::subquery(new Where(new Value('id', 2))))),
            ],
            'id = :id_2 AND id = LOWER((SELECT * FROM sub WHERE id = :id))',
            [['id_2', 1], ['id', null], ['id', 2]],
        ];

        yield 'a group that renders its own text' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('id', self::subquery(new LowerWhereGroupFixture(new Where(new Value('id', 2)))))),
            ],
            'id = :id_2 AND id = (SELECT * FROM sub WHERE LOWER(id = :id))',
            [['id_2', 1], ['id', null], ['id', 2]],
        ];

        yield 'a clause that renders its own text after a group' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('id', self::subquery(
                    new WhereGroup(new Where(new Value('name', 'a'))),
                    new LowerWhereFixture(new Value('id', 2))
                ))),
            ],
            'id = :id_2 AND id = (SELECT * FROM sub WHERE (name = :name) LOWER(id) = :id)',
            [['id_2', 1], ['id', null], ['name', 'a'], ['id', 2]],
        ];

        yield 'a clause that renders its own text after a subquery' => [
            [
                new Where(new Value('id', 1)),
                new AndWhere(new Value('post', self::subquery(new Where(new Value('name', 'a'))))),
                new LowerWhereFixture(new Value('id', 2)),
            ],
            'id = :id_2 AND post = (SELECT * FROM sub WHERE name = :name) LOWER(id) = :id',
            [['id_2', 1], ['post', null], ['name', 'a'], ['id', 2]],
        ];

        yield 'a clause that renders its own text after a clause with no parameter' => [
            [
                new Where(new Value('id', 1)),
                new NullWhereFixture(new Value('name')),
                new LowerWhereFixture(new Value('id', 2)),
            ],
            'id = :id_2 name IS NULL LOWER(id) = :id',
            [['id_2', 1], ['name', null], ['id', 2]],
        ];

        yield 'a clause with no parameter takes no name' => [
            [
                new Where(new Value('id', self::subquery(
                    new Where(new Value('name', 'a')),
                    new NullWhereFixture(new Value('name'))
                ))),
            ],
            'id = (SELECT * FROM sub WHERE name = :name name IS NULL)',
            [['id', null], ['name', 'a']],
        ];
    }

    /**
     * @return iterable<string, array{WhereGroup}>
     */
    public static function groupProvider(): iterable
    {
        $where = new Where(new Value('id', 1));

        yield 'default' => [new WhereGroup($where)];

        yield 'and' => [new AndWhereGroup($where)];

        yield 'or' => [new OrWhereGroup($where)];

        yield 'not' => [new NotWhereGroup($where)];

        yield 'and not' => [new AndNotWhereGroup($where)];

        yield 'or not' => [new OrNotWhereGroup($where)];
    }

    private static function subquery(Where|WhereGroup ...$where): SelectQueryBuilderContract
    {
        return new SqlSelectQueryBuilder('sub')->withWhere(...$where);
    }

    public function testBindsNoValueThatTheQueryDoesNotRender(): void
    {
        $parameters = new QueryParameters();
        $values     = $parameters->getNamedValues(
            new Value('id', 1),
            new Value('id', 2),
            new Value('name', self::subquery(new Where(new Value('grade', 5)))),
        );

        self::assertSame([$values[0], $values[2]], $parameters->getBindValues('id = :id AND id_2 = :id_20', ...$values));
    }

    /**
     * @param Where[]                     $where
     * @param array<array{string, mixed}> $expected
     */
    #[DataProvider('whereProvider')]
    public function testNamesAndBindsTheWhereValues(array $where, string $query, array $expected): void
    {
        $parameters = new QueryParameters();
        $named      = $parameters->getNamedWhere(...$where);

        self::assertSame($query, implode(' ', $named));
        self::assertSame($expected, $this->getBound($parameters, ...$named));
    }

    #[DataProvider('groupProvider')]
    public function testKeepsTheTypeOfAGroup(WhereGroup $group): void
    {
        $subquery = self::subquery($group);
        $text     = (string) $subquery;
        $named    = new QueryParameters()->getNamedValues(new Value('id', 1), new Value('id', $subquery));

        self::assertSame(
            '(SELECT * FROM sub WHERE ' . str_replace(':id', ':id_2', (string) $group) . ')',
            (string) $named[1]
        );
        self::assertSame($text, (string) $subquery);
    }

    public function testReturnsTheSameClausesWhenNoNameIsTaken(): void
    {
        $where = [
            new Where(new Value('id', 1)),
            new AndWhere(new Value('id', self::subquery(new WhereGroup(new Where(new Value('name', 'a')))))),
        ];

        self::assertSame($where, new QueryParameters()->getNamedWhere(...$where));
    }

    public function testKeepsAQueryBuilderOfTheApplication(): void
    {
        $builder = $this->createMock(QueryBuilderContract::class);
        $builder->expects($this->never())->method('withWhere');

        $value      = new Value('id', $builder);
        $parameters = new QueryParameters();

        self::assertSame([$value], $parameters->getNamedValues($value));
        self::assertSame([$value], $parameters->getBindValues('', $value));
    }

    /**
     * Get the name and the value of each value to bind, with null for a subquery.
     *
     * @return array<array{string, mixed}>
     */
    private function getBound(QueryParameters $parameters, Where ...$where): array
    {
        return array_map(
            static fn (Value $value): array => [
                $value->name,
                $value->value instanceof QueryBuilderContract ? null : $value->value,
            ],
            $parameters->getBindValues(
                implode(' ', $where),
                ...array_map(static fn (Where $clause): Value => $clause->value, $where)
            )
        );
    }
}
