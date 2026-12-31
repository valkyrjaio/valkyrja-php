<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Store\Abstract;

use Override;
use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;

/**
 * @template U of UserContract
 *
 * @implements StoreContract<U>
 */
abstract class Store implements StoreContract
{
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
     * The comparison and the write are one atomic step, and every value is written.
     * The user object does not change.
     *
     * @param OneTimeCodeAttemptUserContract                $user       The user
     * @param array<non-empty-string, int|non-empty-string> $expected   The values the store must hold, by field
     * @param array<non-empty-string, string|int|null>      $properties The values to write, by field
     *
     * @return bool True only when this call wrote the values
     */
    abstract protected function updateOneTimeCode(
        OneTimeCodeAttemptUserContract $user,
        array $expected,
        array $properties
    ): bool;
}
