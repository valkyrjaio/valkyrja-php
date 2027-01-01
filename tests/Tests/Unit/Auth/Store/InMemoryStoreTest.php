<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Store;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Data\Retrieval\Contract\RetrievalContract;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Data\Retrieval\RetrievalByIdAndUsername;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Auth\Entity\Contract\UserContract;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Auth\Entity\User;
use Valkyrja\Auth\Store\InMemoryStore;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function password_hash;

use const PASSWORD_DEFAULT;

/**
 * Test the InMemoryStore.
 */
final class InMemoryStoreTest extends TestCase
{
    protected const string USERNAME     = 'user1';
    protected const string BAD_USERNAME = 'bad_username';
    protected const string PASSWORD     = '!!wazzaup!!';
    protected const string RESET_TOKEN  = 'reset_token';

    protected InMemoryStore $store;
    protected User $user;

    /**
     * @return array<non-empty-string, array{Closure(InMemoryStore<OneTimeCodeAttemptUser>, OneTimeCodeAttemptUser): mixed, string, int, int}>
     */
    public static function provideCodeOperations(): array
    {
        return [
            'storeOneTimeCode'   => [
                static function (InMemoryStore $store, OneTimeCodeAttemptUser $user): void {
                    $store->storeOneTimeCode($user, 'newer', 2000);
                },
                'newer',
                2000,
                0,
            ],
            'addCodeAttempt'     => [
                static fn (InMemoryStore $store, OneTimeCodeAttemptUser $user): bool => $store->addCodeAttempt($user),
                'stored',
                1000,
                2,
            ],
            'consumeOneTimeCode' => [
                static fn (InMemoryStore $store, OneTimeCodeAttemptUser $user): bool => $store->consumeOneTimeCode($user),
                '',
                0,
                0,
            ],
        ];
    }

    protected function setUp(): void
    {
        $this->store = new InMemoryStore([]);

        $this->user           = new User();
        $this->user->id       = 'test';
        $this->user->username = self::USERNAME;
        $this->user->password = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
    }

    /**
     * Test creating a new user.
     */
    public function testCreate(): void
    {
        self::assertFalse($this->hasRetrieveUser());

        $this->store->create($this->user);

        $user = $this->retrieveUser();

        self::assertTrue($this->hasRetrieveUser());
        self::assertNotNull($user);
        self::assertSame($this->user->username, $user->username);
        self::assertSame($this->user->password, $user->password);
        self::assertSame($this->user->reset_token, $user->reset_token);
    }

    public function testAChangeAfterCreateIsNotStored(): void
    {
        $this->store->create($this->user);

        $this->user->password = 'changed';

        self::assertNotSame('changed', $this->retrieveUser()->password);
    }

    public function testARetrievalWithoutFieldsFindsNobody(): void
    {
        $this->store->create($this->user);

        $retrieval = self::createStub(RetrievalContract::class);
        $retrieval->method('getRetrievalFields')->willReturn([]);

        self::assertFalse($this->store->hasRetrievable($retrieval, User::class));
    }

    /**
     * Test saving a user.
     */
    public function testSave(): void
    {
        $this->store->create($this->user);

        $user = $this->retrieveUser();

        self::assertTrue($this->hasRetrieveUser());
        self::assertNotNull($user);
        self::assertNull($user->reset_token);

        $updateUser              = clone $this->user;
        $updateUser->reset_token = self::RESET_TOKEN;

        $this->store->update($updateUser);

        $updatedUser = $this->retrieveUser();

        self::assertNotNull($updatedUser);
        self::assertSame(self::RESET_TOKEN, $updatedUser->reset_token);
    }

    /**
     * Test saving with a non-existent user.
     */
    public function testNonExistentUserSave(): void
    {
        $this->expectException(AuthInvalidRetrievableUserException::class);
        $this->expectExceptionMessage('A user could not be retrieved with the given criteria');

        $nonExistentUser           = new User();
        $nonExistentUser->id       = 'test';
        $nonExistentUser->username = self::BAD_USERNAME;

        $this->store->update($nonExistentUser);
    }

    /**
     * Test retrieving a user.
     */
    public function testRetrieveUser(): void
    {
        $this->store->create($this->user);

        $updateUser              = clone $this->user;
        $updateUser->reset_token = self::RESET_TOKEN;

        $this->store->update($updateUser);

        $user = $this->store->retrieve($this->getAuthenticationRetrieval(), User::class);

        self::assertTrue($this->hasRetrieveUser());
        self::assertNotNull($user);
        self::assertSame(self::USERNAME, $user->username);
        self::assertSame(self::RESET_TOKEN, $user->reset_token);
    }

    /**
     * Test retrieving a user that is not the first user in the store.
     */
    public function testRetrieveUserThatIsNotTheFirst(): void
    {
        $otherUser           = new User();
        $otherUser->id       = 'other';
        $otherUser->username = 'other';

        $this->store->create($otherUser);
        $this->store->create($this->user);

        self::assertTrue($this->hasRetrieveUser());
        self::assertSame($this->user->id, $this->retrieveUser()->id);
    }

