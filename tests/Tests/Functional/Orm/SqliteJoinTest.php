<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Orm;

use Override;
use PDO;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\Data\Join\InnerJoin;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\Where\OrWhere;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Enum\JoinOperator;
use Valkyrja\Orm\Manager\SqliteManager;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Runs the statements that hold a join on a SQLite database.
 */
final class SqliteJoinTest extends TestCase
{
    private PDO $pdo;

    private SqliteManager $manager;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->pdo->exec('CREATE TABLE authors (id INTEGER PRIMARY KEY, banned INTEGER, left_site INTEGER)');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, author_id INTEGER, status TEXT)');
        $this->pdo->exec('INSERT INTO authors VALUES (1, 1, 0), (2, 0, 1), (3, 0, 0)');
        $this->pdo->exec("INSERT INTO posts VALUES (1, 1, 'new'), (2, 2, 'new'), (3, 3, 'new'), (4, 9, 'new')");

        $this->manager = new SqliteManager($this->pdo, new Container());
    }

    public function testUpdateChangesOnlyTheJoinedRows(): void
    {
        $banned = new Value('banned', 1);
        $left   = new Value('left_site', 1);
        $status = new Value('status', 'archived');
        $update = $this->manager
            ->createQueryBuilder()
            ->update('posts')
            ->withAlias('p')
            ->withJoin(
                new InnerJoin('authors', 'p.author_id', 'authors.id', Comparison::EQUALS, JoinOperator::ON)
            )
            ->withSet($status)
            ->withWhere(new Where($banned), new OrWhere($left));

        $statement = $this->manager->prepare((string) $update);
        $statement->bindValue($status);
        $statement->bindValue($banned);
        $statement->bindValue($left);
        $statement->execute();

        self::assertSame(
            [1 => 'archived', 2 => 'archived', 3 => 'new', 4 => 'new'],
            $this->pdo->query('SELECT id, status FROM posts')->fetchAll(PDO::FETCH_KEY_PAIR)
        );
    }
}
