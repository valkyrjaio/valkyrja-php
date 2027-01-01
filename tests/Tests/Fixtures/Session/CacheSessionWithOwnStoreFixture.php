<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Session;

use Override;
use Valkyrja\Session\Manager\CacheSession;

/**
 * A cache session that overrides how its values are stored, as a subclass in an application can.
 */
final class CacheSessionWithOwnStoreFixture extends CacheSession
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function updateCacheSession(): void
    {
        $this->cache->forever($this->getCacheSessionId(), $this->getDataAsCacheValue());
    }
}
