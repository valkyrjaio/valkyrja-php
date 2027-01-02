<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Crypt\Data\Contract;

interface CryptSodiumConfigContract
{
    /** @var string The key, or an empty string when no key is set */
    public string $sodiumKey {
        get;
    }
}
