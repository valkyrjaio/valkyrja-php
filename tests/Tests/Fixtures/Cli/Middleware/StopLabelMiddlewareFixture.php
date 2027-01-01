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

use Throwable;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Middleware\Contract\InputReceivedMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ProcessExitingMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;

/**
 * A middleware for every stage that records the label `stop` and does not call the next middleware.
 */
final class StopLabelMiddlewareFixture implements InputReceivedMiddlewareContract, ProcessExitingMiddlewareContract, RouteDispatchedMiddlewareContract, RouteMatchedMiddlewareContract, RouteNotMatchedMiddlewareContract, ThrowableCaughtMiddlewareContract
{
    public const string LABEL = 'stop';

    public function inputReceived(InputContract $input, InputReceivedHandlerContract $handler): InputContract|OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $input;
    }

    public function routeMatched(InputContract $input, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $route;
    }

    public function routeNotMatched(InputContract $input, OutputContract $output, RouteNotMatchedHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $output;
    }

    public function routeDispatched(InputContract $input, OutputContract $output, RouteContract $route, RouteDispatchedHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $output;
    }

    public function throwableCaught(InputContract $input, OutputContract $output, Throwable $throwable, ThrowableCaughtHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $output;
    }

    public function processExiting(InputContract $input, OutputContract $output, ProcessExitingHandlerContract $handler): void
    {
        LabelMiddlewareLogFixture::record(self::LABEL);
    }
}
