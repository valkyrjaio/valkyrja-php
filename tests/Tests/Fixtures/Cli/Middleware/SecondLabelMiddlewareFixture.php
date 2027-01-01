<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Middleware;

use Valkyrja\Cli\Middleware\Contract\InputReceivedMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ProcessExitingMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract;
use Valkyrja\Tests\Fixtures\Cli\Middleware\Trait\LabelMiddlewareTrait;

/**
 * A middleware for every stage that records the label `second` and calls the next middleware.
 */
final class SecondLabelMiddlewareFixture implements InputReceivedMiddlewareContract, ProcessExitingMiddlewareContract, RouteDispatchedMiddlewareContract, RouteMatchedMiddlewareContract, RouteNotMatchedMiddlewareContract, ThrowableCaughtMiddlewareContract
{
    use LabelMiddlewareTrait;

    public const string LABEL = 'second';
}
