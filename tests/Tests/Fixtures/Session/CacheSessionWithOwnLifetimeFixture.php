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
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Session\Manager\CacheSession;

/**
 * A cache session that declares a lifetime of its own and stores its values with it.
 */
final class CacheSessionWithOwnLifetimeFixture extends CacheSession
{
    public function __construct(
        CacheContract $cache,
        string|null $sessionId = null,
        protected int $lifetime = 60,
    ) {
        parent::__construct($cache, $sessionId);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function updateCacheSession(): void
    {
        $this->cache->put($this->getCacheSessionId(), $this->getDataAsCacheValue(), $this->lifetime);
    }
}
