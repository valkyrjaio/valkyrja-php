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
use Valkyrja\Cli\Interaction\Output\Output;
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
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;

/**
 * Middleware for every stage, which records the caller of the input that each stage after InputReceived gets.
 */
final class StageInputMiddlewareFixture implements InputReceivedMiddlewareContract, RouteMatchedMiddlewareContract, RouteNotMatchedMiddlewareContract, RouteDispatchedMiddlewareContract, ThrowableCaughtMiddlewareContract, ProcessExitingMiddlewareContract
{
    /**
     * The caller of the input that each stage got, keyed by the stage name.
     *
     * @var array<string, string>
     */
    private array $callers = [];

    /**
     * @param string $arrival What InputReceived does: passes, replaces, answers, or throws
     */
    public function __construct(
        private readonly string $arrival,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function getCallers(): array
    {
        return $this->callers;
    }

    public function inputReceived(InputContract $input, InputReceivedHandlerContract $handler): InputContract|OutputContract
    {
        return match ($this->arrival) {
            'passes'   => $input,
            'replaces' => $input->withCaller('replaced'),
            'answers'  => new Output(),
            'throws'   => throw new ValkyrjaRuntimeExceptionFixture('The middleware failed'),
        };
    }

    public function routeMatched(InputContract $input, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|OutputContract
    {
        $this->callers['RouteMatched'] = $input->getCaller();

        return $handler->routeMatched($input, $route);
    }

    public function routeNotMatched(InputContract $input, OutputContract $output, RouteNotMatchedHandlerContract $handler): OutputContract
    {
        $this->callers['RouteNotMatched'] = $input->getCaller();

        return $handler->routeNotMatched($input, $output);
    }

    public function routeDispatched(InputContract $input, OutputContract $output, RouteContract $route, RouteDispatchedHandlerContract $handler): OutputContract
    {
        $this->callers['RouteDispatched'] = $input->getCaller();

        return $handler->routeDispatched($input, $output, $route);
    }

    public function throwableCaught(InputContract $input, OutputContract $output, Throwable $throwable, ThrowableCaughtHandlerContract $handler): OutputContract
    {
        $this->callers['ThrowableCaught'] = $input->getCaller();

        return $handler->throwableCaught($input, $output, $throwable);
    }

    public function processExiting(InputContract $input, OutputContract $output, ProcessExitingHandlerContract $handler): void
    {
        $this->callers['ProcessExiting'] = $input->getCaller();

        $handler->processExiting($input, $output);
    }
}
