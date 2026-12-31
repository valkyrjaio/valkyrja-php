<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Auth\Entity;

use Override;
use Valkyrja\Auth\Entity\OneTimeCodeAttemptUser;

/**
 * A user whose one-time code allows no attempt.
 */
final class OneTimeCodeNegativeLimitUserFixture extends OneTimeCodeAttemptUser
{
    /**
     * @inheritDoc
     */
    #[Override]
    public static function getCodeAttemptsLimit(): int
    {
        return -1;
    }
}
