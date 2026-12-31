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

use Override;
use Valkyrja\Auth\Constant\UserField;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;
use Valkyrja\Auth\Throwable\Exception\AuthUnexpectedCodeAttemptsValueException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class OneTimeCodeAttemptUserMethodsTest extends TestCase
{
    public function testTheLimitAndTheField(): void
    {
        self::assertSame(3, OneTimeCodeAttemptUser::getCodeAttemptsLimit());
        self::assertSame(UserField::CODE_ATTEMPTS, OneTimeCodeAttemptUser::getCodeAttemptsField());
    }

    public function testTheAttemptsValue(): void
    {
        self::assertSame(0, new OneTimeCodeAttemptUser()->getCodeAttemptsValue());
        self::assertSame(
            2,
            OneTimeCodeAttemptUser::fromArray([UserField::CODE_ATTEMPTS => 2])->getCodeAttemptsValue()
        );
    }

    public function testAnAttemptsValueThatIsNotAnIntegerThrows(): void
    {
        $user = new class extends OneTimeCodeAttemptUser {
            #[Override]
            public static function getCodeAttemptsField(): string
            {
                return UserField::USERNAME;
            }
        };
        $user->updateProperties([UserField::USERNAME => 'alice']);

        $this->expectException(AuthUnexpectedCodeAttemptsValueException::class);
        $this->expectExceptionMessage('Code attempts field value should be an integer');

        $user->getCodeAttemptsValue();
    }
}
