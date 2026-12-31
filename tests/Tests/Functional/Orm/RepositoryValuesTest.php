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
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\Where\AndWhere;
use Valkyrja\Orm\Data\Where\OrWhere;
use Valkyrja\Orm\Data\WhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndNotWhereGroup;
use Valkyrja\Orm\Data\WhereGroup\AndWhereGroup;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Manager\SqliteManager;
use Valkyrja\Orm\QueryBuilder\Contract\SelectQueryBuilderContract;
use Valkyrja\Orm\QueryBuilder\SqlSelectQueryBuilder;
use Valkyrja\Orm\Registry\EntityMetadataRegistry;
use Valkyrja\Orm\Repository\Repository;
use Valkyrja\Tests\Fixtures\Orm\Data\LowerValueFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\EntitySubqueryFixture;
use Valkyrja\Tests\Fixtures\Orm\QueryBuilder\ScopedSelectFixture;
use Valkyrja\Tests\Fixtures\Orm\QueryBuilder\UnfilteredSelectFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_map;

/**
 * Test the values that a repository binds, against a real database.
 */
final class RepositoryValuesTest extends TestCase
{
    private PDO $pdo;

    /** @var Repository<EntitySubqueryFixture> */
    private Repository $repository;

    /**
     * @return iterable<string, array{Where[], int[]}>
     */
    public static function conditionsProvider(): iterable
    {
        yield 'two conditions on one column' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(new Value('id', 3), Comparison::LESS_THAN),
            ],
            [2],
        ];

        yield 'three conditions on one column' => [
            [
                new Where(new Value('id', 1)),
                new OrWhere(new Value('id', 2)),
                new OrWhere(new Value('id', 4)),
            ],
            [1, 2, 4],
        ];

        yield 'a list before a condition on the same column' => [
            [
                new Where(new Value('id', [1, 2, 3]), Comparison::IN),
                new AndWhere(new Value('id', 1), Comparison::GREATER_THAN),
            ],
            [2, 3],
        ];

        yield 'a list after a condition on the same column' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(new Value('id', [1, 2, 3]), Comparison::IN),
            ],
            [2, 3],
        ];

        yield 'two lists on the same column' => [
            [
                new Where(new Value('id', [1, 2, 3]), Comparison::IN),
                new AndWhere(new Value('id', [2, 3]), Comparison::NOT_IN),
            ],
            [1],
        ];

        yield 'two conditions on one column before a column with the name of a suffix' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(new Value('id', 4), Comparison::LESS_THAN),
                new AndWhere(new Value('id_2', 300)),
            ],
            [3],
        ];

        yield 'a list with a parameter that is also a column' => [
            [
                new Where(new Value('id', [2, 3]), Comparison::IN),
                new AndWhere(new Value('id0', 20)),
            ],
            [2],
        ];

        yield 'an empty list before a condition on the same column' => [
            [
                new Where(new Value('id', []), Comparison::IN),
                new OrWhere(new Value('id', 3), Comparison::GREATER_THAN),
            ],
            [4],
        ];

        yield 'a subquery with a value' => [
            [new Where(new Value('id', self::reviews(new Where(new Value('grade', 5)))), Comparison::IN)],
            [1, 3],
        ];

        yield 'a subquery with no value' => [
            [new Where(new Value('id', self::reviews()), Comparison::IN)],
            [1, 2, 3],
        ];

        yield 'a subquery with two conditions on one column' => [
            [
                new Where(
                    new Value(
                        'id',
                        self::reviews(
                            new Where(new Value('grade', 2), Comparison::GREATER_THAN),
                            new AndWhere(new Value('grade', 5), Comparison::LESS_THAN),
                        )
                    ),
                    Comparison::IN
                ),
            ],
            [2],
        ];

        yield 'a subquery before a condition on the column name that it uses' => [
            [
                new Where(new Value('id', self::reviews(new Where(new Value('id', 11)))), Comparison::IN),
                new OrWhere(new Value('id', 4)),
            ],
            [2, 4],
        ];

        yield 'a subquery after a condition on the column name that it uses' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(
                    new Value('id', self::reviews(new Where(new Value('id', [10, 11]), Comparison::IN))),
                    Comparison::IN
                ),
            ],
            [2],
        ];

        yield 'two subqueries on the same column' => [
            [
                new Where(new Value('id', self::reviews(new Where(new Value('grade', 5)))), Comparison::IN),
                new OrWhere(new Value('id', self::reviews(new Where(new Value('grade', 3)))), Comparison::IN),
            ],
            [1, 2, 3],
        ];

        yield 'a value that renders its own text after a condition on the same column' => [
            [
                new Where(new Value('id', 2)),
                new OrWhere(new LowerValueFixture('id', 4)),
            ],
            [2, 4],
        ];

        yield 'a subquery whose builder renders no where clause' => [
            [new Where(new Value('id', new UnfilteredSelectFixture('reviews')->withColumns('test_id')->withWhere(new Where(new Value('grade', 5)))), Comparison::IN)],
            [1, 2, 3],
        ];

        yield 'a subquery whose builder adds a where clause' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(
                    new Value(
                        'id',
                        new ScopedSelectFixture('reviews')
                            ->withColumns('test_id')
                            ->withWhere(new AndWhere(new Value('id', 10), Comparison::GREATER_THAN))
                    ),
                    Comparison::IN
                ),
            ],
            [3],
        ];

        yield 'a nested subquery' => [
            [
                new Where(new Value('id', 1), Comparison::GREATER_THAN),
                new AndWhere(
                    new Value(
                        'id',
                        self::reviews(
                            new Where(
                                new Value(
                                    'id',
                                    self::reviews(new Where(new Value('id', 12)))->withColumns('id')
                                ),
                                Comparison::IN
                            ),
                            new AndWhere(new Value('grade', 5)),
                        )
                    ),
                    Comparison::IN
                ),
            ],
            [3],
        ];

        yield 'groups in a subquery' => [
            [
                new Where(new Value('id', 3), Comparison::LESS_THAN),
                new AndWhere(
                    new Value(
                        'id',
                        self::reviews(
                            new WhereGroup(
                                new Where(new Value('grade', 3)),
                                new OrWhere(new Value('grade', 5)),
                            ),
                            new AndWhereGroup(new Where(new Value('id', 9), Comparison::GREATER_THAN)),
                            new AndNotWhereGroup(new Where(new Value('id', 10))),
                        )
                    ),
                    Comparison::IN
                ),
            ],
            [2],
        ];
    }

    private static function reviews(Where|WhereGroup ...$where): SelectQueryBuilderContract
    {
        return new SqlSelectQueryBuilder('reviews')
            ->withColumns('test_id')
            ->withWhere(...$where);
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, id0 INTEGER, id_2 INTEGER)');
        $this->pdo->exec("INSERT INTO test VALUES (1, 'one', 10, 100), (2, 'two', 20, 200), (3, 'three', 30, 300), (4, 'four', 40, 400)");
        $this->pdo->exec('CREATE TABLE reviews (id INTEGER PRIMARY KEY, test_id INTEGER, grade INTEGER)');
        $this->pdo->exec('INSERT INTO reviews VALUES (10, 1, 5), (11, 2, 3), (12, 3, 5)');

        $this->repository = new Repository(
            new SqliteManager($this->pdo, new Container()),
            EntitySubqueryFixture::class,
            new EntityMetadataRegistry()
        );
    }

    /**
     * @param Where[] $where
     * @param int[]   $expected
     */
    #[DataProvider('conditionsProvider')]
    public function testAllByBindsEveryValue(array $where, array $expected): void
    {
        // No condition here sorts the rows, so the database chooses their order.
        self::assertEqualsCanonicalizing(
            $expected,
            array_map(static fn (EntitySubqueryFixture $entity): int|string => $entity->id, $this->repository->allBy(...$where))
        );
    }

    /**
     * @param Where[] $where
     * @param int[]   $expected
     */
    #[DataProvider('conditionsProvider')]
    public function testFindByBindsEveryValue(array $where, array $expected): void
    {
        self::assertContains($this->repository->findBy(...$where)?->id, $expected);
    }

    public function testKeepsTheSubqueryOfTheApplication(): void
    {
        $subquery = self::reviews(new Where(new Value('id', 11)));
        $text     = (string) $subquery;

        $found = $this->repository->allBy(
            new Where(new Value('id', 1), Comparison::GREATER_THAN),
            new AndWhere(new Value('id', $subquery), Comparison::IN)
        );

        self::assertCount(1, $found);
        self::assertSame($text, (string) $subquery);
    }

    public function testUpdateBindsTheValueOfASubquery(): void
    {
        $entity = $this->repository->find(2);

        self::assertNotNull($entity);

        $entity->name = $this->names(3);

        $this->repository->update($entity);

        self::assertSame(['one', 'three', 'three', 'four'], $this->readNames());
    }

    public function testUpdateWritesItsOwnRowWhenASubqueryRendersItsOwnText(): void
    {
        $entity = $this->repository->find(2);

        self::assertNotNull($entity);

        $entity->name = new SqlSelectQueryBuilder('test')
            ->withColumns('name')
            ->withWhere(new Where(new LowerValueFixture('id', 3)));

        $this->repository->update($entity);

        self::assertSame(['one', 'three', 'three', 'four'], $this->readNames());
    }

    public function testUpdateWritesAnEntityWhoseIdChanged(): void
    {
        $entity       = new EntitySubqueryFixture();
        $entity->id   = 2;
        $entity->name = 'changed';

        $this->repository->update($entity);

        self::assertSame(['one', 'changed', 'three', 'four'], $this->readNames());
    }

    public function testUpdateAfterCreateWritesTheNewRow(): void
    {
        $entity       = new EntitySubqueryFixture();
        $entity->id   = 5;
        $entity->name = 'five';

        $this->repository->create($entity);

        $entity->name = 'changed';

        $this->repository->update($entity);

        self::assertSame(['one', 'two', 'three', 'four', 'changed'], $this->readNames());
    }

    public function testCreateBindsTheValueOfASubquery(): void
    {
        $entity       = new EntitySubqueryFixture();
        $entity->id   = 5;
        $entity->name = $this->names(3);

        $this->repository->create($entity);

        self::assertSame(['one', 'two', 'three', 'four', 'three'], $this->readNames());
    }

    public function testForceDeleteRemovesOneRow(): void
    {
        $entity = $this->repository->find(2);

        self::assertNotNull($entity);

        $this->repository->forceDelete($entity);

        self::assertSame(['one', 'three', 'four'], $this->readNames());
    }

    /**
     * Get a query for the name of the row with an id.
     */
    private function names(int $id): SelectQueryBuilderContract
    {
        return new SqlSelectQueryBuilder('test')
            ->withColumns('name')
            ->withWhere(new Where(new Value('id', $id)));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function readNames(): array
    {
        $statement = $this->pdo->query('SELECT name FROM test ORDER BY id');

        self::assertNotFalse($statement);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
}
