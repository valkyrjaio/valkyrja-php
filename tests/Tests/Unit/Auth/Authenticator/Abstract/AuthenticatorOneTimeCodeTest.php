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

use Override;
use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Data\Attempt\AuthenticationAttempt;
use Valkyrja\Auth\Data\Attempt\GenerateOneTimeCodeAttempt;
use Valkyrja\Auth\Data\AuthOneTimeCodeConfig;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Auth\Entity\User;
use Valkyrja\Auth\Store\Contract\StoreContract;
use Valkyrja\Auth\Store\InMemoryStore;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;
use Valkyrja\Auth\Throwable\Exception\AuthMissingPasswordOrCodeException;
use Valkyrja\Auth\Throwable\Exception\AuthUnsupportedOneTimeCodeUserException;
use Valkyrja\Support\Time\Time;
use Valkyrja\Tests\Fixtures\Auth\Authenticator\Abstract\AuthenticatorFixture;
use Valkyrja\Tests\Fixtures\Auth\Entity\OneTimeCodeNegativeLimitUserFixture;
use Valkyrja\Tests\Fixtures\Auth\Entity\OneTimeCodeUnlimitedUserFixture;
use Valkyrja\Tests\Fixtures\Auth\Entity\OneTimeCodeUserFixture;
use Valkyrja\Tests\Fixtures\Auth\Hasher\PasswordHasherFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function strlen;

/**
 * Test the one-time codes of the Authenticator class.
 */
final class AuthenticatorOneTimeCodeTest extends TestCase
{
    protected const string USERNAME = 'testuser';
    protected const string PASSWORD = 'SecureP@ssw0rd!';
    protected const int NOW         = 1_000_000;

    protected PasswordHasherFixture $hasher;
    protected OneTimeCodeAttemptUser $user;
    protected InMemoryStore $store;
    protected AuthenticatorFixture $authenticator;

    #[Override]
    protected function setUp(): void
    {
        Time::freeze(self::NOW);

        $this->hasher = new PasswordHasherFixture();
        $this->user   = OneTimeCodeAttemptUser::fromArray([
            'id'                => 'user-123',
            UserField::USERNAME => self::USERNAME,
            UserField::PASSWORD => $this->hasher->hashPassword(self::PASSWORD),
        ]);
        $this->store         = new InMemoryStore([$this->user]);
        $this->authenticator = $this->authenticator($this->store);
    }

    #[Override]
    protected function tearDown(): void
    {
        Time::unfreeze();
    }

