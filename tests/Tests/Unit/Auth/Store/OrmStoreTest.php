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

use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Data\Retrieval\RetrievalById;
use Valkyrja\Auth\Data\Retrieval\RetrievalByIdAndUsername;
use Valkyrja\Auth\Data\Retrieval\RetrievalByUsername;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Auth\Entity\User;
use Valkyrja\Auth\Store\OrmStore;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidRetrievableUserException;
use Valkyrja\Orm\Data\Value;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\Orm\QueryBuilder\Factory\SqlQueryBuilderFactory;
use Valkyrja\Orm\Repository\Contract\RepositoryContract;
use Valkyrja\Orm\Statement\Contract\StatementContract;
use Valkyrja\Orm\Throwable\Exception\OrmExecuteException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function password_hash;

use const PASSWORD_DEFAULT;

/**
 * Test the OrmStore class.
 */
final class OrmStoreTest extends TestCase
{
    protected const string USER_ID   = 'user-123';
    protected const string USERNAME  = 'testuser';
    protected const string PASSWORD  = 'SecureP@ssw0rd!';

    protected ManagerContract&MockObject $orm;
    protected RepositoryContract&MockObject $repository;
    protected OrmStore $store;
    protected User $user;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(RepositoryContract::class);
        $this->orm        = $this->createMock(ManagerContract::class);

        $this->store = new OrmStore($this->orm);

