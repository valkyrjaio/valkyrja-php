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
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

use function substr;

/**
 * Fixture for a cache on a full disk, which takes only the first bytes of an entry.
 */
final class PartialWriteCacheMiddlewareFixture extends CacheResponseMiddleware
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function writeEntry(string $filePath, string $json): int|false
    {
        return parent::writeEntry($filePath, substr($json, 0, 10));
    }
}
