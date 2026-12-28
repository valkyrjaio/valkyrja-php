<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Data;

use Valkyrja\Auth\Data\Contract\AuthOneTimeCodeConfigContract;

class AuthOneTimeCodeConfig implements AuthOneTimeCodeConfigContract
{
    /**
     * @param int $oneTimeCodeLength        The number of characters in a one-time code
     * @param int $oneTimeCodeSecondsToLive The number of seconds until a one-time code expires
     */
    public function __construct(
        public readonly int $oneTimeCodeLength = 8,
        public readonly int $oneTimeCodeSecondsToLive = 600,
    ) {
    }
}
