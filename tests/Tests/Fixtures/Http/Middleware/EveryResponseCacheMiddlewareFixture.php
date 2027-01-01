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
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

/**
 * Fixture for a cache that holds a response which the default rules refuse.
 */
final class EveryResponseCacheMiddlewareFixture extends CacheResponseMiddleware
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function isCacheableResponse(ResponseContract $response): bool
    {
        return true;
    }
}