    /**
     * Test retrieving the first match when the store holds its users by name.
     */
    public function testRetrieveTheFirstMatchWhateverItsKey(): void
    {
        $duplicateUser     = clone $this->user;
        $duplicateUser->id = 'duplicate';

        $store = new InMemoryStore(['first' => $this->user, 'second' => $duplicateUser]);

        self::assertSame(
            $this->user->id,
            $store->retrieve($this->getAuthenticationRetrieval(), User::class)->getIdValue()
        );
    }

    public function testFailedUserRetrieval(): void
    {
        $this->expectException(AuthInvalidRetrievableUserException::class);
        $this->expectExceptionMessage('A user could not be retrieved with the given criteria');

        self::assertFalse($this->hasRetrieveUser());
        $this->store->retrieve(new RetrievalByUsername(self::BAD_USERNAME), User::class);
    }

    /**
     * Test retrieving a user with multiple retrieval fields (covers line 92).
     * This tests the else branch in filterUsers() when there are multiple fields.
     */
    public function testRetrieveUserWithMultipleFields(): void
    {
        $this->store->create($this->user);

        // Use RetrievalByIdAndUsername which provides both id and username fields
        $retrieval = new RetrievalByIdAndUsername('test', self::USERNAME);

        $user = $this->store->retrieve($retrieval, User::class);

        self::assertTrue($this->hasRetrieveUser());
        self::assertNotNull($user);
        self::assertSame('test', $user->id);
        self::assertSame(self::USERNAME, $user->username);
    }

    /**
     * Test retrieving with multiple fields where one field doesn't match.
     * This tests the else branch in filterUsers() returning false.
     */
    public function testRetrieveUserWithMultipleFieldsNoMatch(): void
    {
        $this->store->create($this->user);

        // Use correct id but wrong username - should not match
        $retrieval = new RetrievalByIdAndUsername('test', 'wrong_username');

        self::assertFalse($this->store->hasRetrievable($retrieval, User::class));
    }

    public function testRetrieveReturnsACopy(): void
    {
        $store = new InMemoryStore([$this->oneTimeCodeUser('stored')]);

        $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class)
            ->updateProperties([UserField::ONE_TIME_CODE => 'changed']);