    public function testGenerateStoresAHashAndTheExpiration(): void
    {
        $code   = $this->generate();
        $stored = $this->storedUser()->getOneTimeCodeValue();

        self::assertSame(8, strlen($code));
        self::assertStringNotContainsString($code, $stored);
        self::assertTrue($this->hasher->confirmPassword($code, $stored));
        self::assertSame(self::NOW + 600, $this->storedUser()->getOneTimeCodeExpirationValue());
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testGenerateWritesTheCodeWithNoUpdateOfTheUser(): void
    {
        $store = $this->createMock(StoreContract::class);
        $store->expects($this->once())->method('retrieve')->willReturn($this->user);
        $store->expects($this->never())->method('update');
        $store->expects($this->once())
            ->method('storeOneTimeCode')
            ->with($this->user, self::isString(), self::NOW + 600);

        $this->authenticator($store)->generateOneTimeCode(new GenerateOneTimeCodeAttempt($this->retrieval()));
    }

    public function testGenerateReadsTheConfig(): void
    {
        $authenticator = $this->authenticator(
            $this->store,
            new AuthOneTimeCodeConfig(oneTimeCodeLength: 12, oneTimeCodeSecondsToLive: 30)
        );

        $code = $authenticator->generateOneTimeCode(new GenerateOneTimeCodeAttempt($this->retrieval()));

        self::assertSame(12, strlen($code));
        self::assertSame(self::NOW + 30, $this->storedUser()->getOneTimeCodeExpirationValue());
    }

    public function testGenerateThrowsForAnUnknownUser(): void
    {
        $this->expectException(AuthInvalidRetrievableUserException::class);

        $this->authenticator->generateOneTimeCode(new GenerateOneTimeCodeAttempt(new RetrievalByUsername('unknown')));
    }

    public function testGenerateThrowsForAUserThatDoesNotSupportOneTimeCodes(): void
    {
        $this->expectException(AuthUnsupportedOneTimeCodeUserException::class);
        $this->expectExceptionMessage('The user does not support a one-time code');

        $this->authenticator(new InMemoryStore([$this->passwordUser()]))
            ->generateOneTimeCode(new GenerateOneTimeCodeAttempt($this->retrieval()));
    }

    public function testCodeAuthenticatesOneTime(): void
    {
        $code = $this->generate();

        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
        self::assertTrue($this->authenticator->isAuthenticated());
        self::assertSame('', $this->storedUser()->getOneTimeCodeValue());
        self::assertSame(0, $this->storedUser()->getOneTimeCodeExpirationValue());

        $this->assertFailsWith('Incorrect one-time code', code: $code);
    }

    public function testPasswordAuthenticatesAndKeepsTheCode(): void
    {
        $code = $this->generate();

        $this->authenticate(password: self::PASSWORD);

        self::assertTrue($this->authenticator->isAuthenticated());
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testPasswordAndCodeAuthenticateTogether(): void
    {
        $code = $this->generate();

        self::assertSame('user-123', $this->authenticate(self::PASSWORD, $code)->getIdValue());
        self::assertSame('', $this->storedUser()->getOneTimeCodeValue());
    }

    public function testWrongPasswordWithACorrectCodeKeepsTheCode(): void
    {
        $code = $this->generate();

        $this->assertFailsWith('Incorrect password', 'wrong', $code);

        self::assertFalse($this->authenticator->isAuthenticated());
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testCorrectPasswordWithAWrongCodeFails(): void
    {
        $code = $this->generate();

        $this->assertFailsWith('Incorrect one-time code', self::PASSWORD, 'wrong');

        self::assertFalse($this->authenticator->isAuthenticated());
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testNoPasswordAndNoCodeThrowsBeforeTheStoreIsRead(): void
    {
        $store = $this->createMock(StoreContract::class);
        $store->expects($this->never())->method(self::anything());

        $this->expectException(AuthMissingPasswordOrCodeException::class);
        $this->expectExceptionMessage('A password or a one-time code is required');

        $this->authenticator($store)->authenticate(new AuthenticationAttempt($this->retrieval()));
    }

    public function testCodeFailsWhenNoCodeIsStored(): void
    {
        $this->assertFailsWith('Incorrect one-time code', code: 'ABCD1234');
    }

    public function testCodeAuthenticatesInTheLastSecondBeforeTheExpiration(): void
    {
        $code = $this->generate();

        Time::freeze(self::NOW + 599);

        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testCodeFailsAtTheExpiration(): void
    {
        $code = $this->generate();

        Time::freeze(self::NOW + 600);

        $this->assertFailsWith('Incorrect one-time code', code: $code);
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testNewCodeReplacesThePreviousCode(): void
    {
        $previous = $this->generate();
        $code     = $this->generate();

        $this->assertFailsWith('Incorrect one-time code', code: $previous);
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testCodeFailsForAUserThatDoesNotSupportOneTimeCodes(): void
    {
        $this->authenticator = $this->authenticator(new InMemoryStore([$this->passwordUser()]));

        $this->assertFailsWith('The user does not support a one-time code', self::PASSWORD, 'ABCD1234');
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testCodeFailsWhenAnotherLoginConsumedIt(): void
    {
        $code = $this->generate();
        $user = $this->storedUser();

        $store = $this->createMock(StoreContract::class);
        $store->expects($this->once())->method('hasRetrievable')->willReturn(true);
        $store->expects($this->once())->method('retrieve')->willReturn($user);
        $store->expects($this->once())->method('addCodeAttempt')->willReturn(true);
        $store->expects($this->once())->method('consumeOneTimeCode')->with($user)->willReturn(false);

        $this->authenticator = $this->authenticator($store);

        $this->assertFailsWith('Incorrect one-time code', code: $code);
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testWrongCodesReachTheLimit(): void
    {
        $code = $this->generate();

        foreach ([1, 2, 3] as $attempts) {
            $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
            self::assertSame($attempts, $this->storedUser()->getCodeAttemptsValue());
        }

        $this->assertFailsWith('Incorrect one-time code', code: $code);
        self::assertSame(3, $this->storedUser()->getCodeAttemptsValue());
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testTheLastAttemptAuthenticatesAndResetsTheAttempts(): void
    {
        $code = $this->generate();

        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');

        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
        self::assertSame(0, $this->storedUser()->getCodeAttemptsValue());
    }

    public function testNewCodeResetsTheAttempts(): void
    {
        $this->generate();
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');

        $code = $this->generate();

        self::assertSame(0, $this->storedUser()->getCodeAttemptsValue());
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testTheLimitDoesNotStopAPasswordLogin(): void
    {
        $this->generate();
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');

        self::assertSame('user-123', $this->authenticate(password: self::PASSWORD)->getIdValue());
        self::assertSame(3, $this->storedUser()->getCodeAttemptsValue());
    }

    public function testAnAttemptThatDoesNotCompareTheCodeIsNotCounted(): void
    {
        $this->assertFailsWith('Incorrect one-time code', code: 'wrong');

        $code = $this->generate();
        $this->assertFailsWith('Incorrect password', 'wrong', $code);

        Time::freeze(self::NOW + 600);
        $this->assertFailsWith('Incorrect one-time code', code: $code);

        self::assertSame(0, $this->storedUser()->getCodeAttemptsValue());
    }

    public function testCodeFailsWhenTheAttemptIsNotAdded(): void
    {
        $code = $this->generate();
        $user = $this->storedUser();

        $store = $this->createMock(StoreContract::class);
        $store->expects($this->once())->method('hasRetrievable')->willReturn(true);
        $store->expects($this->once())->method('retrieve')->willReturn($user);
        $store->expects($this->once())->method('addCodeAttempt')->with($user)->willReturn(false);
        $store->expects($this->never())->method('consumeOneTimeCode');

        $this->authenticator = $this->authenticator($store);

        $this->assertFailsWith('Incorrect one-time code', code: $code);
        self::assertFalse($this->authenticator->isAuthenticated());
    }

    public function testALimitOfZeroCountsNothing(): void
    {
        $this->user          = OneTimeCodeUnlimitedUserFixture::fromArray($this->user->asStorableArray());
        $this->store         = new InMemoryStore([$this->user]);
        $this->authenticator = $this->authenticator($this->store);

        $code = $this->generate();

        foreach ([1, 2, 3, 4] as $ignored) {
            $this->assertFailsWith('Incorrect one-time code', code: 'wrong');
        }

        self::assertSame(0, $this->storedUser()->getCodeAttemptsValue());
        self::assertSame('user-123', $this->authenticate(code: $code)->getIdValue());
    }

    public function testALimitBelowZeroAllowsNoAttempt(): void
    {
        $this->store         = new InMemoryStore([
            OneTimeCodeNegativeLimitUserFixture::fromArray($this->user->asStorableArray()),
        ]);
        $this->authenticator = $this->authenticator($this->store);

        $this->assertFailsWith('Incorrect one-time code', code: $this->generate());
    }

    public function testGenerateThrowsForAUserWithNoAttemptsContract(): void
    {
        $this->expectException(AuthUnsupportedOneTimeCodeUserException::class);

        $user = OneTimeCodeUserFixture::fromArray($this->passwordUser()->asStorableArray());

        $this->authenticator(new InMemoryStore([$user]))
            ->generateOneTimeCode(new GenerateOneTimeCodeAttempt($this->retrieval()));
    }

    /**
     * @return non-empty-string
     */
    protected function generate(): string
    {
        return $this->authenticator->generateOneTimeCode(new GenerateOneTimeCodeAttempt($this->retrieval()));
    }

    protected function authenticate(string $password = '', string $code = ''): UserContract
    {
        return $this->authenticator->authenticate(new AuthenticationAttempt($this->retrieval(), $password, $code));
    }

    protected function assertFailsWith(string $message, string $password = '', string $code = ''): void
    {
        try {
            $this->authenticate($password, $code);
        } catch (AuthInvalidAuthenticationException $exception) {
            self::assertSame($message, $exception->getMessage());

            return;
        }

        self::fail('The attempt must fail');
    }

    protected function retrieval(): RetrievalByUsername
    {
        return new RetrievalByUsername(self::USERNAME);
    }

    protected function storedUser(): OneTimeCodeAttemptUser
    {
        $user = $this->store->retrieve($this->retrieval(), OneTimeCodeAttemptUser::class);

        self::assertInstanceOf(OneTimeCodeAttemptUser::class, $user);

        return $user;
    }

    protected function passwordUser(): User
    {
        return User::fromArray([
            'id'                => 'user-123',
            UserField::USERNAME => self::USERNAME,
            UserField::PASSWORD => $this->hasher->hashPassword(self::PASSWORD),
        ]);
    }

    protected function authenticator(
        StoreContract $store,
        AuthOneTimeCodeConfig $config = new AuthOneTimeCodeConfig()
    ): AuthenticatorFixture {
        return new AuthenticatorFixture(
            store: $store,
            hasher: $this->hasher,
            entity: OneTimeCodeAttemptUser::class,
            oneTimeCodeConfig: $config,
        );
    }
}
