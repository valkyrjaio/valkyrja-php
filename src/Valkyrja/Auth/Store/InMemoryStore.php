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
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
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

        return $this->getUserViaRetrievalFields($retrievalFields)
            ?? throw new AuthInvalidRetrievableUserException('A user could not be retrieved with the given criteria');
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
        $existingUser = $this->retrieve(new RetrievalById($user->getIdValue()), $user::class);

        $existingUser->updateProperties($user->asStorableChangedArray());
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function addCodeAttempt(OneTimeCodeAttemptUserContract $user): bool
    {
        $attempts = $user->getCodeAttemptsValue();

        return $this->updateOneTimeCode(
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
        return $this->updateOneTimeCode(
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
     * @param OneTimeCodeAttemptUserContract    $user       The user
     * @param array<non-empty-string, int>      $expected   The values the store must hold, by field
     * @param array<non-empty-string, int|null> $properties The values to write, by field
     */
    protected function updateOneTimeCode(
        OneTimeCodeAttemptUserContract $user,
        array $expected,
        array $properties
    ): bool {
        $code = $user->getOneTimeCodeValue();

        $existingUser = $this->getUserViaRetrievalFields([$user::getIdField() => $user->getIdValue()]);

        if (
            $code === ''
            || $existingUser === null
            || ! $this->filterUsers([$user::getOneTimeCodeField() => $code, ...$expected], $existingUser)
        ) {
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
