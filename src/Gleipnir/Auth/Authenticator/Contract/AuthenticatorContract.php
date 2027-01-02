<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Authenticator\Contract;

use Valkyrja\Auth\Data\Attempt\Contract\AuthenticationAttemptContract;
use Valkyrja\Auth\Data\Attempt\Contract\GenerateOneTimeCodeAttemptContract;
use Valkyrja\Auth\Data\Contract\AuthenticatedUsersContract;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Auth\Throwable\Exception\AuthMissingPasswordOrCodeException;
use Valkyrja\Auth\Throwable\Exception\AuthUnsupportedOneTimeCodeUserException;

/**
 * @template U of UserContract
 */
interface AuthenticatorContract
{
    /**
     * Determine if a user is authenticated.
     */
    public function isAuthenticated(): bool;

    /**
     * Get the current authenticated user.
     */
    public function getAuthenticated(): UserContract;

    /**
     * Get the current impersonated user.
     */
    public function getImpersonated(): UserContract;

    /**
     * Get the authenticated users.
     */
    public function getAuthenticatedUsers(): AuthenticatedUsersContract;

    /**
     * Set the authenticated users.
     *
     * @param AuthenticatedUsersContract $authenticatedUsers The authenticated users
     */
    public function setAuthenticatedUsers(AuthenticatedUsersContract $authenticatedUsers): static;

    /**
     * Process an authentication attempt.
     *
     * Every secret that the attempt has must match. A one-time code that authenticates a user is consumed.
     *
     * @param AuthenticationAttemptContract $attempt The authentication attempt
     *
     * @throws AuthMissingPasswordOrCodeException When the attempt has no password and no one-time code
     * @throws AuthInvalidAuthenticationException When the attempt does not authenticate a user
     */
    public function authenticate(AuthenticationAttemptContract $attempt): UserContract;

    /**
     * Generate a one-time code for a user, and replace the user's previous one-time code.
     *
     * @param GenerateOneTimeCodeAttemptContract $attempt The generate one-time code attempt
     *
     * @throws AuthUnsupportedOneTimeCodeUserException When the user does not support one-time codes
     *
     * @return non-empty-string The raw one-time code, which cannot be read again
     */
    public function generateOneTimeCode(GenerateOneTimeCodeAttemptContract $attempt): string;

    /**
     * Unauthenticate a user by their id.
     *
     * @param non-empty-string|int $id The user's id
     */
    public function unauthenticate(string|int $id): static;
}
