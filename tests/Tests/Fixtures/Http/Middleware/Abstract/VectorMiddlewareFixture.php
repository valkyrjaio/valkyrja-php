<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Abstract;

use ReflectionClass;
use Throwable;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Middleware\Contract\RequestReceivedMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\SendingResponseMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;

/**
 * A middleware for every stage that records its name when it runs, for the middleware handler vectors.
 */
abstract class VectorMiddlewareFixture implements RequestReceivedMiddlewareContract, RouteMatchedMiddlewareContract, RouteNotMatchedMiddlewareContract, RouteDispatchedMiddlewareContract, SendingResponseMiddlewareContract, ThrowableCaughtMiddlewareContract, ResponseSentMiddlewareContract
{
    public function __construct(
        protected MiddlewareRunRecorderFixture $recorder,
    ) {
    }

    public function requestReceived(ServerRequestContract $request, RequestReceivedHandlerContract $handler): ServerRequestContract|ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->requestReceived($request);
    }

    public function routeMatched(ServerRequestContract $request, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->routeMatched($request, $route);
    }

    public function routeNotMatched(ServerRequestContract $request, ResponseContract $response, RouteNotMatchedHandlerContract $handler): ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->routeNotMatched($request, $response);
    }

    public function routeDispatched(ServerRequestContract $request, ResponseContract $response, RouteContract $route, RouteDispatchedHandlerContract $handler): ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->routeDispatched($request, $response, $route);
    }

    public function sendingResponse(ServerRequestContract $request, ResponseContract $response, SendingResponseHandlerContract $handler): ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->sendingResponse($request, $response);
    }

    public function throwableCaught(ServerRequestContract $request, ResponseContract $response, Throwable $throwable, ThrowableCaughtHandlerContract $handler): ResponseContract
    {
        $this->record();

        return $this->shortCircuits() ? new Response() : $handler->throwableCaught($request, $response, $throwable);
    }

    public function responseSent(ServerRequestContract $request, ResponseContract $response, ResponseSentHandlerContract $handler): void
    {
        $this->record();

        if (! $this->shortCircuits()) {
            $handler->responseSent($request, $response);
        }
    }

    /**
     * Record the short name of this middleware as the next one to run.
     */
    protected function record(): void
    {
        $this->recorder->ran[] = new ReflectionClass($this)->getShortName();
    }

    /**
     * Report whether this middleware returns its own result without calling the handler.
     */
    abstract protected function shortCircuits(): bool;
}
