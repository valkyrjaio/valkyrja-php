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
use Valkyrja\Auth\Store\Abstract\Store;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;

use function array_filter;

/**
 * @template U of UserContract
 *
 * @extends Store<U>
 */
class InMemoryStore extends Store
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
