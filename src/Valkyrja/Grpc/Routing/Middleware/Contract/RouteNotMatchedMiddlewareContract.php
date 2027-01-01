<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Routing\Middleware\Contract;

use Valkyrja\Grpc\Message\Call\Contract\ServiceCallContract;
use Valkyrja\Grpc\Message\Response\Contract\ServiceResponseContract;
use Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;

interface RouteNotMatchedMiddlewareContract
{
    /**
     * Middleware handler for when the service-map lookup finds no route.
     */
    public function routeNotMatched(ServiceCallContract $call, ServiceResponseContract $response, RouteNotMatchedHandlerContract $handler): ServiceResponseContract;
}
