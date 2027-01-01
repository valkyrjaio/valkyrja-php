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

use function unlink;

/**
 * Fixture for a cache whose file is removed by another process right after the load.
 */
final class RemovedCacheFileMiddlewareFixture extends CacheResponseMiddleware
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function loadCachedResponse(string $filePath): ResponseContract|null
    {
        $response = parent::loadCachedResponse($filePath);

        unlink($filePath);

        return $response;
    }
}
