<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Authenticator\Abstract;

use Override;
use SensitiveParameter;
use Valkyrja\Auth\Authenticator\Contract\AuthenticatorContract;
use Valkyrja\Auth\Data\Attempt\Contract\AuthenticationAttemptContract;
use Valkyrja\Auth\Data\Attempt\Contract\GenerateOneTimeCodeAttemptContract;
use Valkyrja\Auth\Data\AuthenticatedUsers;
use Valkyrja\Auth\Data\AuthOneTimeCodeConfig;
use Valkyrja\Auth\Data\Contract\AuthenticatedUsersContract;
use Valkyrja\Auth\Data\Contract\AuthOneTimeCodeConfigContract;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Factory\OneTimeCodeFactory;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Auth\Throwable\Exception\AuthMissingPasswordOrCodeException;
use Valkyrja\Auth\Throwable\Exception\AuthUnsupportedOneTimeCodeUserException;
use Valkyrja\Support\Time\Time;

/**
 * @template U of UserContract
 *
 * @implements AuthenticatorContract<U>
 */
abstract class Authenticator implements AuthenticatorContract
{
    /** @var UserContract|null */
    protected UserContract|null $current = null;
    /** @var UserContract|null */
    protected UserContract|null $impersonated = null;

    /**
     * @param StoreContract<U> $store  The store
     * @param class-string<U>  $entity The user entity
     */
    public function __construct(
        protected StoreContract $store,
        protected PasswordHasherContract $hasher,
        protected string $entity,
        protected AuthenticatedUsersContract $authenticatedUsers = new AuthenticatedUsers(),
        protected AuthOneTimeCodeConfigContract $oneTimeCodeConfig = new AuthOneTimeCodeConfig(),
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isAuthenticated(): bool
    {
        return $this->authenticatedUsers->hasCurrent()
            || $this->authenticatedUsers->isImpersonating();
    }

    /**
     * Get the current authenticated user if one exists.
     */
    #[Override]
    public function getAuthenticated(): UserContract
    {
        $id = $this->authenticatedUsers->getCurrent();

        return $this->current ??= $this->store->retrieve(
            retrieval: new RetrievalById($id),
            user: $this->entity
        );
    }

    /**
     * Get the current impersonated user if one exists.
     */
    #[Override]
    public function getImpersonated(): UserContract
    {
        $id = $this->authenticatedUsers->getImpersonated();

        return $this->impersonated ??= $this->store->retrieve(
            retrieval: new RetrievalById($id),
            user: $this->entity
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAuthenticatedUsers(): AuthenticatedUsersContract
    {
        return $this->authenticatedUsers;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setAuthenticatedUsers(AuthenticatedUsersContract $authenticatedUsers): static
    {
        $this->authenticatedUsers = $authenticatedUsers;

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function authenticate(AuthenticationAttemptContract $attempt): UserContract
    {
        $password = $attempt->getPassword();
        $code     = $attempt->getCode();

        if ($password === '' && $code === '') {
            throw new AuthMissingPasswordOrCodeException('A password or a one-time code is required');
        }

        $retrieval = $attempt->getRetrieval();

        if (! $this->store->hasRetrievable($retrieval, $this->entity)) {
            throw new AuthInvalidAuthenticationException('User not found');
        }

        $user = $this->store->retrieve($retrieval, $this->entity);

        if ($password !== '' && ! $this->hasher->confirmPassword($password, $user->getPasswordValue())) {
            throw new AuthInvalidAuthenticationException('Incorrect password');
        }

        // The code is checked last, so a wrong password does not use an attempt or consume it
        if ($code !== '') {
            $this->useOneTimeCode($user, $code);
        }

        $this->authenticatedUsers->setCurrent($user->getIdValue());

        $this->current = $user;

        return $user;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function generateOneTimeCode(GenerateOneTimeCodeAttemptContract $attempt): string
    {
        $user = $this->store->retrieve($attempt->getRetrieval(), $this->entity);

        if (! $user instanceof OneTimeCodeAttemptUserContract) {
            throw new AuthUnsupportedOneTimeCodeUserException('The user does not support a one-time code');
        }

        $code = OneTimeCodeFactory::generate($this->oneTimeCodeConfig->oneTimeCodeLength);

        $this->setOneTimeCode($user, $code);
        $this->store->update($user);

        return $code;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function unauthenticate(int|string $id): static
    {
        $this->authenticatedUsers->remove($id);

        if ($this->current?->getIdValue() === $id) {
            $this->current = null;
        }

        if ($this->impersonated?->getIdValue() === $id) {
            $this->impersonated = null;
        }

        return $this;
    }

    /**
     * Set the hash of a new one-time code, its expiration, and no attempts on a user.
     *
     * @param OneTimeCodeAttemptUserContract $user The user
     * @param non-empty-string               $code The raw one-time code
     */
    protected function setOneTimeCode(OneTimeCodeAttemptUserContract $user, #[SensitiveParameter] string $code): void
    {
        $user->updateProperties([
            $user::getOneTimeCodeField()           => $this->hasher->hashPassword($code),
            $user::getOneTimeCodeExpirationField() => Time::get() + $this->oneTimeCodeConfig->oneTimeCodeSecondsToLive,
            $user::getCodeAttemptsField()          => 0,
        ]);
    }

    /**
     * Confirm a one-time code for a user, and consume it.
     *
     * @param UserContract     $user The user
     * @param non-empty-string $code The raw one-time code
     *
     * @throws AuthInvalidAuthenticationException When the one-time code does not authenticate the user
     */
    protected function useOneTimeCode(UserContract $user, #[SensitiveParameter] string $code): void
    {
        if (! $user instanceof OneTimeCodeAttemptUserContract) {
            throw new AuthInvalidAuthenticationException('The user does not support a one-time code');
        }

        if (! $this->isValidOneTimeCode($user, $code) || ! $this->store->consumeOneTimeCode($user)) {
            throw new AuthInvalidAuthenticationException('Incorrect one-time code');
        }
    }

    /**
     * Determine if a one-time code is the current one-time code of a user.
     *
     * @param OneTimeCodeAttemptUserContract $user The user
     * @param non-empty-string               $code The raw one-time code
     */
    protected function isValidOneTimeCode(OneTimeCodeAttemptUserContract $user, #[SensitiveParameter] string $code): bool
    {
        $storedCode = $user->getOneTimeCodeValue();

        return $storedCode !== ''
            && Time::get() < $user->getOneTimeCodeExpirationValue()
            && $this->addCodeAttempt($user)
            && $this->hasher->confirmPassword($code, $storedCode);
    }

    /**
     * Add an attempt on the one-time code of a user, if the limit allows one more.
     *
     * The attempt is stored before the code is compared, so parallel attempts cannot pass the limit.
     *
     * @param OneTimeCodeAttemptUserContract $user The user
     */
    protected function addCodeAttempt(OneTimeCodeAttemptUserContract $user): bool
    {
        $limit = $user::getCodeAttemptsLimit();

        return $limit === 0
            || ($user->getCodeAttemptsValue() < $limit && $this->store->addCodeAttempt($user));
    }
}
