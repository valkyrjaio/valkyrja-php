<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Application\Data\Contract;

use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Queue\Middleware\Contract\JobReceivedMiddlewareContract;
use Valkyrja\Queue\Middleware\Contract\ResultSettledMiddlewareContract;
use Valkyrja\Queue\Middleware\Contract\SettlingResultMiddlewareContract;
use Valkyrja\Queue\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Queue\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Queue\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Queue\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract;

interface QueueConfigContract extends ConfigContract
{
    /** @var class-string<JobReceivedMiddlewareContract>[] */
    public array $jobReceivedMiddleware {
        get;
    }
    /** @var class-string<RouteMatchedMiddlewareContract>[] */
    public array $routeMatchedMiddleware {
        get;
    }
    /** @var class-string<RouteNotMatchedMiddlewareContract>[] */
    public array $routeNotMatchedMiddleware {
        get;
    }
    /** @var class-string<RouteDispatchedMiddlewareContract>[] */
    public array $routeDispatchedMiddleware {
        get;
    }
    /** @var class-string<ThrowableCaughtMiddlewareContract>[] */
    public array $throwableCaughtMiddleware {
        get;
    }
    /** @var class-string<SettlingResultMiddlewareContract>[] */
    public array $settlingResultMiddleware {
        get;
    }
    /** @var class-string<ResultSettledMiddlewareContract>[] */
    public array $resultSettledMiddleware {
        get;
    }
}
