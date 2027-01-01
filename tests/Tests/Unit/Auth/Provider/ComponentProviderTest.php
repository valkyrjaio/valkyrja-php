<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Provider;

use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Auth\Provider\AuthComponentProvider;
use Valkyrja\Auth\Provider\AuthServiceProvider;
use Valkyrja\Orm\Provider\OrmComponentProvider;
use Valkyrja\Session\Provider\SessionComponentProvider;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Component service.
 */
final class ComponentProviderTest extends TestCase
{
    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        $providers = new AuthComponentProvider()->getComponentProviders($app);

        self::assertCount(2, $providers);
        self::assertInstanceOf(SessionComponentProvider::class, $providers[0]);
        self::assertInstanceOf(OrmComponentProvider::class, $providers[1]);
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(AuthServiceProvider::class, new AuthComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new AuthComponentProvider()->getEventProviders($app));
    }

    public function testGetCliProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new AuthComponentProvider()->getCliProviders($app));
    }

    public function testGetHttpProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new AuthComponentProvider()->getHttpProviders($app));
    }

    public function testGetQueueProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new AuthComponentProvider()->getQueueProviders($app));
    }

    public function testGetGrpcProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new AuthComponentProvider()->getGrpcProviders($app));
    }
}
