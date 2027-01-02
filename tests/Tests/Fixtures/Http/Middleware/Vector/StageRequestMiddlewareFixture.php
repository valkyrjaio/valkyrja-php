<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Vector;

use Exception;
use LogicException;
use Override;
use Throwable;
use Valkyrja\Http\Message\Header\Header;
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

use function in_array;

/**
 * Records which request each stage receives, for the request handler vectors.
 */
final class StageRequestMiddlewareFixture implements RequestReceivedMiddlewareContract, RouteMatchedMiddlewareContract, RouteNotMatchedMiddlewareContract, RouteDispatchedMiddlewareContract, SendingResponseMiddlewareContract, ThrowableCaughtMiddlewareContract, ResponseSentMiddlewareContract
{
    /** @var array<string, string> */
    public array $received = [];

    public function __construct(
        private readonly string $arrival,
    ) {
        // The request handler catches what a stage throws, so an unknown value must fail here
        if (! in_array($arrival, ['passes', 'replaces', 'answers', 'throws'], true)) {
            throw new LogicException("Unknown vector arrival $arrival");
        }
    }

    #[Override]
    public function requestReceived(ServerRequestContract $request, RequestReceivedHandlerContract $handler): ServerRequestContract|ResponseContract
    {
        return match ($this->arrival) {
            'passes'   => $handler->requestReceived($request),
            'replaces' => $handler->requestReceived($request->withHeaders($request->getHeaders()->withHeader(new Header('x-replaced', 'yes')))),
            'answers'  => new Response(),
            default    => throw new Exception('The middleware failed'),
        };
    }

    #[Override]
    public function routeMatched(ServerRequestContract $request, RouteContract $route, RouteMatchedHandlerContract $handler): RouteContract|ResponseContract
    {
        $this->record('RouteMatched', $request);

        return $handler->routeMatched($request, $route);
    }

    #[Override]
    public function routeNotMatched(ServerRequestContract $request, ResponseContract $response, RouteNotMatchedHandlerContract $handler): ResponseContract
    {
        $this->record('RouteNotMatched', $request);

        return $handler->routeNotMatched($request, $response);
    }

    #[Override]
    public function routeDispatched(ServerRequestContract $request, ResponseContract $response, RouteContract $route, RouteDispatchedHandlerContract $handler): ResponseContract
    {
        $this->record('RouteDispatched', $request);

        return $handler->routeDispatched($request, $response, $route);
    }

    #[Override]
    public function sendingResponse(ServerRequestContract $request, ResponseContract $response, SendingResponseHandlerContract $handler): ResponseContract
    {
        $this->record('SendingResponse', $request);

        return $handler->sendingResponse($request, $response);
    }

    #[Override]
    public function throwableCaught(ServerRequestContract $request, ResponseContract $response, Throwable $throwable, ThrowableCaughtHandlerContract $handler): ResponseContract
    {
        $this->record('ThrowableCaught', $request);

        return $handler->throwableCaught($request, $response, $throwable);
    }

    #[Override]
    public function responseSent(ServerRequestContract $request, ResponseContract $response, ResponseSentHandlerContract $handler): void
    {
        $this->record('ResponseSent', $request);

        $handler->responseSent($request, $response);
    }

    /**
     * Record whether a stage received the request that arrived or the one that replaced it.
     */
    private function record(string $stage, ServerRequestContract $request): void
    {
        $this->received[$stage] = $request->getHeaders()->has('x-replaced') ? 'replaced' : 'arrived';
    }
}
