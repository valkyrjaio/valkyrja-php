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

use Stringable;
use Valkyrja\Orm\Data\Join;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Enum\JoinOperator;
use Valkyrja\Orm\Enum\JoinType;
use Valkyrja\Orm\QueryBuilder\Contract\InsertQueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\Contract\QueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\SqlInsertQueryBuilder;
use Valkyrja\Orm\Throwable\Exception\OrmUnsupportedJoinException;
use Valkyrja\Orm\Throwable\Exception\OrmUnsupportedWhereException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class SqlInsertQueryBuilderTest extends TestCase
{
    protected SqlInsertQueryBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new SqlInsertQueryBuilder('users');
    }

    public function testInstanceOfContracts(): void
    {
        self::assertInstanceOf(InsertQueryBuilderContract::class, $this->builder);
        self::assertInstanceOf(QueryBuilderContract::class, $this->builder);
        self::assertInstanceOf(Stringable::class, $this->builder);
    }

    public function testDefaultQueryStructure(): void
    {
        $query = (string) $this->builder;

        self::assertStringContainsString('INSERT INTO users', $query);
    }

    public function testWithSetReturnsNewInstance(): void
    {
        $value      = new Value('name', 'John');
        $newBuilder = $this->builder->withSet($value);

        self::assertNotSame($this->builder, $newBuilder);
    }

    public function testWithSetAddsValues(): void
    {
        $name  = new Value('name', 'John');
        $email = new Value('email', 'john@example.com');

        $newBuilder = $this->builder->withSet($name, $email);

        $query = (string) $newBuilder;

        self::assertStringContainsString('INSERT INTO users', $query);
        self::assertStringContainsString('(name, email)', $query);
        self::assertStringContainsString('VALUES', $query);
        self::assertStringContainsString(':name', $query);
        self::assertStringContainsString(':email', $query);
    }

    public function testWithAddedSetAppendsValues(): void
    {
        $name  = new Value('name', 'John');
        $email = new Value('email', 'john@example.com');
        $age   = new Value('age', 25);

        $newBuilder = $this->builder
            ->withSet($name, $email)
            ->withAddedSet($age);

        $query = (string) $newBuilder;

        self::assertStringContainsString('name', $query);
        self::assertStringContainsString('email', $query);
        self::assertStringContainsString('age', $query);
    }

    public function testWithFromReturnsNewInstance(): void
    {
        $newBuilder = $this->builder->withFrom('posts');

        self::assertNotSame($this->builder, $newBuilder);
        self::assertStringContainsString('INTO posts', (string) $newBuilder);
    }

    public function testWithAliasAddsAlias(): void
    {
        $name       = new Value('name', 'John');
        $newBuilder = $this->builder
            ->withAlias('u')
            ->withSet($name);

        $query = (string) $newBuilder;

        self::assertSame('INSERT INTO users u (name) VALUES (:name)', $query);
    }

    public function testWithJoinThrows(): void
    {
        $join    = new Join(
            'posts',
            'users.id',
            'posts.user_id',
            Comparison::EQUALS,
            JoinOperator::ON,
            JoinType::INNER
        );
        $builder = $this->builder->withSet(new Value('name', 'John'))->withJoin($join);

        $this->expectException(OrmUnsupportedJoinException::class);
        $this->expectExceptionMessage("An insert does not support the join `$join`");

        (string) $builder;
    }

    public function testWithAddedJoinThrows(): void
    {
        $join    = new Join(
            'posts',
            'users.id',
            'posts.user_id',
            Comparison::EQUALS,
            JoinOperator::ON,
            JoinType::INNER
        );
        $builder = $this->builder->withSet(new Value('name', 'John'))->withAddedJoin($join);

        $this->expectException(OrmUnsupportedJoinException::class);
        $this->expectExceptionMessage("An insert does not support the join `$join`");

        (string) $builder;
    }

    public function testWithAddedSetLeavesTheEarlierBuilderAsItWas(): void
    {
        $builder = $this->builder->withSet(new Value('name', 'John'));
        $query   = (string) $builder;

        $builder->withAddedSet(new Value('email', 'john@example.com'));

        self::assertSame($query, (string) $builder);
    }

    public function testWithWhereThrows(): void
    {
        $builder = $this->builder
            ->withSet(new Value('name', 'John'))
            ->withWhere(new Where(new Value('id', 1)));

        $this->expectException(OrmUnsupportedWhereException::class);
        $this->expectExceptionMessage('An insert does not support a where');

        (string) $builder;
    }

    public function testWithAddedWhereGroupThrows(): void
    {
        $builder = $this->builder
            ->withSet(new Value('name', 'John'))
            ->withAddedWhere(new WhereGroup(new Where(new Value('id', 1))));

        $this->expectException(OrmUnsupportedWhereException::class);
        $this->expectExceptionMessage('An insert does not support a where');

        (string) $builder;
    }

    public function testImmutability(): void
    {
        $originalQuery = (string) $this->builder;

        $this->builder->withSet(new Value('name', 'John'));

        self::assertSame($originalQuery, (string) $this->builder);
    }

    public function testInsertWithMultipleValues(): void
    {
        $values = [
            new Value('name', 'John Doe'),
            new Value('email', 'john@example.com'),
            new Value('age', 30),
            new Value('active', true),
        ];

        $newBuilder = $this->builder->withSet(...$values);

        $query = (string) $newBuilder;

        self::assertStringContainsString('INSERT INTO users', $query);
        self::assertStringContainsString('name', $query);
        self::assertStringContainsString('email', $query);
        self::assertStringContainsString('age', $query);
        self::assertStringContainsString('active', $query);
        self::assertStringContainsString('VALUES', $query);
    }
}
