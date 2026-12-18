<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Provider;

use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\CliComponentProviderContract;
use Valkyrja\Application\Provider\Contract\GrpcComponentProviderContract;
use Valkyrja\Application\Provider\Contract\HttpComponentProviderContract;
use Valkyrja\Application\Provider\Contract\QueueComponentProviderContract;
use Valkyrja\Http\Routing\Provider\HttpRoutingComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingServiceProvider;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Provider\TypeComponentProvider;

/**
 * Test the Component service.
 */
final class ComponentProviderTest extends TestCase
{
    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        $providers = new HttpRoutingComponentProvider()->getComponentProviders($app);

        self::assertCount(1, $providers);
        self::assertInstanceOf(TypeComponentProvider::class, $providers[0]);
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(HttpRoutingServiceProvider::class, new HttpRoutingComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpRoutingComponentProvider()->getEventProviders($app));
    }

    public function testImplementsNoUnservedProtocolContract(): void
    {
        $provider = new HttpRoutingComponentProvider();

        self::assertNotInstanceOf(CliComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(HttpComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(QueueComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(GrpcComponentProviderContract::class, $provider);
    }
}
