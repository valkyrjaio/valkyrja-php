<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Entity;

use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Entity\LockableUser;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function property_exists;

/**
 * Test the LockableUser entity class.
 */
final class LockableUserTest extends TestCase
{
    protected const string USER_ID  = 'user-123';
    protected const string USERNAME = 'testuser';

    public function testGetMaxLoginAttempts(): void
    {
        self::assertSame(3, LockableUser::getMaxLoginAttempts());
    }

    public function testGetLoginAttemptsField(): void
    {
        self::assertSame(UserField::LOGIN_ATTEMPTS, LockableUser::getLoginAttemptsField());
    }

    public function testGetIsLockedField(): void
    {
        self::assertSame(UserField::IS_LOCKED, LockableUser::getIsLockedField());
    }

    public function testLoginAttemptsDefaultsToZero(): void
    {
        $user           = new LockableUser();
        $user->id       = self::USER_ID;
        $user->username = self::USERNAME;

        self::assertSame(0, $user->login_attempts);
    }

    public function testLoginAttemptsCanBeIncremented(): void
    {
        $user           = new LockableUser();
        $user->id       = self::USER_ID;
        $user->username = self::USERNAME;

        $user->login_attempts = 1;
        self::assertSame(1, $user->login_attempts);

        $user->login_attempts = 2;
        self::assertSame(2, $user->login_attempts);
    }

    public function testLockedFieldDefaultsToFalse(): void
    {
        $user           = new LockableUser();
        $user->id       = self::USER_ID;
        $user->username = self::USERNAME;

        self::assertFalse($user->is_locked);
    }

    public function testLockedFieldCanBeSetToTrue(): void
    {
        $user            = new LockableUser();
        $user->id        = self::USER_ID;
        $user->username  = self::USERNAME;
        $user->is_locked = true;

        self::assertTrue($user->is_locked);
    }

    public function testEachNamedFieldIsADeclaredProperty(): void
    {
        self::assertTrue(property_exists(LockableUser::class, LockableUser::getLoginAttemptsField()));
        self::assertTrue(property_exists(LockableUser::class, LockableUser::getIsLockedField()));
    }

    public function testInheritsUserMethods(): void
    {
        self::assertSame(UserField::USERNAME, LockableUser::getUsernameField());
        self::assertSame(UserField::PASSWORD, LockableUser::getPasswordField());
        self::assertSame(UserField::RESET_TOKEN, LockableUser::getResetTokenField());
    }
}
