<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Provider;

use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Event\Provider\EventComponentProvider;
use Valkyrja\Event\Provider\EventServiceProvider;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;

/**
 * Test the Component service.
 */
final class ComponentProviderTest extends TestCase
{
    /**
     * Project providers to the short class name of each one, in order.
     *
     * @param array<array-key, object> $providers The providers
     *
     * @return list<string>
     */
    private static function shortNames(array $providers): array
    {
        return array_values(array_map(
            static fn (object $provider): string => new ReflectionClass($provider)->getShortName(),
            $providers
        ));
    }

    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getComponentProviders($app));
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(EventServiceProvider::class, new EventComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getEventProviders($app));
    }

    public function testGetCliProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getCliProviders($app));
    }

    public function testGetHttpProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getHttpProviders($app));
    }

    public function testGetQueueProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getQueueProviders($app));
    }

    public function testGetGrpcProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new EventComponentProvider()->getGrpcProviders($app));
    }
}
