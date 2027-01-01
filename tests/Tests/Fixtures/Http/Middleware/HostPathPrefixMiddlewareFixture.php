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

use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\RequestReceivedMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;

/**
 * Fixture that puts a path prefix on each request for the tenant host.
 */
final class HostPathPrefixMiddlewareFixture implements RequestReceivedMiddlewareContract
{
    public const string HOST = 'tenant.example.com';

    public const string PREFIX = '/tenant';

    #[Override]
    public function requestReceived(ServerRequestContract $request, RequestReceivedHandlerContract $handler): ServerRequestContract|ResponseContract
    {
        $uri = $request->getUri();

        if ($uri->getHost() === self::HOST) {
            $request = $request->withUri($uri->withPath(self::PREFIX . $uri->getPath()));
        }

        return $handler->requestReceived($request);
    }
}
