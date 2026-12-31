<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Auth;

use Override;
use PDO;
use Valkyrja\Auth\Authenticator\SessionAuthenticator;
use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Data\Attempt\AuthenticationAttempt;
use Valkyrja\Auth\Data\Attempt\GenerateOneTimeCodeAttempt;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Auth\Hasher\PhpPasswordHasher;
use Valkyrja\Auth\Store\OrmStore;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidAuthenticationException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\Manager\SqliteManager;
use Valkyrja\Orm\Provider\OrmServiceProvider;
use Valkyrja\Orm\Registry\Contract\EntityMetadataRegistryContract;
use Valkyrja\Orm\Registry\EntityMetadataRegistry;
use Valkyrja\Session\Manager\NullSession;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the one-time codes against a database.
 */
final class OneTimeCodeTest extends TestCase
{
    private PDO $pdo;

    private OrmStore $store;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = new PDO('sqlite::memory:', options: [
            PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->pdo->exec(
            'CREATE TABLE users (id TEXT PRIMARY KEY, username TEXT, password TEXT, reset_token TEXT,'
            . ' one_time_code TEXT, one_time_code_expiration INTEGER,'
            . ' code_attempts INTEGER NOT NULL DEFAULT 0)'
        );
        $this->pdo->exec("INSERT INTO users (id, username, password) VALUES ('user-1', 'alice', 'hash')");
        $this->pdo->exec("INSERT INTO users (id, username, password) VALUES ('user-2', 'bob', 'hash')");

        $container = new Container();
        $container->setSingleton(EntityMetadataRegistryContract::class, new EntityMetadataRegistry());
        OrmServiceProvider::publishRepository($container);

        $this->store = new OrmStore(new SqliteManager($this->pdo, $container));
    }

    public function testCodeAuthenticatesOneTime(): void
    {
        $code      = $this->generate('alice');
        $otherCode = $this->generate('bob');

        self::assertStringNotContainsString($code, (string) $this->storedCode('user-1'));
        self::assertSame('user-1', $this->authenticate('alice', $code)->getIdValue());
        self::assertNull($this->storedCode('user-1'));

        // The other user keeps the code
        self::assertSame('user-2', $this->authenticate('bob', $otherCode)->getIdValue());

        $this->expectException(AuthInvalidAuthenticationException::class);
        $this->expectExceptionMessage('Incorrect one-time code');

        $this->authenticate('alice', $code);
    }

    public function testOneOfTwoReadersConsumesTheCode(): void
    {
        $this->generate('alice');

        $retrieval = new RetrievalByUsername('alice');
        $first     = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);
        $second    = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertTrue($this->store->consumeOneTimeCode($first));
        self::assertFalse($this->store->consumeOneTimeCode($second));
    }

    public function testAnUpdateOfTheAuthenticatedUserKeepsANewerCode(): void
    {
        $user = $this->authenticate('alice', $this->generate('alice'));
        $code = $this->generate('alice');

        $user->updateProperties([UserField::RESET_TOKEN => 'token']);
        $this->store->update($user);

        self::assertSame('user-1', $this->authenticate('alice', $code)->getIdValue());
    }

    public function testAReaderOfThePreviousCodeDoesNotConsumeTheNewCode(): void
    {
        $this->generate('alice');

        $user = $this->store->retrieve(new RetrievalByUsername('alice'), OneTimeCodeAttemptUser::class);
        $code = $this->generate('alice');

        self::assertFalse($this->store->consumeOneTimeCode($user));
        self::assertSame('user-1', $this->authenticate('alice', $code)->getIdValue());
    }

    public function testParallelAttemptsDoNotPassTheLimit(): void
    {
        $this->generate('alice');

        $retrieval = new RetrievalByUsername('alice');
        $first     = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);
        $second    = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertTrue($this->store->addCodeAttempt($first));
        self::assertFalse($this->store->addCodeAttempt($second));
        self::assertSame(
            1,
            $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class)->getCodeAttemptsValue()
        );
    }

    public function testANewCodeResetsTheAttemptsThatAStaleReadDoesNotShow(): void
    {
        $this->generate('alice');

        $retrieval = new RetrievalByUsername('alice');
        $stale     = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);
        $other     = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertTrue($this->store->addCodeAttempt($other));
        self::assertSame(0, $stale->getCodeAttemptsValue());

        // The stale user already has this expiration and no attempts, and the store must write both
        $this->store->consumeOneTimeCode($other);
        $this->store->storeOneTimeCode($stale, 'stored', $stale->getOneTimeCodeExpirationValue());

        $stored = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertSame('stored', $stored->getOneTimeCodeValue());
        self::assertSame($stale->getOneTimeCodeExpirationValue(), $stored->getOneTimeCodeExpirationValue());
        self::assertSame(0, $stored->getCodeAttemptsValue());
    }

    public function testANewCodeRemovesTheAttemptsOnThePreviousCode(): void
    {
        $this->generate('alice');

        $retrieval = new RetrievalByUsername('alice');
        $stale     = $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class);

        self::assertTrue($this->store->addCodeAttempt(
            $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class)
        ));

        $this->store->storeOneTimeCode($stale, 'stored', 1000);

        self::assertSame(
            0,
            $this->store->retrieve($retrieval, OneTimeCodeAttemptUser::class)->getCodeAttemptsValue()
        );
    }

    public function testWrongCodesReachTheLimitUntilANewCode(): void
    {
        $code = $this->generate('alice');

        foreach (['wrong', 'wrong', 'wrong', $code] as $attempt) {
            try {
                $this->authenticate('alice', $attempt);

                self::fail('The attempt must fail');
            } catch (AuthInvalidAuthenticationException $exception) {
                self::assertSame('Incorrect one-time code', $exception->getMessage());
            }
        }

        self::assertSame('user-1', $this->authenticate('alice', $this->generate('alice'))->getIdValue());
    }

    /**
     * @param non-empty-string $username The username
     */
    private function generate(string $username): string
    {
        return $this->authenticator()->generateOneTimeCode(
            new GenerateOneTimeCodeAttempt(new RetrievalByUsername($username))
        );
    }

    /**
     * @param non-empty-string $username The username
     */
    private function authenticate(string $username, string $code): OneTimeCodeAttemptUser
    {
        $user = $this->authenticator()->authenticate(
            new AuthenticationAttempt(new RetrievalByUsername($username), code: $code)
        );

        self::assertInstanceOf(OneTimeCodeAttemptUser::class, $user);

        return $user;
    }

    private function storedCode(string $id): mixed
    {
        $statement = $this->pdo->prepare('SELECT one_time_code FROM users WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetchColumn();
    }

    private function authenticator(): SessionAuthenticator
    {
        return new SessionAuthenticator(
            session: new NullSession(),
            store: $this->store,
            hasher: new PhpPasswordHasher(),
            entity: OneTimeCodeAttemptUser::class,
        );
    }
}
