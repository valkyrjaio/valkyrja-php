<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Session\Manager;

use Override;
use Random\RandomException;
use ReflectionReference;
use Valkyrja\Session\Data\Contract\SessionPhpConfigContract;
use Valkyrja\Session\Manager\Abstract\Session;
use Valkyrja\Session\Throwable\Exception\SessionDestroyFailureException;
use Valkyrja\Session\Throwable\Exception\SessionIdFailureException;
use Valkyrja\Session\Throwable\Exception\SessionInvalidSessionIdException;
use Valkyrja\Session\Throwable\Exception\SessionNameFailureException;
use Valkyrja\Session\Throwable\Exception\SessionStartFailureException;

use function headers_sent;
use function ini_get;
use function ini_set;
use function preg_match;
use function session_destroy;
use function session_id;
use function session_name;
use function session_set_cookie_params;
use function session_start;
use function session_status;
use function session_unset;
use function session_write_close;

use const PHP_SESSION_ACTIVE;

class PhpSession extends Session
{
    /**
     * The manager in this process that connected to a session last.
     *
     * A weak reference would free the manager, and the session that it left open would then look like a new one.
     */
    protected static self|null $holder = null;

    /**
     * Whether the manager ended its session and started no other one since.
     */
    protected bool $isDestroyed = false;

    /**
     * @param non-empty-string|null $sessionId   The session id, which the manager validates and does not use
     * @param non-empty-string|null $sessionName The session id
     */
    public function __construct(
        protected SessionPhpConfigContract $cookieConfig,
        string|null $sessionId = null,
        string|null $sessionName = null,
    ) {
        // The runtime gives each visitor an id, and one configured id would give every visitor the same session
        if ($sessionId !== null) {
            $this->validateId($sessionId);
        }

        parent::__construct(sessionName: $sessionName);
    }

