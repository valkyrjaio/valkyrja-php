<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Authenticator;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use stdClass;
use Valkyrja\Auth\Authenticator\SessionAuthenticator;
use Valkyrja\Auth\Constant\SessionItemId;
use Valkyrja\Auth\Data\Attempt\AuthenticationAttempt;
use Valkyrja\Auth\Data\AuthenticatedUsers;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Entity\User;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Store\InMemoryStore;
use Valkyrja\Auth\Throwable\Contract\AuthThrowable;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticatedUsersSessionValueException;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidUnserializedAuthenticatedUsersException;
use Valkyrja\Cache\Manager\NullCache;
use Valkyrja\Session\Data\SessionPhpConfig;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Session\Manager\NullSession;
use Valkyrja\Session\Manager\PhpSession;
use Valkyrja\Tests\Fixtures\Auth\Data\AuthenticatedUsersFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function serialize;

/**
 * Test the SessionAuthenticator class.
 */
final class SessionAuthenticatorTest extends TestCase
{
    protected const string USER_ID = 'user-123';

    protected SessionContract&MockObject $session;
    protected StoreContract $store;
    protected PasswordHasherContract $hasher;

    /**
     * @return array<string, array{mixed}>
     */
    public static function provideInvalidSessionValues(): array
    {
        return [
            'not a string'      => [123],
            'another type'      => [serialize(new stdClass())],
            'class not allowed' => [serialize(new AuthenticatedUsersFixture(self::USER_ID))],
        ];
    }

    protected function setUp(): void
    {
        $this->session = $this->createMock(SessionContract::class);
        // Use createStub for mocks that don't need expectations
        $this->store   = self::createStub(StoreContract::class);
        $this->hasher  = self::createStub(PasswordHasherContract::class);
    }

    /**
     * Test getAuthenticatedUsersFromSession returns valid AuthenticatedUsersContract (lines 69-78).
     */
    public function testGetAuthenticatedUsersFromSessionReturnsValidContract(): void
    {
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, null, self::USER_ID);
        $serialized         = serialize($authenticatedUsers);

        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn($serialized);

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        $result = $authenticator->getAuthenticatedUsers();

