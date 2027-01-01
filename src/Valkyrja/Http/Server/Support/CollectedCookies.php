<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Support;

use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;

class CollectedCookies
{
    /**
     * Get the response with the cookies that the request collected.
     *
     * @param ContainerContract $container The container of the request
     * @param ResponseContract  $response  The response
     */
    public static function addTo(ContainerContract $container, ResponseContract $response): ResponseContract
    {
        if (! $container->isSingleton(ResponseCookieCollectionContract::class)) {
            return $response;
        }

        foreach ($container->getSingleton(ResponseCookieCollectionContract::class)->getAll() as $cookie) {
            $response = $response->withCookie($cookie);
        }

        return $response;
    }
}
