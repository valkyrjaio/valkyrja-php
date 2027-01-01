<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware;

use Closure;
use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\RequestReceivedMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\SendingResponseMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;

/**
 * Runs a closure of the test at the first stage and at the two stages around the delivery.
 */
final class ClosureMiddlewareFixture implements RequestReceivedMiddlewareContract, SendingResponseMiddlewareContract, ResponseSentMiddlewareContract
{
    /**
     * @param Closure():(ResponseContract|null)                 $received Returns a response in place of the request, or null
     * @param Closure(ResponseContract):(ResponseContract|null) $sending  Returns another response, or null
     * @param Closure(ResponseContract):void                    $sent     Gets the response of the last stage
     */
    public function __construct(
        private readonly Closure $received,
        private readonly Closure $sending,
        private readonly Closure $sent,
    ) {
    }

    #[Override]
    public function requestReceived(ServerRequestContract $request, RequestReceivedHandlerContract $handler): ServerRequestContract|ResponseContract
    {
        return ($this->received)() ?? $handler->requestReceived($request);
    }

    #[Override]
    public function sendingResponse(ServerRequestContract $request, ResponseContract $response, SendingResponseHandlerContract $handler): ResponseContract
    {
        return $handler->sendingResponse($request, ($this->sending)($response) ?? $response);
    }

    #[Override]
    public function responseSent(ServerRequestContract $request, ResponseContract $response, ResponseSentHandlerContract $handler): void
    {
        ($this->sent)($response);

        $handler->responseSent($request, $response);
    }
}