        self::assertSame(self::USER_ID, $result->getCurrent());
    }

    /**
     * Test getAuthenticatedUsersFromSession throws when unserialized data is not AuthenticatedUsersContract.
     */
    public function testGetAuthenticatedUsersFromSessionThrowsForInvalidObject(): void
    {
        $this->expectException(AuthInvalidUnserializedAuthenticatedUsersException::class);
        $this->expectExceptionMessage('Session contains invalid authenticated users');

        // Serialize an object that is not AuthenticatedUsersContract
        $invalidObject = new stdClass();
        $serialized    = serialize($invalidObject);

        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn($serialized);

        new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );
    }

    /**
     * Test getAuthenticatedUsersFromSession returns an empty data model when session does not exist.
     */
    public function testGetAuthenticatedUsersFromSessionReturnsEmptyDataModelForNonExistentValue(): void
    {
        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(false);

        $this->session->expects($this->never())
            ->method('get');

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        $result = $authenticator->getAuthenticatedUsers();

        self::assertFalse($authenticator->isAuthenticated());
        self::assertFalse($result->hasCurrent());
        self::assertFalse($result->isImpersonating());
    }

    /**
     * Test getAuthenticatedUsersFromSession throws when session returns non-string (lines 64-66).
     */
    public function testGetAuthenticatedUsersFromSessionThrowsForNonString(): void
    {
        $this->expectException(AuthInvalidAuthenticatedUsersSessionValueException::class);
        $this->expectExceptionMessage('Session contains invalid authenticated users');

        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(null);

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        $result = $authenticator->getAuthenticatedUsers();
    }

    /**
     * Test getAuthenticatedUsersFromSession throws when unserialize produces invalid data.
     */
    public function testGetAuthenticatedUsersFromSessionThrowsForInvalidSerializedData(): void
    {
        $this->expectException(AuthInvalidUnserializedAuthenticatedUsersException::class);
        $this->expectExceptionMessage('Session contains invalid authenticated users');

        // Serialize an array instead of an object
        $serialized = serialize(['not' => 'an object']);

        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn($serialized);

        $this->session->expects($this->once())
            ->method('remove')
            ->with(SessionItemId::AUTHENTICATED_USERS);

        new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );
    }

    /**
     * Test constructor uses AuthenticatedUsers from session when available.
     */
    public function testConstructorUsesAuthenticatedUsersFromSession(): void
    {
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, null, self::USER_ID);
        $serialized         = serialize($authenticatedUsers);

        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn($serialized);

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        self::assertTrue($authenticator->isAuthenticated());
        self::assertSame(self::USER_ID, $authenticator->getAuthenticatedUsers()->getCurrent());
    }

    /**
     * Test constructor uses provided AuthenticatedUsers when given.
     */
    public function testConstructorUsesProvidedAuthenticatedUsers(): void
    {
        $providedUsers = new AuthenticatedUsers('provided-user-id', null, 'provided-user-id');

        // Session returns different user but should be ignored
        $this->session->expects($this->never())
            ->method('has');

        $this->session->expects($this->never())
            ->method('get');

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
            authenticatedUsers: $providedUsers,
        );

        self::assertSame('provided-user-id', $authenticator->getAuthenticatedUsers()->getCurrent());
    }

    /**
     * Test constructor creates new AuthenticatedUsers when session is empty.
     */
    public function testConstructorCreatesNewAuthenticatedUsersWhenSessionEmpty(): void
    {
        $this->session->expects($this->once())
            ->method('has')
            ->with(SessionItemId::AUTHENTICATED_USERS)
            ->willReturn(false);

        $this->session->expects($this->never())
            ->method('get');

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        self::assertFalse($authenticator->isAuthenticated());
    }

    /**
     * Test custom session item ID is used.
     */
    public function testCustomSessionItemId(): void
    {
        $customSessionId    = 'custom.auth.users';
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, null, self::USER_ID);
        $serialized         = serialize($authenticatedUsers);

        $this->session->expects($this->once())
            ->method('has')
            ->with($customSessionId)
            ->willReturn(true);

        $this->session->expects($this->once())
            ->method('get')
            ->with($customSessionId)
            ->willReturn($serialized);

        $authenticator = new SessionAuthenticator(
            session: $this->session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
            sessionItemId: $customSessionId,
        );

        self::assertTrue($authenticator->isAuthenticated());
    }

    public function testASignInLastsForTheNextRequest(): void
    {
        $session = $this->getSessionWithoutMocks();

        $this->signIn($session);

        $nextRequest = $this->getAuthenticator($session);

        self::assertTrue($nextRequest->isAuthenticated());
        self::assertSame(self::USER_ID, $nextRequest->getAuthenticatedUsers()->getCurrent());
    }

    public function testTheSetIsStoredUnderTheConfiguredItemId(): void
    {
        $session = $this->getSessionWithoutMocks();

        $this->getAuthenticator($session, 'orders.auth.users')
            ->setAuthenticatedUsers(new AuthenticatedUsers(self::USER_ID));

        self::assertTrue($this->getAuthenticator($session, 'orders.auth.users')->isAuthenticated());
        self::assertFalse($this->getAuthenticator($session)->isAuthenticated());
    }

    public function testASignOutLastsForTheNextRequest(): void
    {
        $session = $this->getSessionWithoutMocks();

        $this->signIn($session)->unauthenticate(self::USER_ID);

        self::assertFalse($this->getAuthenticator($session)->isAuthenticated());
    }

    public function testAReplacedSetLastsForTheNextRequest(): void
    {
        $session = $this->getSessionWithoutMocks();

        $this->getAuthenticator($session)->setAuthenticatedUsers(new AuthenticatedUsers('user-456', self::USER_ID));

        $users = $this->getAuthenticator($session)->getAuthenticatedUsers();

        self::assertSame('user-456', $users->getCurrent());
        self::assertSame(self::USER_ID, $users->getImpersonated());
    }

    public function testASignInReplacesTheSessionId(): void
    {
        $session = $this->getSessionWithoutMocks();
        $session->setId('captured-id');
        $session->set('cart', 'book');

        $this->signIn($session);

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $session->getId());
        self::assertSame('book', $session->get('cart'));
    }

    public function testAnApplicationCanKeepTheSessionId(): void
    {
        $session = $this->getSessionWithoutMocks();
        $session->setId('fixed-id');

        $authenticator = new class($session, $this->getStore(), $this->getHasher(), User::class) extends SessionAuthenticator {
            #[Override]
            protected function setGeneratedSessionId(): void
            {
            }
        };

        $authenticator->authenticate(new AuthenticationAttempt(new RetrievalById(self::USER_ID), 'password'));

        self::assertSame('fixed-id', $session->getId());
        self::assertTrue($this->getAuthenticator($session)->isAuthenticated());
    }

    public function testASignInAfterTheHeadersAreSentKeepsTheSessionId(): void
    {
        $this->getSessionWithoutMocks();

        $session = new class(new SessionPhpConfig()) extends PhpSession {
            public bool $hasSentHeaders = false;

            #[Override]
            protected function headersSent(): bool
            {
                return $this->hasSentHeaders;
            }
        };

        $id = $session->getId();

        $session->hasSentHeaders = true;

        try {
            $this->signIn($session);

            self::assertTrue($this->getAuthenticator($session)->isAuthenticated());
            self::assertSame($id, $session->getId());
        } finally {
            $session->destroy();
        }
    }

    public function testASignInReplacesTheIdOfAPhpSession(): void
    {
        $this->getSessionWithoutMocks();

        $session = $this->createMock(PhpSession::class);
        $session->expects($this->once())->method('setId')->with(self::matchesRegularExpression('/^[0-9a-f]{64}$/'));

        $this->signIn($session);
    }

    public function testASignInKeepsTheIdOfAnotherSessionOfTheFramework(): void
    {
        $this->getSessionWithoutMocks();

        $session = new NullSession('session-id');

        $this->signIn($session);

        self::assertSame('session-id', $session->getId());
    }

    public function testASignInKeepsTheIdOfASessionWithOnlyTheContract(): void
    {
        $this->session->expects($this->never())->method('setId');
        $this->session->expects($this->once())->method('set')->with(SessionItemId::AUTHENTICATED_USERS);

        self::assertTrue($this->signIn($this->session)->isAuthenticated());
    }

    public function testAFailedSignInKeepsTheSessionId(): void
    {
        $session = $this->getSessionWithoutMocks();
        $session->setId('visitor-id');

        try {
            $this->getAuthenticator($session)->authenticate(
                new AuthenticationAttempt(new RetrievalById('unknown'), 'password')
            );
            self::fail('An unknown user must not sign in');
        } catch (AuthInvalidAuthenticationException) {
            self::assertSame('visitor-id', $session->getId());
        }
    }

    #[DataProvider('provideInvalidSessionValues')]
    public function testAnInvalidSessionValueIsRemovedAndAuthenticatesNobody(mixed $value): void
    {
        $this->session->expects($this->never())->method(self::anything());

        $session = new NullSession();
        $session->set(SessionItemId::AUTHENTICATED_USERS, $value);

        try {
            new SessionAuthenticator(
                session: $session,
                store: $this->store,
                hasher: $this->hasher,
                entity: User::class,
            );

            self::fail('An invalid value must throw');
        } catch (AuthThrowable) {
            self::assertFalse($session->has(SessionItemId::AUTHENTICATED_USERS));
        }
    }

    public function testAnApplicationAllowsItsOwnAuthenticatedUsersClass(): void
    {
        $this->session->expects($this->never())->method(self::anything());

        $session = new NullSession();
        $session->set(SessionItemId::AUTHENTICATED_USERS, serialize(new AuthenticatedUsersFixture(self::USER_ID)));

        $authenticator = new SessionAuthenticator(
            session: $session,
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
            allowedClasses: [AuthenticatedUsersFixture::class],
        );

        self::assertInstanceOf(AuthenticatedUsersFixture::class, $authenticator->getAuthenticatedUsers());
        self::assertSame(self::USER_ID, $authenticator->getAuthenticatedUsers()->getCurrent());
    }

    /**
     * Get a session that holds its values for the length of a test.
     */
    private function getSessionWithoutMocks(): SessionContract
    {
        $this->session->expects($this->never())->method(self::anything());

        return new CacheSession(new NullCache(), 'session-id');
    }

    /**
     * Sign a user in.
     */
    private function signIn(SessionContract $session): SessionAuthenticator
    {
        $authenticator = $this->getAuthenticator($session);

        $authenticator->authenticate(new AuthenticationAttempt(new RetrievalById(self::USER_ID), 'password'));

        return $authenticator;
    }

    /**
     * Get an authenticator as a new request makes it.
     */
    private function getAuthenticator(
        SessionContract $session,
        string $sessionItemId = SessionItemId::AUTHENTICATED_USERS
    ): SessionAuthenticator {
        return new SessionAuthenticator(
            session: $session,
            store: $this->getStore(),
            hasher: $this->getHasher(),
            entity: User::class,
            sessionItemId: $sessionItemId,
        );
    }

    /**
     * Get a store that holds one user.
     */
    private function getStore(): InMemoryStore
    {
        $user           = new User();
        $user->id       = self::USER_ID;
        $user->password = 'hash';

        return new InMemoryStore([$user]);
    }

    /**
     * Get a hasher that accepts every password.
     */
    private function getHasher(): PasswordHasherContract
    {
        $hasher = self::createStub(PasswordHasherContract::class);
        $hasher->method('confirmPassword')->willReturn(true);

        return $hasher;
    }
}
