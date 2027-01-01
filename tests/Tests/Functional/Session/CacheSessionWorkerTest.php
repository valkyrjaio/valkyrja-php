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

use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Session\Data\Contract\SessionConfigContract;
use Valkyrja\Session\Data\SessionConfig;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Provider\SessionServiceProvider;
use Valkyrja\Tests\Fixtures\Application\Entry\WorkerHttpFixture;
use Valkyrja\Tests\Fixtures\Cache\ArrayCacheFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the cache session in a worker, where one process answers many requests.
 */
final class CacheSessionWorkerTest extends TestCase
{
    public function testEachRequestGetsASessionOfItsOwn(): void
    {
        WorkerHttpFixture::reset();

        $app    = WorkerHttpFixture::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $parent = $app->getContainer();
        $parent->register(new SessionServiceProvider());
        $parent->setSingleton(CacheContract::class, new ArrayCacheFixture());
        $parent->setSingleton(SessionConfigContract::class, new SessionConfig());

        $data  = $parent->getData();
        $first = WorkerHttpFixture::getChildContainer($app, $data)->getSingleton(CacheSession::class);
        $first->set('user', 'one');
        $second = WorkerHttpFixture::getChildContainer($app, $data)->getSingleton(CacheSession::class);

        self::assertNotSame($first, $second);
        self::assertNotSame($first->getId(), $second->getId());
        self::assertSame([], $second->all());
    }
}
