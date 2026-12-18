<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Kernel;

use ReflectionClass;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Application\Kernel\QueueValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Application\Provider\EventComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Queue application.
 */
final class QueueValkyrjaTest extends TestCase
{
    public function testImplementsTheProtocolContract(): void
    {
        self::assertInstanceOf(
            QueueApplicationContract::class,
            new QueueValkyrja(container: new Container(), config: new Config(providers: []))
        );
    }

    public function testGetQueueProvidersReadsOnlyTheProvidersOfTheProtocol(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture(), new QueueRouteComponentProviderFixture()]);
        $application = new QueueValkyrja(container: new Container(), config: $config);

        self::assertSame(
            [QueueRouteProviderFixture::class],
            $application->getQueueProviders(),
        );
    }

    public function testGetQueueProvidersIsCached(): void
    {
        $config      = new Config(providers: [new QueueRouteComponentProviderFixture()]);
        $application = new QueueValkyrja(container: new Container(), config: $config);
        $property    = new ReflectionClass($application)->getProperty('queueRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getQueueProviders();

        self::assertSame([QueueRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getQueueProviders());
    }

    public function testGetQueueProvidersWithNoProviders(): void
    {
        $application = new QueueValkyrja(container: new Container(), config: new Config(providers: []));

        self::assertSame([], $application->getQueueProviders());
    }
}
