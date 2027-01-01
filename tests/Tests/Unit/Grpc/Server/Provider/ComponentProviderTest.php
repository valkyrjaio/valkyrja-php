<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Grpc\Server\Provider;

use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Grpc\Middleware\Provider\GrpcMiddlewareComponentProvider;
use Valkyrja\Grpc\Routing\Provider\GrpcRoutingComponentProvider;
use Valkyrja\Grpc\Server\Provider\GrpcServerComponentProvider;
use Valkyrja\Grpc\Server\Provider\GrpcServerServiceProvider;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ComponentProviderTest extends TestCase
{
    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        $providers = new GrpcServerComponentProvider()->getComponentProviders($app);

        self::assertCount(2, $providers);
        self::assertInstanceOf(GrpcMiddlewareComponentProvider::class, $providers[0]);
        self::assertInstanceOf(GrpcRoutingComponentProvider::class, $providers[1]);
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(GrpcServerServiceProvider::class, new GrpcServerComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new GrpcServerComponentProvider()->getEventProviders($app));
    }

    public function testGetCliProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new GrpcServerComponentProvider()->getCliProviders($app));
    }

    public function testGetHttpProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new GrpcServerComponentProvider()->getHttpProviders($app));
    }

    public function testGetQueueProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new GrpcServerComponentProvider()->getQueueProviders($app));
    }

    public function testGetGrpcProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new GrpcServerComponentProvider()->getGrpcProviders($app));
    }
}
