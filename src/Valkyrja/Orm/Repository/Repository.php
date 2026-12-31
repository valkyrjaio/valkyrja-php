<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Repository;

use Override;
use Valkyrja\Orm\Data\DatedMetadata;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Entity\Abstract\Entity;
use Valkyrja\Orm\Entity\Contract\DatedEntityContract;
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Entity\Contract\SoftDeleteEntityContract;
use Valkyrja\Orm\Factory\DateFactory;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\Orm\Registry\Contract\EntityMetadataRegistryContract;
use Valkyrja\Orm\Repository\Contract\RepositoryContract;
use Valkyrja\Orm\Repository\Support\QueryParameters;
use Valkyrja\Orm\Statement\Contract\StatementContract;
use Valkyrja\Orm\Throwable\Exception\OrmExecuteException;
use Valkyrja\Orm\Throwable\Exception\OrmUnregisteredEntityException;

use function array_filter;
use function array_keys;
use function array_map;
use function array_slice;
use function in_array;

use const ARRAY_FILTER_USE_BOTH;

/**
 * @template T of EntityContract
 *
 * @implements RepositoryContract<T>
 */
class Repository implements RepositoryContract
{
    /**
     * @param class-string<T> $entity
     */
    public function __construct(
        protected ManagerContract $manager,
        protected string $entity,
        protected EntityMetadataRegistryContract $registry,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return T|null
     */
    #[Override]
    public function find(int|string $id): EntityContract|null
    {
        /** @var class-string<T> $entity */
        $entity = $this->entity;
        $where  = new Where(
            value: new Value(
                name: $entity::getIdField(),
                value: $id
            ),
        );

        return $this->findBy($where);
    }

    /**
     * @inheritDoc
     *
     * @return T|null
     */
    #[Override]
    public function findBy(Where ...$where): EntityContract|null
    {
        $parameters = new QueryParameters();
        $where      = $parameters->getNamedWhere(...$where);

        $table  = $this->entity::getTableName();
        $select = $this->manager
            ->createQueryBuilder()
            ->select($table)
            ->withWhere(...$where);

        $query     = (string) $select;
        $statement = $this->manager->prepare($query);

        $this->executeStatement($statement, ...$parameters->getBindValues($query, ...$this->getWhereValues(...$where)));

        $fetch = $statement->fetchAllEntities($this->entity);

        return $fetch[0] ?? null;
    }

    /**
     * @inheritDoc
     *
     * @return T[]
     */
    #[Override]
    public function all(): array
    {
        return $this->allBy();
    }

    /**
     * @inheritDoc
     *
     * @return T[]
     */
    #[Override]
    public function allBy(Where ...$where): array
    {
        $parameters = new QueryParameters();
        $where      = $parameters->getNamedWhere(...$where);

        $table  = $this->entity::getTableName();
        $select = $this->manager
            ->createQueryBuilder()
            ->select($table)
            ->withWhere(...$where);

        $query     = (string) $select;
        $statement = $this->manager->prepare($query);

        $this->executeStatement($statement, ...$parameters->getBindValues($query, ...$this->getWhereValues(...$where)));

        return $statement->fetchAllEntities($this->entity);
    }

    /**
     * @inheritDoc
     *
     * @param T $entity The entity
     */
    #[Override]
    public function create(EntityContract $entity): void
    {
        $table = $entity::getTableName();

        $this->stampDatesBeforeCreate($entity);

        $storable = $entity->asStorableArray();
        $set      = [];

        foreach ($storable as $key => $value) {
            $set[] = new Value(
                name: $key,
                value: $value
            );
        }

        $parameters = new QueryParameters();
        $set        = $parameters->getNamedValues(...$set);

        $create = $this->manager
            ->createQueryBuilder()
            ->insert($table)
            ->withSet(...$set);

        $query     = (string) $create;
        $statement = $this->manager->prepare($query);

        $this->executeStatement($statement, ...$parameters->getBindValues($query, ...$set));

        // Not asStorableChangedArray(): an entity can override it to throw, and the row is stored already.
        $original = $entity->asOriginalArray();
        $changed  = array_filter(
            $storable,
            static fn (mixed $value, string $name): bool => ($original[$name] ?? null) !== $value,
            ARRAY_FILTER_USE_BOTH
        );

        $idField = $entity::getIdField();

        if (! $this->isStoredId($storable[$idField] ?? null)) {
            $entity->__set($idField, $this->manager->lastInsertId($table, $idField));
        }

        $this->markStored($entity, ...array_keys($changed));
    }

    /**
     * @inheritDoc
     *
     * @param T $entity The entity
     */
    #[Override]
    public function update(EntityContract $entity): void
    {
        $this->stampDateModified($entity);

        $this->updateChangedProperties($entity);
    }

    /**
     * @inheritDoc
     *
     * @param T $entity The entity
     */
    #[Override]
    public function delete(EntityContract $entity): void
    {
        if ($entity instanceof SoftDeleteEntityContract) {
            $this->stampDateDeleted($entity);

            $this->updateChangedProperties($entity);

            return;
        }

        $this->forceDelete($entity);
    }

    /**
     * @inheritDoc
     *
     * @param T $entity The entity
     */
    #[Override]
    public function forceDelete(EntityContract $entity): void
    {
        $table = $entity::getTableName();

        $where = new Where(
            value: new Value(
                name: $entity::getIdField(),
                value: $entity->getIdValue()
            ),
        );

        $delete = $this->manager
            ->createQueryBuilder()
            ->delete($table)
            ->withWhere($where);

        $statement = $this->manager->prepare((string) $delete);

        $this->executeStatement($statement, $where->value);
    }

    /**
     * Determine whether a stored id value identifies the row, so the store generated no id.
     *
     * @param mixed $id The stored id value
     */
    protected function isStoredId(mixed $id): bool
    {
        // MySQL generates an id for a zero in an AUTO_INCREMENT column.
        return ! in_array($id, [null, '', 0, '0'], true);
    }

    /**
     * Stamp the created date and the modified date on a dated entity.
     *
     * @param T $entity The entity
     *
     * @throws OrmUnregisteredEntityException When the registry holds no dated metadata for the entity
     */
    protected function stampDatesBeforeCreate(EntityContract $entity): void
    {
        if (! $entity instanceof DatedEntityContract) {
            return;
        }

        $dated = $this->getDatedMetadata($entity);
        $date  = DateFactory::getFormattedDate($dated->format);

        $entity->__set($dated->dateCreatedField, $date);
        $entity->__set($dated->dateModifiedField, $date);
    }

    /**
     * Stamp the modified date on a dated entity.
     *
     * @param T $entity The entity
     *
     * @throws OrmUnregisteredEntityException When the registry holds no dated metadata for the entity
     */
    protected function stampDateModified(EntityContract $entity): void
    {
        if (! $entity instanceof DatedEntityContract) {
            return;
        }

        $dated = $this->getDatedMetadata($entity);

        // An entity with no change keeps recording, so the stamp does not turn its failing update into a success.
        if ($entity->asStorableChangedArray() !== []) {
            $this->markStored($entity);
        }

        $entity->__set($dated->dateModifiedField, DateFactory::getFormattedDate($dated->format));
    }

    /**
     * Stamp the deleted date on a soft delete entity.
     *
     * @param SoftDeleteEntityContract $entity The entity
     *
     * @throws OrmUnregisteredEntityException When the registry holds no soft delete metadata for the entity
     */
    protected function stampDateDeleted(SoftDeleteEntityContract $entity): void
    {
        $softDelete = $this->registry->get($entity::class)->softDelete
            ?? throw new OrmUnregisteredEntityException(
                'Entity ' . $entity::class . ' implements SoftDeleteEntityContract,'
                . ' and the registered metadata holds no soft delete metadata.'
            );

        // The stamp must count as a change, also on an entity that still records original values.
        $this->markStored($entity);

        $entity->__set($softDelete->dateDeletedField, DateFactory::getFormattedDate($softDelete->format));
    }

    /**
     * Mark properties of an entity as stored, so a later write to the entity counts as a change.
     *
     * @param EntityContract $entity        The entity
     * @param string         ...$properties [optional] The properties that the store wrote
     */
    protected function markStored(EntityContract $entity, string ...$properties): void
    {
        if ($entity instanceof Entity) {
            $entity->internalMarkStored(...$properties);
        }
    }

    /**
     * Get the dated metadata for a dated entity.
     *
     * @param DatedEntityContract $entity The entity
     *
     * @throws OrmUnregisteredEntityException When the registry holds no dated metadata for the entity
     */
    protected function getDatedMetadata(DatedEntityContract $entity): DatedMetadata
    {
        return $this->registry->get($entity::class)->dated
            ?? throw new OrmUnregisteredEntityException(
                'Entity ' . $entity::class . ' implements DatedEntityContract,'
                . ' and the registered metadata holds no dated metadata.'
            );
    }

    /**
     * Update the changed properties of an entity.
     *
     * @param T $entity The entity
     */
    protected function updateChangedProperties(EntityContract $entity): void
    {
        $table = $entity::getTableName();

        // The id is first, so a changed id in the set takes another name.
        $values = [
            new Value(
                name: $entity::getIdField(),
                value: $entity->getIdValue()
            ),
        ];

        $changed = $entity->asStorableChangedArray();

        foreach ($changed as $key => $value) {
            $values[] = new Value(
                name: $key,
                value: $value
            );
        }

        $parameters = new QueryParameters();
        $values     = $parameters->getNamedValues(...$values);
        [$id]       = $values;

        $update = $this->manager
            ->createQueryBuilder()
            ->update($table)
            ->withWhere(new Where($id))
            ->withSet(...array_slice($values, 1));

        $query     = (string) $update;
        $statement = $this->manager->prepare($query);

        $this->executeStatement($statement, ...$parameters->getBindValues($query, ...$values));

        $this->markStored($entity, ...array_keys($changed));
    }

    /**
     * Get the values of a set of where clauses.
     *
     * @param Where ...$where The where clauses
     *
     * @return Value[]
     */
    protected function getWhereValues(Where ...$where): array
    {
        return array_map(
            static fn (Where $whereClause): Value => $whereClause->value,
            $where
        );
    }

    /**
     * Bind each value to a prepared statement, then execute the statement.
     *
     * @param StatementContract $statement The prepared statement
     * @param Value             ...$values The values to bind
     *
     * @throws OrmExecuteException When the execution fails
     */
    protected function executeStatement(StatementContract $statement, Value ...$values): void
    {
        foreach ($values as $value) {
            $statement->bindValue($value);
        }

        if (! $statement->execute()) {
            throw new OrmExecuteException(
                $statement->hasError()
                    ? $statement->getErrorMessage()
                    : 'Statement execution has failed'
            );
        }
    }
}
