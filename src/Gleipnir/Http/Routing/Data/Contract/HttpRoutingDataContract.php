<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Routing\Data\Contract;

use Closure;

/**
 * @psalm-type RequestArray array{CONNECT?: array<string, string>, DELETE?: array<string, string>, GET?: array<string, string>, HEAD?: array<string, string>, OPTIONS?: array<string, string>, PATCH?: array<string, string>, POST?: array<string, string>, PUT?: array<string, string>, TRACE?: array<string, string>}
 *
 * @phpstan-type RequestArray array{CONNECT?: array<string, string>, DELETE?: array<string, string>, GET?: array<string, string>, HEAD?: array<string, string>, OPTIONS?: array<string, string>, PATCH?: array<string, string>, POST?: array<string, string>, PUT?: array<string, string>, TRACE?: array<string, string>}
 */
interface HttpRoutingDataContract
{
    /**
     * Get the route factories, keyed by route name.
     *
     * @return array<string, Closure():(RouteContract|DynamicRouteContract)>
     */
    public function getRoutes(): array;

    /**
     * Get the route names by static path, keyed by request method.
     *
     * @return RequestArray
     */
    public function getPaths(): array;

    /**
     * Get the route names by dynamic path, keyed by request method.
     *
     * @return RequestArray
     */
    public function getDynamicPaths(): array;

    /**
     * Get the route names by regex, keyed by request method.
     *
     * @return RequestArray
     */
    public function getRegexes(): array;
}
