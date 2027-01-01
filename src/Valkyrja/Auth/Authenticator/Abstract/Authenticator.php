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
use Valkyrja\Auth\Authenticator\Contract\AuthenticatorContract;
use Valkyrja\Auth\Data\Attempt\Contract\AuthenticationAttemptContract;
use Valkyrja\Auth\Data\AuthenticatedUsers;
use Valkyrja\Auth\Data\Contract\AuthenticatedUsersContract;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;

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
    /** @var non-empty-string|int|null The id that the current user was read with */
    protected string|int|null $currentId = null;
    /** @var non-empty-string|int|null The id that the impersonated user was read with */
    protected string|int|null $impersonatedId = null;

    /**
     * @param StoreContract<U> $store  The store
     * @param class-string<U>  $entity The user entity
     */
    public function __construct(
        protected StoreContract $store,
        protected PasswordHasherContract $hasher,
        protected string $entity,
        protected AuthenticatedUsersContract $authenticatedUsers = new AuthenticatedUsers(),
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

        // The authenticated users can change apart from this class
        if ($this->currentId !== $id && $this->current?->getIdValue() !== $id) {
            $this->current = null;
        }

        $this->currentId = $id;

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

        // The authenticated users can change apart from this class
        if ($this->impersonatedId !== $id && $this->impersonated?->getIdValue() !== $id) {
            $this->impersonated = null;
        }

        $this->impersonatedId = $id;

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
        $retrieval = $attempt->getRetrieval();

        if (! $this->store->hasRetrievable($retrieval, $this->entity)) {
            throw new AuthInvalidAuthenticationException('User not found');
        }

        $user = $this->store->retrieve($retrieval, $this->entity);

        if (! $this->hasher->confirmPassword($attempt->getPassword(), $user->getPasswordValue())) {
            throw new AuthInvalidAuthenticationException('Incorrect password');
        }

        $this->authenticatedUsers->setCurrent($user->getIdValue());

        $this->current   = $user;
        $this->currentId = $user->getIdValue();

        return $user;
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
}
