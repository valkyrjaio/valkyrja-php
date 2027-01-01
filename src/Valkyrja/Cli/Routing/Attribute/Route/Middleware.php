<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Routing\Attribute\Route;

use Attribute;
use Valkyrja\Cli\Middleware\Contract\ProcessExitingMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Middleware
{
    /**
     * @param class-string<RouteDispatchedMiddlewareContract|RouteMatchedMiddlewareContract|ThrowableCaughtMiddlewareContract|ProcessExitingMiddlewareContract> $name
     */
    public function __construct(
        public string $name
    ) {
    }
}
