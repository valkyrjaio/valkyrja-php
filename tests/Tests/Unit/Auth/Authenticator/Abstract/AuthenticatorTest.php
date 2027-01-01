<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Authenticator\Abstract;

use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Auth\Data\Attempt\AuthenticationAttempt;
use Valkyrja\Auth\Data\AuthenticatedUsers;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Entity\User;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Store\InMemoryStore;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Auth\Throwable\Exception\AuthNoCurrentUserException;
use Valkyrja\Auth\Throwable\Exception\AuthNoImpersonatedUserException;
use Valkyrja\Tests\Fixtures\Auth\Authenticator\Abstract\AuthenticatorFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function password_hash;

use const PASSWORD_DEFAULT;

/**
 * Test the abstract Authenticator class.
 */
final class AuthenticatorTest extends TestCase
{
    protected const string USER_ID        = 'user-123';
    protected const string USER_ID_2      = 'user-456';
    protected const string USERNAME       = 'testuser';
    protected const string PASSWORD       = 'SecureP@ssw0rd!';
    protected const string WRONG_PASSWORD = 'WrongPassword!';

    protected StoreContract&MockObject $store;
    protected PasswordHasherContract&MockObject $hasher;
    protected AuthenticatorFixture $authenticator;
    protected User $user;

    protected function setUp(): void
    {
        $this->store  = $this->createMock(StoreContract::class);
        $this->hasher = $this->createMock(PasswordHasherContract::class);

        $this->authenticator = new AuthenticatorFixture(
            store: $this->store,
            hasher: $this->hasher,
            entity: User::class,
        );

        $this->user           = new User();
        $this->user->id       = self::USER_ID;
        $this->user->username = self::USERNAME;
        $this->user->password = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
    }

    public function testIsAuthenticatedReturnsFalseWhenNoUserAuthenticated(): void
    {
        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testIsAuthenticatedReturnsTrueWhenUserAuthenticated(): void
    {
        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(true);
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);
        $this->hasher->expects($this->once())
            ->method('confirmPassword')
            ->willReturn(true);

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername(self::USERNAME),
            self::PASSWORD
        );

        $this->authenticator->authenticate($attempt);