        self::assertSame(
            'stored',
            $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class)->getOneTimeCodeValue()
        );
    }

    public function testAnUpdateOfAnEarlierReadDoesNotRestoreAConsumedCode(): void
    {
        $retrieval = new RetrievalById('test');
        $store     = new InMemoryStore([$this->oneTimeCodeUser(null)]);
        $store->storeOneTimeCode($this->oneTimeCodeUser(null), 'stored', 2000);

        $earlier = $store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertTrue($store->consumeOneTimeCode($store->retrieve($retrieval, OneTimeCodeAttemptUser::class)));

        $earlier->updateProperties([UserField::RESET_TOKEN => 'token']);
        $store->update($earlier);

        $stored = $store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertSame('', $stored->getOneTimeCodeValue());
        self::assertSame('token', $stored->asStorableArray()[UserField::RESET_TOKEN]);
    }

    public function testAnUpdateStoresAValueThatChangesBack(): void
    {
        $retrieval = new RetrievalById('test');
        $store     = new InMemoryStore([$this->oneTimeCodeUser(null)]);

        foreach (['token', null] as $token) {
            $user = $store->retrieve($retrieval, OneTimeCodeAttemptUser::class);
            $user->updateProperties([UserField::RESET_TOKEN => $token]);
            $store->update($user);
        }

        self::assertNull(
            $store->retrieve($retrieval, OneTimeCodeAttemptUser::class)->asStorableArray()[UserField::RESET_TOKEN]
        );
    }

    public function testStoreOneTimeCodeWritesEveryValue(): void
    {
        $user  = $this->oneTimeCodeUser(null);
        $store = new InMemoryStore([$this->oneTimeCodeUser('previous')]);

        $store->storeOneTimeCode($user, 'stored', 2000);

        $stored = $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class);

        self::assertSame('stored', $stored->getOneTimeCodeValue());
        self::assertSame(2000, $stored->getOneTimeCodeExpirationValue());
        self::assertSame(0, $stored->getCodeAttemptsValue());
        self::assertSame([], $user->asStorableChangedArray());
    }

    public function testStoreOneTimeCodeThrowsForAUserThatIsNotStored(): void
    {
        $this->expectException(AuthInvalidRetrievableUserException::class);
        $this->expectExceptionMessage('A user could not be retrieved with the given criteria');

        $this->store->storeOneTimeCode($this->oneTimeCodeUser(null), 'stored', 2000);
    }

    public function testAddCodeAttemptSucceedsForOneOfTwoReaders(): void
    {
        $first  = $this->oneTimeCodeUser('stored');
        $second = $this->oneTimeCodeUser('stored');
        $store  = new InMemoryStore([$this->oneTimeCodeUser('stored')]);

        self::assertTrue($store->addCodeAttempt($first));
        self::assertFalse($store->addCodeAttempt($second));

        self::assertSame([], $first->asStorableChangedArray());
        self::assertSame(
            2,
            $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class)->getCodeAttemptsValue()
        );
    }

    public function testAddCodeAttemptDoesNotCountOnANewerCode(): void
    {
        $store = new InMemoryStore([$this->oneTimeCodeUser('newer')]);

        self::assertFalse($store->addCodeAttempt($this->oneTimeCodeUser('stored')));
    }

    public function testConsumeOneTimeCodeClearsTheStoredCode(): void
    {
        $user  = $this->oneTimeCodeUser('stored');
        $store = new InMemoryStore([clone $user]);

        self::assertTrue($store->consumeOneTimeCode($user));

        $stored = $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class);

        self::assertSame('', $stored->getOneTimeCodeValue());
        self::assertSame(0, $stored->getOneTimeCodeExpirationValue());
        self::assertSame(0, $stored->getCodeAttemptsValue());
        self::assertSame([], $user->asStorableChangedArray());
    }

    public function testConsumeOneTimeCodeSucceedsForOneOfTwoReaders(): void
    {
        $first  = $this->oneTimeCodeUser('stored');
        $second = $this->oneTimeCodeUser('stored');
        $store  = new InMemoryStore([$this->oneTimeCodeUser('stored')]);

        self::assertTrue($store->consumeOneTimeCode($first));
        self::assertFalse($store->consumeOneTimeCode($second));
    }

    public function testConsumeOneTimeCodeKeepsANewerCode(): void
    {
        $store = new InMemoryStore([$this->oneTimeCodeUser('newer')]);

        self::assertFalse($store->consumeOneTimeCode($this->oneTimeCodeUser('stored')));
        self::assertSame(
            'newer',
            $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class)->getOneTimeCodeValue()
        );
    }

    public function testConsumeOneTimeCodeFailsForAUserThatIsNotStored(): void
    {
        self::assertFalse($this->store->consumeOneTimeCode($this->oneTimeCodeUser('stored')));
    }

    public function testConsumeOneTimeCodeFailsWithNoStoredCode(): void
    {
        $store = new InMemoryStore([$this->oneTimeCodeUser(null)]);

        self::assertFalse($store->consumeOneTimeCode($this->oneTimeCodeUser(null)));
    }

    /**
     * @param Closure(InMemoryStore<OneTimeCodeAttemptUser>, OneTimeCodeAttemptUser): mixed $operation
     */
    #[DataProvider('provideCodeOperations')]
    public function testACodeOperationWritesOnlyToTheUserThatItNames(
        Closure $operation,
        string $code,
        int $expiration,
        int $attempts
    ): void {
        // The users differ only by id, and the other user is first, so an operation that ignores the id fails
        $store = new InMemoryStore([
            $this->oneTimeCodeUser('stored', 'other'),
            $this->oneTimeCodeUser('stored'),
        ]);

        $operation($store, $this->oneTimeCodeUser('stored'));

        $other = $store->retrieve(new RetrievalById('other'), OneTimeCodeAttemptUser::class);
        $named = $store->retrieve(new RetrievalById('test'), OneTimeCodeAttemptUser::class);

        self::assertSame('stored', $other->getOneTimeCodeValue());
        self::assertSame(1000, $other->getOneTimeCodeExpirationValue());
        self::assertSame(1, $other->getCodeAttemptsValue());

        self::assertSame($code, $named->getOneTimeCodeValue());
        self::assertSame($expiration, $named->getOneTimeCodeExpirationValue());
        self::assertSame($attempts, $named->getCodeAttemptsValue());
    }

    /**
     * Retrieve an existing user.
     */
    protected function retrieveUser(): UserContract
    {
        return $this->store->retrieve($this->getAuthenticationRetrieval(), User::class);
    }

    /**
     * Determine if a user is retrievable.
     */
    protected function hasRetrieveUser(): bool
    {
        return $this->store->hasRetrievable($this->getAuthenticationRetrieval(), User::class);
    }

    /**
     * Get a successful AuthenticationRetrieval object.
     */
    protected function getAuthenticationRetrieval(): RetrievalByUsername
    {
        return new RetrievalByUsername(self::USERNAME);
    }

    /**
     * @param non-empty-string|null $code The stored one-time code
     * @param non-empty-string      $id   The user's id
     */
    protected function oneTimeCodeUser(string|null $code, string $id = 'test'): OneTimeCodeAttemptUser
    {
        return OneTimeCodeAttemptUser::fromArray([
            'id'                                => $id,
            UserField::USERNAME                 => self::USERNAME,
            UserField::ONE_TIME_CODE            => $code,
            UserField::ONE_TIME_CODE_EXPIRATION => $code === null ? null : 1000,
            UserField::CODE_ATTEMPTS            => 1,
        ]);
    }
}
