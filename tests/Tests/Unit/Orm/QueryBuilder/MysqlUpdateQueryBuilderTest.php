<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\QueryBuilder;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Orm\Data\Join;
use Valkyrja\Orm\Data\Join\InnerJoin;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\Where\OrWhere;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Enum\JoinOperator;
use Valkyrja\Orm\Enum\JoinType;
use Valkyrja\Orm\QueryBuilder\MysqlUpdateQueryBuilder;
use Valkyrja\Orm\QueryBuilder\SqlSelectQueryBuilder;
use Valkyrja\Orm\Throwable\Exception\OrmUnsupportedJoinException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MysqlUpdateQueryBuilderTest extends TestCase
{
    private MysqlUpdateQueryBuilder $builder;

    /**
     * @return array<string, array{JoinType}>
     */
    public static function supportedJoinTypes(): array
    {
        return [
            'DEFAULT' => [JoinType::DEFAULT],
            'INNER'   => [JoinType::INNER],
            'LEFT'    => [JoinType::LEFT],
            'RIGHT'   => [JoinType::RIGHT],
        ];
    }

    /**
     * @return array<string, array{JoinType}>
     */
    public static function unsupportedJoinTypes(): array
    {
        return [
            'OUTER'      => [JoinType::OUTER],
            'FULL_OUTER' => [JoinType::FULL_OUTER],
        ];
    }

    protected function setUp(): void
    {
        $this->builder = new MysqlUpdateQueryBuilder('users');
    }

    public function testNoJoin(): void
    {
        $builder = $this->builder
            ->withSet(new Value('name', 'John'))
            ->withWhere(new Where(new Value('id', 1)));

        self::assertSame('UPDATE users SET name = :name WHERE id = :id', (string) $builder);
        self::assertSame(
            'UPDATE users u SET name = :name WHERE id = :id',
            (string) $builder->withAlias('u')
        );
    }

    public function testJoins(): void
    {
        $builder = $this->builder
            ->withJoin(
                new InnerJoin('profiles', 'users.id', 'profiles.user_id', Comparison::EQUALS, JoinOperator::ON),
                new InnerJoin('teams', 'profiles.team_id', 'teams.id', Comparison::EQUALS, JoinOperator::ON),
            )
            ->withSet(new Value('name', 'John'), new Value('age', 25))
            ->withWhere(new Where(new Value('active', true)), new OrWhere(new Value('admin', true)));

        self::assertSame(
            'UPDATE users INNER JOIN profiles ON users.id = profiles.user_id'
                . ' INNER JOIN teams ON profiles.team_id = teams.id SET users.name = :name, users.age = :age'
                . ' WHERE active = :active OR admin = :admin',
            (string) $builder
        );
    }

    public function testJoinsWithAnAlias(): void
    {
        $builder = $this->builder
            ->withAlias('u')
            ->withJoin(
                new InnerJoin('profiles', 'u.id', 'profiles.user_id', Comparison::EQUALS, JoinOperator::ON),
                new InnerJoin('teams', 'profiles.team_id', 'teams.id', Comparison::EQUALS, JoinOperator::ON),
            )
            ->withSet(new Value('name', 'John'), new Value('age', 25))
            ->withWhere(new Where(new Value('active', true)), new OrWhere(new Value('admin', true)));

        self::assertSame(
            'UPDATE users u INNER JOIN profiles ON u.id = profiles.user_id'
                . ' INNER JOIN teams ON profiles.team_id = teams.id SET u.name = :name, u.age = :age'
                . ' WHERE active = :active OR admin = :admin',
            (string) $builder
        );
    }

    public function testAQualifiedColumnIsNotQualifiedAgain(): void
    {
        $subquery = new SqlSelectQueryBuilder('names')->withColumns('name');
        $builder  = $this->builder
            ->withSet(new Value('users.name', $subquery))
            ->withJoin($this->createJoin(JoinType::INNER));

        self::assertStringContainsString(' SET users.name = (SELECT name FROM names)', (string) $builder);
    }

    #[DataProvider('supportedJoinTypes')]
    public function testSupportedJoinType(JoinType $type): void
    {
        self::assertStringContainsString('profiles', (string) $this->builder->withJoin($this->createJoin($type)));
    }

    #[DataProvider('unsupportedJoinTypes')]
    public function testUnsupportedJoinTypeThrows(JoinType $type): void
    {
        $join    = $this->createJoin($type);
        $builder = $this->builder->withJoin($join);

        $this->expectException(OrmUnsupportedJoinException::class);
        $this->expectExceptionMessage("A MySQL update does not support the join `$join`");

        (string) $builder;
    }

    private function createJoin(JoinType $type): Join
    {
        return new Join('profiles', 'users.id', 'profiles.user_id', Comparison::EQUALS, JoinOperator::ON, $type);
    }
}