        self::assertTrue($this->authenticator->isAuthenticated());
    }

    public function testGetAuthenticatedThrowsWhenNoUserAuthenticated(): void
    {
        $this->expectException(AuthNoCurrentUserException::class);
        $this->expectExceptionMessage('No current user');

        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        $this->authenticator->getAuthenticated();
    }

    public function testGetAuthenticatedReturnsUserAfterAuthentication(): void
    {
        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(true);
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);
        $this->hasher->expects($this->once())
            ->method('confirmPassword')
            ->willReturn(true);

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername(self::USERNAME),
            self::PASSWORD
        );

        $this->authenticator->authenticate($attempt);

        self::assertSame($this->user, $this->authenticator->getAuthenticated());
    }

    public function testGetImpersonatedThrowsWhenNotImpersonating(): void
    {
        $this->expectException(AuthNoImpersonatedUserException::class);
        $this->expectExceptionMessage('No impersonated user');

        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        $this->authenticator->getImpersonated();
    }

    public function testGetImpersonatedReturnsUserWhenImpersonating(): void
    {
        $impersonatedUser           = new User();
        $impersonatedUser->id       = self::USER_ID_2;
        $impersonatedUser->username = 'impersonated';
        $impersonatedUser->password = 'password';

        // Set up an authenticated users container with impersonation
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, self::USER_ID_2);
        $this->authenticator->setAuthenticatedUsers($authenticatedUsers);

        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($impersonatedUser);
        $this->hasher->expects($this->never())->method(self::anything());

        $result = $this->authenticator->getImpersonated();

        self::assertSame($impersonatedUser, $result);
    }

    public function testGetAuthenticatedUsers(): void
    {
        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        $authenticatedUsers = $this->authenticator->getAuthenticatedUsers();

        self::assertInstanceOf(AuthenticatedUsers::class, $authenticatedUsers);
    }

    public function testSetAuthenticatedUsers(): void
    {
        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        $newAuthenticatedUsers = new AuthenticatedUsers(self::USER_ID);

        $result = $this->authenticator->setAuthenticatedUsers($newAuthenticatedUsers);

        self::assertSame($this->authenticator, $result);
        self::assertSame($newAuthenticatedUsers, $this->authenticator->getAuthenticatedUsers());
    }

    public function testAuthenticateSuccess(): void
    {
        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(true);
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);

        $this->hasher->expects($this->once())
            ->method('confirmPassword')
            ->with(self::PASSWORD, $this->user->getPasswordValue())
            ->willReturn(true);

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername(self::USERNAME),
            self::PASSWORD
        );

        $result = $this->authenticator->authenticate($attempt);

        self::assertSame($this->user, $result);
        self::assertTrue($this->authenticator->isAuthenticated());
    }

    public function testAuthenticateThrowsWhenUserNotFound(): void
    {
        $this->expectException(AuthInvalidAuthenticationException::class);
        $this->expectExceptionMessage('User not found');

        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(false);
        $this->hasher->expects($this->never())->method(self::anything());

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername('nonexistent'),
            self::PASSWORD
        );

        $this->authenticator->authenticate($attempt);
    }

    public function testAuthenticateThrowsWhenPasswordIncorrect(): void
    {
        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(true);
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);

        $this->hasher->expects($this->once())
            ->method('confirmPassword')
            ->willReturn(false);

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername(self::USERNAME),
            self::WRONG_PASSWORD
        );

        $this->expectException(AuthInvalidAuthenticationException::class);
        $this->expectExceptionMessage('Incorrect password');

        $this->authenticator->authenticate($attempt);
    }

    public function testUnauthenticate(): void
    {
        $this->store->expects($this->once())
            ->method('hasRetrievable')
            ->willReturn(true);
        // First authenticate a user
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);
        $this->hasher->expects($this->once())
            ->method('confirmPassword')
            ->willReturn(true);

        $attempt = new AuthenticationAttempt(
            new RetrievalByUsername(self::USERNAME),
            self::PASSWORD
        );

        $this->authenticator->authenticate($attempt);
        self::assertTrue($this->authenticator->isAuthenticated());

        // Now unauthenticate
        $result = $this->authenticator->unauthenticate(self::USER_ID);

        self::assertSame($this->authenticator, $result);
        self::assertFalse($this->authenticator->isAuthenticated());

        // Ensure the getAuthenticated method throws once the user is unauthenticated
        $this->expectException(AuthNoCurrentUserException::class);
        $this->expectExceptionMessage('No current user');

        self::assertNull($this->authenticator->getAuthenticated());
    }

    public function testUnauthenticateImpersonatedUser(): void
    {
        $impersonatedUser           = new User();
        $impersonatedUser->id       = self::USER_ID_2;
        $impersonatedUser->username = 'impersonated';
        $impersonatedUser->password = 'password';

        // Set up with impersonation
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, self::USER_ID_2, self::USER_ID, self::USER_ID_2);
        $this->authenticator->setAuthenticatedUsers($authenticatedUsers);

        // Set up store to return the impersonated user first
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($impersonatedUser);
        $this->hasher->expects($this->never())->method(self::anything());

        // Verify impersonation is active
        self::assertTrue($this->authenticator->getAuthenticatedUsers()->isImpersonating());

        // Get impersonated to populate the internal property
        $this->authenticator->getImpersonated();

        // Unauthenticate the impersonated user
        $this->authenticator->unauthenticate(self::USER_ID_2);

        self::assertFalse($this->authenticator->getAuthenticatedUsers()->isImpersonating());
    }

    public function testUnauthenticateNonCurrentUser(): void
    {
        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        // Set up multiple authenticated users
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, null, self::USER_ID, self::USER_ID_2);
        $this->authenticator->setAuthenticatedUsers($authenticatedUsers);

        // Unauthenticate the non-current user
        $this->authenticator->unauthenticate(self::USER_ID_2);

        // Current user should still be authenticated
        self::assertTrue($this->authenticator->isAuthenticated());
        self::assertSame(self::USER_ID, $this->authenticator->getAuthenticatedUsers()->getCurrent());
    }

    public function testGetAuthenticatedCachesUser(): void
    {
        // Set up authenticated users with a current user
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, null, self::USER_ID);
        $this->authenticator->setAuthenticatedUsers($authenticatedUsers);

        // Store should only be called once due to caching
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($this->user);
        $this->hasher->expects($this->never())->method(self::anything());

        // Call getAuthenticated multiple times
        $result1 = $this->authenticator->getAuthenticated();
        $result2 = $this->authenticator->getAuthenticated();

        self::assertSame($result1, $result2);
        self::assertSame($this->user, $result1);
    }

    public function testGetImpersonatedCachesUser(): void
    {
        $impersonatedUser           = new User();
        $impersonatedUser->id       = self::USER_ID_2;
        $impersonatedUser->username = 'impersonated';
        $impersonatedUser->password = 'password';

        // Set up authenticated users with impersonation
        $authenticatedUsers = new AuthenticatedUsers(self::USER_ID, self::USER_ID_2);
        $this->authenticator->setAuthenticatedUsers($authenticatedUsers);

        // Store should only be called once due to caching
        $this->store->expects($this->once())
            ->method('retrieve')
            ->willReturn($impersonatedUser);
        $this->hasher->expects($this->never())->method(self::anything());

        // Call getImpersonated multiple times
        $result1 = $this->authenticator->getImpersonated();
        $result2 = $this->authenticator->getImpersonated();

        self::assertSame($result1, $result2);
        self::assertSame($impersonatedUser, $result1);
    }

    public function testTheUserFollowsAChangeOfTheAuthenticatedUsers(): void
    {
        $authenticator = $this->authenticatorWithTwoUsers(new AuthenticatedUsers(self::USER_ID, self::USER_ID_2));

        self::assertSame(self::USER_ID, $authenticator->getAuthenticated()->getIdValue());
        self::assertSame(self::USER_ID_2, $authenticator->getImpersonated()->getIdValue());

        $authenticator->getAuthenticatedUsers()->setCurrent(self::USER_ID_2);
        $authenticator->getAuthenticatedUsers()->setImpersonated(self::USER_ID);

        self::assertSame(self::USER_ID_2, $authenticator->getAuthenticated()->getIdValue());
        self::assertSame(self::USER_ID, $authenticator->getImpersonated()->getIdValue());
    }

    public function testTheUserFollowsAReplacementOfTheAuthenticatedUsers(): void
    {
        $authenticator = $this->authenticatorWithTwoUsers(new AuthenticatedUsers(self::USER_ID, self::USER_ID_2));

        self::assertSame(self::USER_ID, $authenticator->getAuthenticated()->getIdValue());
        self::assertSame(self::USER_ID_2, $authenticator->getImpersonated()->getIdValue());

        $authenticator->setAuthenticatedUsers(new AuthenticatedUsers(self::USER_ID_2, self::USER_ID));

        self::assertSame(self::USER_ID_2, $authenticator->getAuthenticated()->getIdValue());
        self::assertSame(self::USER_ID, $authenticator->getImpersonated()->getIdValue());
    }

    public function testAnEarlierUserCanBecomeCurrentAgainAfterASignIn(): void
    {
        $authenticator = $this->authenticatorWithTwoUsers(new AuthenticatedUsers(self::USER_ID));

        self::assertSame(self::USER_ID, $authenticator->getAuthenticated()->getIdValue());

        $authenticator->authenticate(new AuthenticationAttempt(new RetrievalById(self::USER_ID_2), self::PASSWORD));
        $authenticator->getAuthenticatedUsers()->setCurrent(self::USER_ID);

        self::assertSame(self::USER_ID, $authenticator->getAuthenticated()->getIdValue());
    }

    public function testTheUserIsReadOnceWhenTheIdHasAnotherTypeThanTheEntity(): void
    {
        $user = self::createStub(UserContract::class);
        $user->method('getIdValue')->willReturn(5);
        $this->authenticator->setAuthenticatedUsers(new AuthenticatedUsers('5', '5'));

        // Once for the current user, and once for the impersonated user
        $this->store->expects($this->exactly(2))
            ->method('retrieve')
            ->willReturn($user);
        $this->hasher->expects($this->never())->method(self::anything());

        $this->authenticator->getAuthenticated();
        $this->authenticator->getAuthenticated();
        $this->authenticator->getImpersonated();
        $this->authenticator->getImpersonated();
    }

    /**
     * Get an authenticator with a store that holds two users.
     */
    private function authenticatorWithTwoUsers(AuthenticatedUsers $authenticatedUsers): AuthenticatorFixture
    {
        $this->store->expects($this->never())->method(self::anything());
        $this->hasher->expects($this->never())->method(self::anything());

        $otherUser           = new User();
        $otherUser->id       = self::USER_ID_2;
        $otherUser->username = 'otheruser';
        $otherUser->password = 'password';

        $hasher = self::createStub(PasswordHasherContract::class);
        $hasher->method('confirmPassword')->willReturn(true);

        return new AuthenticatorFixture(
            store: new InMemoryStore([$this->user, $otherUser]),
            hasher: $hasher,
            entity: User::class,
            authenticatedUsers: $authenticatedUsers,
        );
    }
}
