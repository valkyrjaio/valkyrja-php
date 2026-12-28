<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Entity\Trait;

use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class OneTimeCodeUserMethodsTest extends TestCase
{
    public function testFields(): void
    {
        self::assertSame(UserField::ONE_TIME_CODE, OneTimeCodeAttemptUser::getOneTimeCodeField());
        self::assertSame(UserField::ONE_TIME_CODE_EXPIRATION, OneTimeCodeAttemptUser::getOneTimeCodeExpirationField());
    }

    public function testValuesWithNoStoredCode(): void
    {
        $user = new OneTimeCodeAttemptUser();

        self::assertSame('', $user->getOneTimeCodeValue());
        self::assertSame(0, $user->getOneTimeCodeExpirationValue());
    }

    public function testValuesWithAStoredCode(): void
    {
        $user = OneTimeCodeAttemptUser::fromArray([
            UserField::ONE_TIME_CODE            => 'stored',
            UserField::ONE_TIME_CODE_EXPIRATION => 1000,
        ]);

        self::assertSame('stored', $user->getOneTimeCodeValue());
        self::assertSame(1000, $user->getOneTimeCodeExpirationValue());
    }
}
