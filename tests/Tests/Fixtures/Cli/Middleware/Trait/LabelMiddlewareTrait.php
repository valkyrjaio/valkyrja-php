<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Middleware\Trait;

use Throwable;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Tests\Fixtures\Cli\Middleware\LabelMiddlewareLogFixture;

/**
 * Logs the label of a CLI middleware at each stage it handles, then passes to the next handler.
 */
trait LabelMiddlewareTrait
{
    /**
     * Record the label, then call the next middleware.
     */
    public function inputReceived(InputContract $input, InputReceivedHandlerContract $handler): InputContract|OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $handler->inputReceived($input);
    }

    /**
     * Record the label, then call the next middleware.
     */
    public function routeMatched(InputContract $input, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $handler->routeMatched($input, $route);
    }

    /**
     * Record the label, then call the next middleware.
     */
    public function routeNotMatched(InputContract $input, OutputContract $output, RouteNotMatchedHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $handler->routeNotMatched($input, $output);
    }

    /**
     * Record the label, then call the next middleware.
     */
    public function routeDispatched(InputContract $input, OutputContract $output, RouteContract $route, RouteDispatchedHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $handler->routeDispatched($input, $output, $route);
    }

    /**
     * Record the label, then call the next middleware.
     */
    public function throwableCaught(InputContract $input, OutputContract $output, Throwable $throwable, ThrowableCaughtHandlerContract $handler): OutputContract
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        return $handler->throwableCaught($input, $output, $throwable);
    }

    /**
     * Record the label, then call the next middleware.
     */
    public function processExiting(InputContract $input, OutputContract $output, ProcessExitingHandlerContract $handler): void
    {
        LabelMiddlewareLogFixture::record(self::LABEL);

        $handler->processExiting($input, $output);
    }
}
