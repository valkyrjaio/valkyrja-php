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
use PDOException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\Data\DatedMetadata;
use Valkyrja\Orm\Data\EntityMetadata;
use Valkyrja\Orm\Data\SoftDeleteMetadata;
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Manager\SqliteManager;
use Valkyrja\Orm\Registry\EntityMetadataRegistry;
use Valkyrja\Orm\Repository\Repository;
use Valkyrja\Tests\Fixtures\Orm\Entity\DatedEntityFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\EntityChangedOverridesFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\EntityContractOnlyFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\EntityStringIdFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\SoftDeleteEntityFixture;
use Valkyrja\Tests\Fixtures\Orm\Entity\SoftDeleteEntityWriteCountFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the rows that a repository stores for a changed entity, against a real database.
 */
final class RepositoryChangesTest extends TestCase
{
    private const string OLD_DATE = '2001-01-01 00:00:00';

    private PDO $pdo;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function testDeleteStoresTheDeletedDateAfterACreate(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)');

        $repository = $this->repository(SoftDeleteEntityFixture::class);

        $entity       = new SoftDeleteEntityFixture();
        $entity->name = 'First';

        $repository->create($entity);

        self::assertNull($this->row()['deleted_at']);

        $repository->delete($entity);

        self::assertNotNull($this->row()['deleted_at']);
    }

    public function testDeleteStoresTheDeletedDateOfAnEntityThatTheRepositoryDidNotCreate(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO test (id, name) VALUES (1, 'First')");

        $entity       = new SoftDeleteEntityFixture();
        $entity->id   = 1;
        $entity->name = 'First';

        $this->repository(SoftDeleteEntityFixture::class)->delete($entity);

        self::assertNotNull($this->row()['deleted_at']);
    }

    public function testAWriteRunsNoMassAssignmentAndNoSetCallable(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, deleted_at TEXT)');

        $repository = $this->repository(SoftDeleteEntityWriteCountFixture::class);

        $entity       = new SoftDeleteEntityWriteCountFixture();
        $entity->id   = 'intro';
        $entity->name = 'First';

        $repository->create($entity);

        $entity->name = 'Second';

        $repository->update($entity);
        $repository->delete($entity);

        $row = $this->row();

        self::assertSame('Second', $row['name']);
        self::assertNotNull($row['deleted_at']);
        self::assertSame(0, $entity->getMassAssignments());
        self::assertSame(0, $entity->getNameWrites());
    }

    public function testUpdateStoresTheFirstRecordedWriteAfterACreate(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT)');

        $repository = $this->repository(EntityStringIdFixture::class);

        $entity       = new EntityStringIdFixture();
        $entity->id   = 'intro';
        $entity->name = 'First';

        $repository->create($entity);

        $entity['name'] = 'Second';

        $repository->update($entity);

        self::assertSame(['id' => 'intro', 'name' => 'Second'], $this->row());
    }

    public function testUpdateStoresTheModifiedDateOfAnEntityThatTheRepositoryDidNotCreate(): void
    {
        $this->createDatedRow();

        $entity       = new DatedEntityFixture();
        $entity->id   = 1;
        $entity->name = 'Second';

        $this->repository(DatedEntityFixture::class)->update($entity);

        $row = $this->row();

        self::assertSame('Second', $row['name']);
        self::assertSame(self::OLD_DATE, $row['created_at']);
        self::assertNotSame(self::OLD_DATE, $row['updated_at']);
    }

    public function testUpdateDoesNotStoreTheModifiedDateAloneWhenTheEntityHasNoChange(): void
    {
        $this->createDatedRow();

        // Each value is recorded as an original value, so the entity has no change.
        $entity         = new DatedEntityFixture();
        $entity['id']   = 1;
        $entity['name'] = 'Second';

        $this->expectException(PDOException::class);

        $this->repository(DatedEntityFixture::class)->update($entity);
    }

    public function testUpdateStoresAValueThatReturnsToTheValueBeforeTheLastUpdate(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT)');
        $this->pdo->exec("INSERT INTO test VALUES ('intro', 'First')");

        $repository = $this->repository(EntityStringIdFixture::class);

        $entity = $repository->find('intro');

        self::assertNotNull($entity);

        $entity->name = 'Second';
        $repository->update($entity);

        self::assertSame('Second', $this->row()['name']);

        $entity->name = 'First';
        $repository->update($entity);

        self::assertSame('First', $this->row()['name']);
    }

    public function testUpdateStoresAValueOfADatedEntityThatReturnsToTheValueBeforeTheLastUpdate(): void
    {
        $this->createDatedRow();

        $repository = $this->repository(DatedEntityFixture::class);

        $entity = $repository->find(1);

        self::assertNotNull($entity);

        $entity->name = 'Second';
        $repository->update($entity);

        self::assertSame('Second', $this->row()['name']);

        $entity->name = 'First';
        $repository->update($entity);

        self::assertSame('First', $this->row()['name']);
    }

    public function testUpdateRestoresADeletedEntity(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO test (id, name) VALUES (1, 'First')");

        $repository = $this->repository(SoftDeleteEntityFixture::class);

        $entity = $repository->find(1);

        self::assertNotNull($entity);

        $repository->delete($entity);

        self::assertNotNull($this->row()['deleted_at']);

        $entity->deleted_at = null;
        $repository->update($entity);

        self::assertNull($this->row()['deleted_at']);
    }

    public function testUpdateStoresANullAfterACreate(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)');

        $repository = $this->repository(SoftDeleteEntityFixture::class);

        $entity             = new SoftDeleteEntityFixture();
        $entity->name       = 'First';
        $entity->deleted_at = self::OLD_DATE;

        $repository->create($entity);

        self::assertSame(self::OLD_DATE, $this->row()['deleted_at']);

        $entity->deleted_at = null;
        $repository->update($entity);

        self::assertNull($this->row()['deleted_at']);
    }

    public function testCreateDoesNotReadTheChangedPropertiesOfTheEntity(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, note TEXT)');

        // The entity throws when it has no change, and each value here is an original value.
        $entity = EntityChangedOverridesFixture::fromArray(['id' => 'intro', 'name' => 'First']);

        $this->repository(EntityChangedOverridesFixture::class)->create($entity);

        self::assertSame(['id' => 'intro', 'name' => 'First', 'note' => null], $this->row());
    }

    public function testUpdateStoresAValueThatTheEntityAddsToItsChanges(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, note TEXT)');
        $this->pdo->exec("INSERT INTO test VALUES ('intro', 'First', NULL)");

        $repository = $this->repository(EntityChangedOverridesFixture::class);

        $entity = $repository->find('intro');

        self::assertNotNull($entity);

        $entity->name = 'Second';
        $repository->update($entity);

        self::assertSame(['id' => 'intro', 'name' => 'Second', 'note' => 'Changed'], $this->row());
    }

    public function testDeleteAfterACreateStoresTheDateOfAnEntityThatDoesNotExtendTheAbstractEntity(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, deleted_at TEXT)');

        $repository = $this->repository(EntityContractOnlyFixture::class);

        $entity       = new EntityContractOnlyFixture();
        $entity->id   = 'intro';
        $entity->name = 'First';

        $repository->create($entity);

        self::assertSame(['id' => 'intro', 'name' => 'First', 'deleted_at' => null], $this->row());

        $repository->delete($entity);

        self::assertNotNull($this->row()['deleted_at']);
    }

    public function testUpdateStoresTheReturnedValuesOfAnEntityThatDoesNotExtendTheAbstractEntity(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO test (id, name) VALUES ('intro', 'First')");

        $repository = $this->repository(EntityContractOnlyFixture::class);

        $entity = $repository->find('intro');

        self::assertNotNull($entity);

        $entity->name = 'Second';

        self::assertSame(['name' => 'Second'], $entity->asStorableChangedArray());

        $repository->update($entity);

        self::assertSame('Second', $this->row()['name']);

        $repository->delete($entity);

        self::assertNotNull($this->row()['deleted_at']);

        $entity->name       = 'First';
        $entity->deleted_at = null;
        $repository->update($entity);

        self::assertSame(['id' => 'intro', 'name' => 'First', 'deleted_at' => null], $this->row());
    }

    public function testUpdateAfterACreateStoresAMassAssignmentOfAnEntityThatDoesNotExtendTheAbstractEntity(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT, deleted_at TEXT)');

        $repository = $this->repository(EntityContractOnlyFixture::class);

        $entity       = new EntityContractOnlyFixture();
        $entity->id   = 'intro';
        $entity->name = 'First';

        $repository->create($entity);

        $entity->updateProperties(['name' => 'Second']);
        $repository->update($entity);

        self::assertSame('Second', $this->row()['name']);
    }

    public function testAFailedUpdateKeepsTheChange(): void
    {
        $this->pdo->exec("CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT CHECK (name <> 'Refused'))");
        $this->pdo->exec("INSERT INTO test VALUES ('intro', 'First')");

        $repository = $this->repository(EntityStringIdFixture::class);

        $entity = $repository->find('intro');

        self::assertNotNull($entity);

        $entity->name = 'Refused';

        try {
            $repository->update($entity);

            self::fail('The database accepted a refused name');
        } catch (PDOException) {
        }

        self::assertSame('First', $entity->getOriginalPropertyValue('name'));
        self::assertSame(['name' => 'Refused'], $entity->asStorableChangedArray());
    }

    public function testUpdateStoresTheChangeAgainAfterARollback(): void
    {
        $this->createDatedRow();

        $repository = $this->repository(DatedEntityFixture::class);

        $entity = $repository->find(1);

        self::assertNotNull($entity);

        $entity->name = 'Second';

        $this->pdo->beginTransaction();
        $repository->update($entity);
        $this->pdo->rollBack();

        self::assertSame('First', $this->row()['name']);

        $repository->update($entity);

        self::assertSame('Second', $this->row()['name']);
    }

    public function testASecondWriteWithNoNewChangeSucceeds(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO test (id, name) VALUES (1, 'First')");

        $repository = $this->repository(SoftDeleteEntityFixture::class);

        $entity = $repository->find(1);

        self::assertNotNull($entity);

        $entity->name = 'Second';

        $repository->update($entity);
        $repository->update($entity);
        $repository->delete($entity);
        $repository->delete($entity);

        $row = $this->row();

        self::assertSame('Second', $row['name']);
        self::assertNotNull($row['deleted_at']);
    }

    public function testUpdateOfAnEntityWithNoChangeFails(): void
    {
        $this->pdo->exec('CREATE TABLE test (id TEXT PRIMARY KEY, name TEXT)');
        $this->pdo->exec("INSERT INTO test VALUES ('intro', 'First')");

        $repository = $this->repository(EntityStringIdFixture::class);

        $entity = $repository->find('intro');

        self::assertNotNull($entity);

        $this->expectException(PDOException::class);

        $repository->update($entity);
    }

    /**
     * Create the table of a dated entity with one row.
     */
    private function createDatedRow(): void
    {
        $this->pdo->exec('CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT, created_at TEXT, updated_at TEXT)');
        $this->pdo->exec("INSERT INTO test VALUES (1, 'First', '" . self::OLD_DATE . "', '" . self::OLD_DATE . "')");
    }

    /**
     * Get the repository of an entity.
     *
     * @template T of EntityContract
     *
     * @param class-string<T> $entity The entity
     *
     * @return Repository<T>
     */
    private function repository(string $entity): Repository
    {
        $registry = new EntityMetadataRegistry()
            ->withEntity(DatedEntityFixture::class, new EntityMetadata(dated: new DatedMetadata()))
            ->withEntity(EntityContractOnlyFixture::class, new EntityMetadata(softDelete: new SoftDeleteMetadata()))
            ->withEntity(SoftDeleteEntityFixture::class, new EntityMetadata(softDelete: new SoftDeleteMetadata()))
            ->withEntity(SoftDeleteEntityWriteCountFixture::class, new EntityMetadata(softDelete: new SoftDeleteMetadata()));

        return new Repository(new SqliteManager($this->pdo, new Container()), $entity, $registry);
    }

    /**
     * Get the one row of the table.
     *
     * @return array<string, scalar|null>
     */
    private function row(): array
    {
        $statement = $this->pdo->query('SELECT * FROM test');

        self::assertNotFalse($statement);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        self::assertIsArray($row);

        /** @var array<string, scalar|null> $row */
        return $row;
    }
}