        $this->user           = new User();
        $this->user->id       = self::USER_ID;
        $this->user->username = self::USERNAME;
        $this->user->password = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
    }

    public function testRetrieveByIdCallsRepositoryFindBy(): void
    {
        $retrieval = new RetrievalById(self::USER_ID);

        $this->orm->expects($this->exactly(2))
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->exactly(2))
            ->method('findBy')
            ->willReturn($this->user);

        self::assertTrue($this->store->hasRetrievable($retrieval, User::class));

        $result = $this->store->retrieve($retrieval, User::class);

        self::assertSame($this->user, $result);
    }

    public function testRetrieveByUsernameCallsRepositoryFindBy(): void
    {
        $retrieval = new RetrievalByUsername(self::USERNAME);

        $this->orm->expects($this->exactly(2))
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->exactly(2))
            ->method('findBy')
            ->willReturn($this->user);

        self::assertTrue($this->store->hasRetrievable($retrieval, User::class));

        $result = $this->store->retrieve($retrieval, User::class);

        self::assertSame($this->user, $result);
    }

    public function testRetrieveByIdAndUsernameCallsRepositoryFindByWithMultipleWhere(): void
    {
        $retrieval = new RetrievalByIdAndUsername(self::USER_ID, self::USERNAME);

        $this->orm->expects($this->exactly(2))
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->exactly(2))
            ->method('findBy')
            ->willReturn($this->user);

        self::assertTrue($this->store->hasRetrievable($retrieval, User::class));

        $result = $this->store->retrieve($retrieval, User::class);

        self::assertSame($this->user, $result);
    }

    public function testRetrieveThrowsWhenUserNotFound(): void
    {
        $this->expectException(AuthInvalidRetrievableUserException::class);
        $this->expectExceptionMessage('A user could not be retrieved with the given criteria');

        $retrieval = new RetrievalById('non-existent-id');

        $this->orm->expects($this->exactly(2))
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->exactly(2))
            ->method('findBy')
            ->willReturn(null);

        self::assertFalse($this->store->hasRetrievable($retrieval, User::class));

        $this->store->retrieve($retrieval, User::class);
    }

    public function testCreateCallsRepositoryCreate(): void
    {
        $this->orm->expects($this->once())
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->once())
            ->method('create')
            ->with($this->user);

        $this->store->create($this->user);
    }

    public function testUpdateCallsRepositoryUpdate(): void
    {
        $this->orm->expects($this->once())
            ->method('createRepository')
            ->with(User::class)
            ->willReturn($this->repository);

        $this->repository->expects($this->once())
            ->method('update')
            ->with($this->user);

        $this->store->update($this->user);
    }

    public function testConsumeOneTimeCodeUpdatesTheRowThatStillHoldsTheCode(): void
    {
        $user = $this->oneTimeCodeUser('stored');

        $statement = $this->createMock(StatementContract::class);
        $bound     = [];

        $statement->expects($this->exactly(5))
            ->method('bindValue')
            ->willReturnCallback(static function (Value $value) use (&$bound): bool {
                $bound[] = [(string) $value, $value->value];

                return true;
            });
        $statement->expects($this->once())->method('execute')->willReturn(true);
        $statement->expects($this->once())->method('getRowCount')->willReturn(1);

        $this->repository->expects($this->never())->method(self::anything());
        $this->orm->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn(new SqlQueryBuilderFactory());
        $this->orm->expects($this->once())
            ->method('prepare')
            ->with(
                'UPDATE users SET one_time_code = :one_time_code, one_time_code_expiration = :one_time_code_expiration, code_attempts = :code_attempts'
                . ' WHERE id = :id AND one_time_code IN (:one_time_code0)'
            )
            ->willReturn($statement);

        self::assertTrue($this->store->consumeOneTimeCode($user));
        self::assertSame(
            [
                [':id', self::USER_ID],
                ['(:one_time_code0)', ['stored']],
                [':one_time_code', null],
                [':one_time_code_expiration', null],
                [':code_attempts', 0],
            ],
            $bound
        );
        self::assertSame('', $user->getOneTimeCodeValue());
        self::assertSame(0, $user->getOneTimeCodeExpirationValue());
        self::assertSame(0, $user->getCodeAttemptsValue());
    }

    public function testAddCodeAttemptUpdatesTheRowThatStillHoldsTheCodeAndTheAttempts(): void
    {
        $user = $this->oneTimeCodeUser('stored');

        $statement = $this->createMock(StatementContract::class);
        $bound     = [];

        $statement->expects($this->exactly(4))
            ->method('bindValue')
            ->willReturnCallback(static function (Value $value) use (&$bound): bool {
                $bound[] = [(string) $value, $value->value];

                return true;
            });
        $statement->expects($this->once())->method('execute')->willReturn(true);
        $statement->expects($this->once())->method('getRowCount')->willReturn(1);

        $this->repository->expects($this->never())->method(self::anything());
        $this->orm->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn(new SqlQueryBuilderFactory());
        $this->orm->expects($this->once())
            ->method('prepare')
            ->with(
                'UPDATE users SET code_attempts = :code_attempts'
                . ' WHERE id = :id AND one_time_code IN (:one_time_code0) AND code_attempts IN (:code_attempts0)'
            )
            ->willReturn($statement);

        self::assertTrue($this->store->addCodeAttempt($user));
        self::assertSame(
            [
                [':id', self::USER_ID],
                ['(:one_time_code0)', ['stored']],
                ['(:code_attempts0)', [1]],
                [':code_attempts', 2],
            ],
            $bound
        );
        self::assertSame(2, $user->getCodeAttemptsValue());
    }

    public function testStoreOneTimeCodeWritesEveryValue(): void
    {
        $user = $this->oneTimeCodeUser(null);

        $statement = $this->createMock(StatementContract::class);
        $bound     = [];

        $statement->expects($this->exactly(4))
            ->method('bindValue')
            ->willReturnCallback(static function (Value $value) use (&$bound): bool {
                $bound[] = [(string) $value, $value->value];

                return true;
            });
        $statement->expects($this->once())->method('execute')->willReturn(true);
        $statement->expects($this->once())->method('getRowCount')->willReturn(1);

        $this->repository->expects($this->never())->method(self::anything());
        $this->orm->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn(new SqlQueryBuilderFactory());
        $this->orm->expects($this->once())
            ->method('prepare')
            ->with(
                'UPDATE users SET one_time_code = :one_time_code, one_time_code_expiration = :one_time_code_expiration,'
                . ' code_attempts = :code_attempts WHERE id = :id'
            )
            ->willReturn($statement);

        $this->store->storeOneTimeCode($user, 'stored', 2000);

        self::assertSame(
            [
                [':id', self::USER_ID],
                [':one_time_code', 'stored'],
                [':one_time_code_expiration', 2000],
                [':code_attempts', 0],
            ],
            $bound
        );
        self::assertSame('stored', $user->getOneTimeCodeValue());
        self::assertSame(2000, $user->getOneTimeCodeExpirationValue());
        self::assertSame(0, $user->getCodeAttemptsValue());
    }

    public function testStoreOneTimeCodeThrowsWhenNoRowHoldsTheUser(): void
    {
        $statement = self::createStub(StatementContract::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('getRowCount')->willReturn(0);

        $this->expectStatement($statement);

        $this->expectException(AuthInvalidRetrievableUserException::class);
        $this->expectExceptionMessage('A user could not be retrieved with the given criteria');

        $this->store->storeOneTimeCode($this->oneTimeCodeUser(null), 'stored', 1000);
    }

    public function testAddCodeAttemptFailsWhenNoRowMatches(): void
    {
        $user = $this->oneTimeCodeUser('stored');

        $statement = self::createStub(StatementContract::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('getRowCount')->willReturn(0);

        $this->expectStatement($statement);

        self::assertFalse($this->store->addCodeAttempt($user));
        self::assertSame(1, $user->getCodeAttemptsValue());
    }

    public function testConsumeOneTimeCodeFailsWhenNoRowHoldsTheCode(): void
    {
        $user = $this->oneTimeCodeUser('stored');

        $statement = self::createStub(StatementContract::class);
        $statement->method('execute')->willReturn(true);
        $statement->method('getRowCount')->willReturn(0);

        $this->expectStatement($statement);

        self::assertFalse($this->store->consumeOneTimeCode($user));
        self::assertSame('stored', $user->getOneTimeCodeValue());
    }

    public function testConsumeOneTimeCodeFailsWithNoStoredCode(): void
    {
        $this->repository->expects($this->never())->method(self::anything());
        $this->orm->expects($this->never())->method(self::anything());

        self::assertFalse($this->store->consumeOneTimeCode($this->oneTimeCodeUser(null)));
    }

    public function testConsumeOneTimeCodeThrowsTheStatementError(): void
    {
        $statement = self::createStub(StatementContract::class);
        $statement->method('execute')->willReturn(false);
        $statement->method('hasError')->willReturn(true);
        $statement->method('getErrorMessage')->willReturn('The row is locked');

        $this->expectStatement($statement);

        $this->expectException(OrmExecuteException::class);
        $this->expectExceptionMessage('The row is locked');

        $this->store->consumeOneTimeCode($this->oneTimeCodeUser('stored'));
    }

    public function testConsumeOneTimeCodeThrowsWhenTheStatementHasNoError(): void
    {
        $statement = self::createStub(StatementContract::class);
        $statement->method('execute')->willReturn(false);
        $statement->method('hasError')->willReturn(false);

        $this->expectStatement($statement);

        $this->expectException(OrmExecuteException::class);
        $this->expectExceptionMessage('Statement execution has failed');

        $this->store->consumeOneTimeCode($this->oneTimeCodeUser('stored'));
    }

    protected function expectStatement(StatementContract $statement): void
    {
        $this->repository->expects($this->never())->method(self::anything());
        $this->orm->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn(new SqlQueryBuilderFactory());
        $this->orm->expects($this->once())
            ->method('prepare')
            ->willReturn($statement);
    }

    /**
     * @param non-empty-string|null $code The stored one-time code
     */
    protected function oneTimeCodeUser(string|null $code): OneTimeCodeAttemptUser
    {
        return OneTimeCodeAttemptUser::fromArray([
            'id'                                => self::USER_ID,
            UserField::USERNAME                 => self::USERNAME,
            UserField::ONE_TIME_CODE            => $code,
            UserField::ONE_TIME_CODE_EXPIRATION => $code === null ? null : 1000,
            UserField::CODE_ATTEMPTS            => 1,
        ]);
    }
}
