<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Data\Contract;

interface AuthOneTimeCodeConfigContract
{
    /** @var int The number of characters in a one-time code */
    public int $oneTimeCodeLength {
        get;
    }

    /** @var int The number of seconds until a one-time code expires */
    public int $oneTimeCodeSecondsToLive {
        get;
    }
}
