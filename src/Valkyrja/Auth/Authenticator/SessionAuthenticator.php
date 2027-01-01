<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Authenticator;

use Override;
use Random\RandomException;
use Valkyrja\Auth\Authenticator\Abstract\Authenticator;
use Valkyrja\Auth\Constant\SessionItemId;
use Valkyrja\Auth\Data\Attempt\Contract\AuthenticationAttemptContract;
use Valkyrja\Auth\Data\AuthenticatedUsers;
use Valkyrja\Auth\Data\AuthOneTimeCodeConfig;
use Valkyrja\Auth\Data\Contract\AuthenticatedUsersContract;
use Valkyrja\Auth\Data\Contract\AuthOneTimeCodeConfigContract;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticatedUsersSessionValueException;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidUnserializedAuthenticatedUsersException;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Session\Manager\PhpSession;
use Valkyrja\Session\Throwable\Exception\SessionIdFailureException;

use function bin2hex;
use function is_string;
use function random_bytes;
use function serialize;
use function unserialize;

/**
 * @template U of UserContract
 *
 * @extends Authenticator<U>
 */
class SessionAuthenticator extends Authenticator
{
    /**
     * @param StoreContract<U>                           $store          The store
     * @param class-string<U>                            $entity         The user entity
     * @param class-string<AuthenticatedUsersContract>[] $allowedClasses The allowed authenticated users classes
     */
    public function __construct(
        protected SessionContract $session,
        StoreContract $store,
        PasswordHasherContract $hasher,
        string $entity,
        AuthenticatedUsersContract|null $authenticatedUsers = null,
        protected string $sessionItemId = SessionItemId::AUTHENTICATED_USERS,
        protected array $allowedClasses = [AuthenticatedUsers::class],
        AuthOneTimeCodeConfigContract $oneTimeCodeConfig = new AuthOneTimeCodeConfig(),
    ) {
        parent::__construct(
            store: $store,
            hasher: $hasher,
            entity: $entity,
            authenticatedUsers: $authenticatedUsers
                ?? $this->getAuthenticatedUsersFromSession(),
            oneTimeCodeConfig: $oneTimeCodeConfig,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setAuthenticatedUsers(AuthenticatedUsersContract $authenticatedUsers): static
    {
        parent::setAuthenticatedUsers($authenticatedUsers);

        $this->setAuthenticatedUsersInSession();

        return $this;
    }

    /**
     * @inheritDoc
     *
     * @throws RandomException
     */
    #[Override]
    public function authenticate(AuthenticationAttemptContract $attempt): UserContract
    {
        $user = parent::authenticate($attempt);

        $this->setGeneratedSessionId();
        $this->setAuthenticatedUsersInSession();

        return $user;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function unauthenticate(int|string $id): static
    {
        parent::unauthenticate($id);

        $this->setAuthenticatedUsersInSession();

        return $this;
    }

    /**
     * Give the session a random id when a user signs in.
     *
     * @throws RandomException
     */
    protected function setGeneratedSessionId(): void
    {
        // The id of any other session can be something else, such as the name of a cookie
        if (! $this->session instanceof PhpSession && ! $this->session instanceof CacheSession) {
            return;
        }

        try {
            $this->session->setId(bin2hex(random_bytes(32)));
        } catch (SessionIdFailureException) {
            // The headers are sent already, and the visitor must be able to sign in without a new id
        }
    }

    /**
     * Set the authenticated users in the session.
     */
    protected function setAuthenticatedUsersInSession(): void
    {
        $this->session->set($this->sessionItemId, serialize($this->authenticatedUsers));
    }

    /**
     * Attempt to get the authenticated users from the session.
     */
    protected function getAuthenticatedUsersFromSession(): AuthenticatedUsersContract
    {
        // If the session does not contain the authenticated users
        if (! $this->session->has($this->sessionItemId)) {
            // Return an empty authenticated users
            return new AuthenticatedUsers();
        }

        /** @var scalar|object|array<array-key, mixed>|resource|null $sessionSerializedUsers */
        $sessionSerializedUsers = $this->session->get($this->sessionItemId);

        // If the session does not contain a valid serialized authenticated users string
        if (! is_string($sessionSerializedUsers)) {
            $this->session->remove($this->sessionItemId);

            throw new AuthInvalidAuthenticatedUsersSessionValueException('Session contains invalid authenticated users');
        }

        /** @var scalar|object|array<array-key, mixed>|resource|null $sessionUsers */
        $sessionUsers = unserialize(
            $sessionSerializedUsers,
            ['allowed_classes' => $this->allowedClasses]
        );

        if (! $sessionUsers instanceof AuthenticatedUsersContract) {
            $this->session->remove($this->sessionItemId);

            throw new AuthInvalidUnserializedAuthenticatedUsersException('Session contains invalid authenticated users');
        }

        return $sessionUsers;
    }
}
