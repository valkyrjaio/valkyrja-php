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

use function array_filter;

/**
 * @template U of UserContract
 *
 * @implements StoreContract<U>
 */
class InMemoryStore implements StoreContract
{
    /**
     * InMemoryStore construct.
     *
     * @param U[] $users The users
     */
    public function __construct(
        protected array $users = [],
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasRetrievable(RetrievalContract $retrieval, string $user): bool
    {
        $retrievalFields = $retrieval->getRetrievalFields($user);

        return $this->getUserViaRetrievalFields($retrievalFields) !== null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function retrieve(RetrievalContract $retrieval, string $user): UserContract
    {
        $retrievalFields = $retrieval->getRetrievalFields($user);

        $storedUser = $this->getStoredUser($retrievalFields);

        // A new entity, because a clone reports each value that the store wrote before as a change of its own
        return $storedUser::fromArray($storedUser->asStorableArray());
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function create(UserContract $user): void
    {
        $this->users[] = clone $user;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function update(UserContract $user): void
    {
        $existingUser = $this->getStoredUser([$user::getIdField() => $user->getIdValue()]);

        $existingUser->updateProperties($user->asStorableChangedArray());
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
        $existingUser = $this->getUserViaRetrievalFields([$user::getIdField() => $user->getIdValue(), ...$expected]);

        if ($existingUser === null) {
            return false;
        }

        $existingUser->updateProperties($properties);
        $user->updateProperties($properties);

        return true;
    }

    /**
     * Filter users via retrieval fields.
     *
     * @param array<non-empty-string, int|non-empty-string|bool|null> $retrievalFields
     * @param U                                                       $user
     */
    protected function filterUsers(array $retrievalFields, UserContract $user): bool
    {
        $match = null;

        foreach ($retrievalFields as $field => $retrievalField) {
            /** @var scalar|object|array<array-key, mixed>|resource|null $value */
            $value = $user->__get($field);

            if ($match === null) {
                $match = $value === $retrievalField;
            } else {
                $match = $match && $value === $retrievalField;
            }
        }

        return $match ?? false;
    }

    /**
     * Get the stored user via retrieval fields.
     *
     * @param array<non-empty-string, int|non-empty-string|bool|null> $retrievalFields
     *
     * @return U
     */
    protected function getStoredUser(array $retrievalFields): UserContract
    {
        return $this->getUserViaRetrievalFields($retrievalFields)
            ?? throw new AuthInvalidRetrievableUserException('A user could not be retrieved with the given criteria');
    }

    /**
     * Get user via retrieval fields.
     *
     * @param array<non-empty-string, int|non-empty-string|bool|null> $retrievalFields
     *
     * @return U|null
     */
    protected function getUserViaRetrievalFields(array $retrievalFields): UserContract|null
    {
        $users = $this->users;

        $filteredUsers = array_filter(
            $users,
            /**
             * @param U $user
             *
             * @return bool
             */
            fn (UserContract $user): bool => $this->filterUsers($retrievalFields, $user)
        );

        return $filteredUsers[0] ?? null;
    }
}