    /**
     * @inheritDoc
     *
     * @throws RandomException
     */
    #[Override]
    public function start(): void
    {
        // If the session is already active
        if ($this->isActive()) {
            if (! $this->isHeldByAnotherManager()) {
                $this->holdActiveSession();

                return;
            }

            $this->closeLeftOpenSession();
        }

        if ($this->headersSent()) {
            return;
        }

        $this->setSessionCookieParams();
        $this->replaceEndedSessionId();
        $this->openSession();

        $this->isDestroyed = false;

        $this->holdActiveSession();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getId(): string
    {
        $sessionId = $this->sessionId();

        if ($sessionId === false) {
            throw new SessionIdFailureException('Retrieval of session id failed');
        }

        return $sessionId;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setId(string $id): void
    {
        parent::setId($id);

        if ($this->headersSent()) {
            throw new SessionIdFailureException('The session id cannot change after the headers are sent');
        }

        if ($this->isActive()) {
            if ($id !== $this->getId()) {
                $this->moveTo($id);
            }

            return;
        }

        session_id($id);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getName(): string
    {
        $sessionName = $this->sessionName();

        if ($sessionName === false) {
            throw new SessionNameFailureException('Retrieval of session id failed');
        }

        return $sessionName;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setName(string $name): void
    {
        parent::setName($name);

        $this->sessionName($name);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isActive(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function clear(): void
    {
        parent::clear();

        session_unset();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function destroy(): void
    {
        parent::destroy();

        if ($this->isActive()) {
            $this->sessionDestroy();

            $this->isDestroyed = true;
        }
    }

    /**
     * Open the session that the store holds under another id, or move the active session to that id.
     *
     * @param non-empty-string $id The session id
     */
    protected function moveTo(string $id): void
    {
        $data       = $this->data;
        $previousId = $this->getId();
        $strictMode = ini_get('session.use_strict_mode');
        $lazyWrite  = ini_get('session.lazy_write');

        session_write_close();

        // Strict mode replaces an id that the store does not hold, so the first start stores it.
        // A lazy write can skip a session without values.
        ini_set('session.use_strict_mode', '0');
        ini_set('session.lazy_write', '0');

        try {
            session_id($id);

            $this->start();

            $isStored = $this->data !== [];

            if (! $isStored) {
                $this->data = $data;
            }

            session_write_close();
        } finally {
            ini_set('session.use_strict_mode', (string) $strictMode);
            ini_set('session.lazy_write', (string) $lazyWrite);
        }

        if ($isStored) {
            $this->start();

            return;
        }

        session_id($previousId);

        $this->start();
        $this->sessionDestroy();

        session_id($id);

        $this->start();

        // The store can fail to write, and it returns copies of the objects that the caller holds
        $this->data = $data;
    }

    /**
     * Close the session that another manager left open.
     */
    protected function closeLeftOpenSession(): void
    {
        // A worker can leave the session of the previous visitor open, and the next visitor must not get it
        try {
            session_write_close();
        } finally {
            if (! $this->headersSent()) {
                session_id('');
            }
        }
    }

    /**
     * Set the parameters of the session cookie.
     */
    protected function setSessionCookieParams(): void
    {
        session_set_cookie_params([
            'path'     => $this->cookieConfig->phpCookiePath,
            'domain'   => $this->cookieConfig->phpCookieDomain ?? '',
            'lifetime' => $this->cookieConfig->phpCookieLifetime,
            'secure'   => $this->cookieConfig->phpCookieSecure,
            'httponly' => $this->cookieConfig->phpCookieHttpOnly,
            'samesite' => $this->cookieConfig->phpCookieSameSite->value,
        ]);
    }

    /**
     * Replace the id of the session that the manager ended, unless the application set one.
     *
     * @throws RandomException
     */
    protected function replaceEndedSessionId(): void
    {
        if ($this->isDestroyed && session_id() === '') {
            // PHP otherwise takes the id of the ended session from the cookie when strict mode is off
            session_id($this->generateId());
        }
    }

    /**
     * Open the session.
     */
    protected function openSession(): void
    {
        if (! $this->sessionStart()) {
            throw new SessionStartFailureException('The session failed to start');
        }
    }

    /**
     * Connect the values to the active session.
     */
    protected function holdActiveSession(): void
    {
        $this->data = &$_SESSION;

        self::$holder = $this;
    }

    /**
     * Determine if the active session is the one that another manager is connected to.
     */
    protected function isHeldByAnotherManager(): bool
    {
        if (self::$holder === null || self::$holder === $this) {
            return false;
        }

        // Each start of a session makes a new reference, so the id cannot tell a restart from a session left open
        $references = [&self::$holder->data, &$_SESSION];

        /** @var ReflectionReference $held */
        $held = ReflectionReference::fromArrayElement($references, 0);
        /** @var ReflectionReference $active */
        $active = ReflectionReference::fromArrayElement($references, 1);

        return $held->getId() === $active->getId();
    }

    /**
     * Destroy the active session.
     */
    protected function sessionDestroy(): void
    {
        if (! session_destroy()) {
            throw new SessionDestroyFailureException('The session failed to end');
        }
    }

    /**
     * Get or set the session id.
     */
    protected function sessionId(): string|false
    {
        return session_id();
    }

    /**
     * Get or set the session name.
     */
    protected function sessionName(string|null $name = null): string|false
    {
        return session_name($name);
    }

    /**
     * Start the session.
     */
    protected function sessionStart(): bool
    {
        return session_start();
    }

    /**
     * Determine if the headers have been sent.
     */
    protected function headersSent(): bool
    {
        return headers_sent();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function validateId(string $id): void
    {
        if (! preg_match('/^[-,a-zA-Z0-9]{1,128}$/', $id)) {
            throw new SessionInvalidSessionIdException(
                "The session id, '$id', is invalid! "
                . 'Session id can only contain alpha numeric characters, dashes, commas, '
                . 'and be at least 1 character in length but up to 128 characters long.'
            );
        }
    }
}
