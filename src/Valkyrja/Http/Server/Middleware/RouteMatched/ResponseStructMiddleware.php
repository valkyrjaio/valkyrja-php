<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Middleware\RouteMatched;

use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\JsonResponseContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;

class ResponseStructMiddleware implements RouteDispatchedMiddlewareContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function routeDispatched(
        ServerRequestContract $request,
        ResponseContract $response,
        RouteContract $route,
        RouteDispatchedHandlerContract $handler
    ): ResponseContract {
        if ($response instanceof JsonResponseContract && $route->hasResponseStruct()) {
            $responseStruct = $route->getResponseStruct();
            $response       = $this->updateJsonWithResponseStruct($response, $responseStruct);
        }

        return $handler->routeDispatched($request, $response, $route);
    }

    /**
     * Update the Json in a response with a given response struct.
     */
    protected function updateJsonWithResponseStruct(JsonResponseContract $response, ResponseStructContract $responseStruct): JsonResponseContract
    {
        $data = $response->getBodyAsJson();

        /** @psalm-suppress MixedArgumentTypeCoercion */
        return $response->withJsonAsBody($responseStruct::getStructuredData($data));
    }
}
