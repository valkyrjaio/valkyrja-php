<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Routing\Data\Contract;

use Closure;

interface QueueRoutingDataContract
{
    /**
     * Get the route factories, keyed by route name.
     *
     * @return array<string, Closure():RouteContract>
     */
    public function getRoutes(): array;
}
