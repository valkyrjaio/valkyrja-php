<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Server\Command;

use Override;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Provider\Contract\HttpRouteProviderContract;

/**
 * Http routes out of path order, a static one and two dynamic ones, for the Http route list command.
 */
final class HttpListRouteProviderFixture implements HttpRouteProviderContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function getControllerClasses(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRoutes(): array
    {
        return [
            new Route(
                path: '/zebra',
                name: 'zebra',
                handler: static fn (): null => null,
            ),
            new DynamicRoute(
                path: '/apple',
                name: 'apple',
                regex: 'apple-regex',
                parameters: [],
                handler: static fn (): null => null,
            ),
            new DynamicRoute(
                path: '/mango',
                name: 'mango',
                regex: '',
                parameters: [],
                handler: static fn (): null => null,
            ),
        ];
    }
}
