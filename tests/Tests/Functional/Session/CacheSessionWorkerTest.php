<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Session;

use Valkyrja\Application\Directory\Directory;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Session\Data\Contract\SessionConfigContract;
use Valkyrja\Session\Data\SessionConfig;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Provider\SessionServiceProvider;
use Valkyrja\Tests\Fixtures\Cache\ArrayCacheFixture;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\WorkerAppFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the cache session in a worker, where one process answers many requests.
 */
final class CacheSessionWorkerTest extends TestCase
{
    public function testEachRequestGetsASessionOfItsOwn(): void
    {
        WorkerAppFixture::reset();

        $app    = WorkerAppFixture::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $parent = $app->getContainer();
        $parent->register(new SessionServiceProvider());
        $parent->setSingleton(CacheContract::class, new ArrayCacheFixture());
        $parent->setSingleton(SessionConfigContract::class, new SessionConfig());

        $data  = $parent->getData();
        $first = WorkerAppFixture::getChildContainer($app, $data)->getSingleton(CacheSession::class);
        $first->set('user', 'one');
        $second = WorkerAppFixture::getChildContainer($app, $data)->getSingleton(CacheSession::class);

        self::assertNotSame($first, $second);
        self::assertNotSame($first->getId(), $second->getId());
        self::assertSame([], $second->all());
    }
}
