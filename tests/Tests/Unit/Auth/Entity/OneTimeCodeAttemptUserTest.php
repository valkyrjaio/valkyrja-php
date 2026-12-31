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
use Valkyrja\Auth\Entity\Contract\OneTimeCodeAttemptUserContract;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the OneTimeCodeAttemptUser entity class.
 */
final class OneTimeCodeAttemptUserTest extends TestCase
{
    public function testImplementsContract(): void
    {
        self::assertInstanceOf(OneTimeCodeAttemptUserContract::class, new OneTimeCodeAttemptUser());
    }

    public function testTheStoredCodeIsStorableButNotExposed(): void
    {
        $user = OneTimeCodeAttemptUser::fromArray([
            'id'                                => 'user-123',
            UserField::USERNAME                 => 'testuser',
            UserField::ONE_TIME_CODE            => 'stored',
            UserField::ONE_TIME_CODE_EXPIRATION => 1000,
            UserField::CODE_ATTEMPTS            => 2,
        ]);

        self::assertSame('stored', $user->asStorableArray()[UserField::ONE_TIME_CODE]);
        self::assertSame(1000, $user->asStorableArray()[UserField::ONE_TIME_CODE_EXPIRATION]);
        self::assertSame(2, $user->asStorableArray()[UserField::CODE_ATTEMPTS]);
        self::assertArrayNotHasKey(UserField::ONE_TIME_CODE, $user->asArray());
        self::assertArrayNotHasKey(UserField::CODE_ATTEMPTS, $user->asArray());
        self::assertArrayNotHasKey(UserField::ONE_TIME_CODE_EXPIRATION, $user->jsonSerialize());
    }
}
