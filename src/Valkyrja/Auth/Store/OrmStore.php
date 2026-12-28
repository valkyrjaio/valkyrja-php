<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Store;

use Override;
use Valkyrja\Auth\Data\Retrieval\Contract\RetrievalContract;
use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Orm\Data\Where\AndWhere;
use Valkyrja\Orm\Enum\Comparison;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\Orm\Repository\Contract\RepositoryContract;
use Valkyrja\Orm\Throwable\Exception\OrmExecuteException;

use function array_map;

/**
 * @template U of UserContract
 *
 * @implements StoreContract<U>
 */
class OrmStore implements StoreContract
{
    public function __construct(
        protected ManagerContract $orm,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasRetrievable(RetrievalContract $retrieval, string $user): bool
    {
        return $this->internalRetrieval($retrieval, $user) !== null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function retrieve(RetrievalContract $retrieval, string $user): UserContract
    {
        return $this->internalRetrieval($retrieval, $user)
            ?? throw new AuthInvalidRetrievableUserException('A user could not be retrieved with the given criteria');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function create(UserContract $user): void
    {
        $repository = $this->orm->createRepository($user::class);

        $repository->create($user);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function update(UserContract $user): void
    {
        $repository = $this->orm->createRepository($user::class);

        $repository->update($user);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function storeOneTimeCode(OneTimeCodeAttemptUserContract $user, string $hashedCode, int $expiration): void
    {
        $isStored = $this->updateOneTimeCode(
            $user,
            [],
            [
                $user::getOneTimeCodeField()           => $hashedCode,
                $user::getOneTimeCodeExpirationField() => $expiration,
                $user::getCodeAttemptsField()          => 0,
            ]
        );

        if (! $isStored) {
            throw new AuthInvalidRetrievableUserException('A user could not be retrieved with the given criteria');
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function addCodeAttempt(OneTimeCodeAttemptUserContract $user): bool
    {
        $attempts = $user->getCodeAttemptsValue();

        return $this->updateCurrentOneTimeCode(
            $user,
            [$user::getCodeAttemptsField() => $attempts],
            [$user::getCodeAttemptsField() => $attempts + 1]
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function consumeOneTimeCode(OneTimeCodeAttemptUserContract $user): bool
    {
        return $this->updateCurrentOneTimeCode(
            $user,
            [],
            [
                $user::getOneTimeCodeField()           => null,
                $user::getOneTimeCodeExpirationField() => null,
                $user::getCodeAttemptsField()          => 0,
            ]
        );
    }

    /**
     * Update the one-time code fields if the store still holds the user's one-time code and the expected values.
     *
     * @param OneTimeCodeAttemptUserContract           $user       The user
     * @param array<non-empty-string, int>             $expected   The values the store must hold, by field
     * @param array<non-empty-string, string|int|null> $properties The values to write, by field
     */
    protected function updateCurrentOneTimeCode(
        OneTimeCodeAttemptUserContract $user,
        array $expected,
        array $properties
    ): bool {
        $code = $user->getOneTimeCodeValue();

        return $code !== ''
            && $this->updateOneTimeCode($user, [$user::getOneTimeCodeField() => $code, ...$expected], $properties);
    }

    /**
     * Update the one-time code fields if the store holds the user and the expected values.
     *
     * @param OneTimeCodeAttemptUserContract                $user       The user
     * @param array<non-empty-string, int|non-empty-string> $expected   The values the store must hold, by field
     * @param array<non-empty-string, string|int|null>      $properties The values to write, by field
     */
    protected function updateOneTimeCode(
        OneTimeCodeAttemptUserContract $user,
        array $expected,
        array $properties
    ): bool {
        $id    = new Value(name: $user::getIdField(), value: $user->getIdValue());
        $where = [];
        $set   = [];

        // A list value binds as `:field0`, so it does not collide with the `:field` of the SET clause.
        foreach ($expected as $field => $value) {
            $where[] = new Value(name: $field, value: [$value]);
        }

        foreach ($properties as $field => $value) {
            $set[] = new Value(name: $field, value: $value);
        }

        $update = $this->orm
            ->createQueryBuilder()
            ->update($user::getTableName())
            ->withWhere(
                new Where(value: $id),
                ...array_map(
                    static fn (Value $value): AndWhere => new AndWhere(value: $value, comparison: Comparison::IN),
                    $where
                ),
            )
            ->withSet(...$set);

        $statement = $this->orm->prepare((string) $update);

        foreach ([$id, ...$where, ...$set] as $value) {
            $statement->bindValue($value);
        }

        if (! $statement->execute()) {
            throw new OrmExecuteException(
                $statement->hasError()
                    ? $statement->getErrorMessage()
                    : 'Statement execution has failed'
            );
        }

        if ($statement->getRowCount() !== 1) {
            return false;
        }

        $user->updateProperties($properties);

        return true;
    }

    /**
     * Retrieve a user with given criteria.
     *
     * @param RetrievalContract $retrieval The retrieval criteria
     * @param class-string<U>   $user      The user class
     *
     * @return U|null
     */
    protected function internalRetrieval(RetrievalContract $retrieval, string $user): UserContract|null
    {
        /** @var RepositoryContract<U> $repository */
        $repository = $this->orm->createRepository($user);

        $where = [];

        foreach ($retrieval->getRetrievalFields($user) as $field => $value) {
            $where[] = new Where(
                value: new Value(
                    name: $field,
                    value: $value
                )
            );
        }

        return $repository->findBy(...$where);
    }
}
