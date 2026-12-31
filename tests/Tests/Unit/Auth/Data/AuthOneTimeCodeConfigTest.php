<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Data;

use Valkyrja\Auth\Data\AuthOneTimeCodeConfig;
use Valkyrja\Auth\Data\Contract\AuthOneTimeCodeConfigContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class AuthOneTimeCodeConfigTest extends TestCase
{
    public function testImplementsContract(): void
    {
        self::assertInstanceOf(AuthOneTimeCodeConfigContract::class, new AuthOneTimeCodeConfig());
    }

    public function testDefaults(): void
    {
        $config = new AuthOneTimeCodeConfig();

        self::assertSame(8, $config->oneTimeCodeLength);
        self::assertSame(600, $config->oneTimeCodeSecondsToLive);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new AuthOneTimeCodeConfig(oneTimeCodeLength: 12, oneTimeCodeSecondsToLive: 30);

        self::assertSame(12, $config->oneTimeCodeLength);
        self::assertSame(30, $config->oneTimeCodeSecondsToLive);
    }
}
