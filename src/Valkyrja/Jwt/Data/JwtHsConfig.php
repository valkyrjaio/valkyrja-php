<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Jwt\Data;

use SensitiveParameter;
use Valkyrja\Jwt\Data\Contract\JwtHsConfigContract;

class JwtHsConfig implements JwtHsConfigContract
{
    /**
     * @param non-empty-string $hsKey The shared key that signs and verifies a token
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly string $hsKey = 'key',
    ) {
    }
}
