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
use Valkyrja\Application\Kernel\Contract\HttpApplicationContract;
use Valkyrja\Application\Kernel\HttpValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Application\Provider\EventComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Http application.
 */
final class HttpValkyrjaTest extends TestCase
{
    public function testImplementsTheProtocolContract(): void
    {
        self::assertInstanceOf(
            HttpApplicationContract::class,
            new HttpValkyrja(container: new Container(), config: new Config(providers: []))
        );
    }

    public function testGetHttpProvidersReadsOnlyTheProvidersOfTheProtocol(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture(), new HttpRouteComponentProviderFixture()]);
        $application = new HttpValkyrja(container: new Container(), config: $config);

        self::assertSame(
            [HttpRouteProviderFixture::class],
            $application->getHttpProviders(),
        );
    }

    public function testGetHttpProvidersIsCached(): void
    {
        $config      = new Config(providers: [new HttpRouteComponentProviderFixture()]);
        $application = new HttpValkyrja(container: new Container(), config: $config);
        $property    = new ReflectionClass($application)->getProperty('httpRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getHttpProviders();

        self::assertSame([HttpRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getHttpProviders());
    }

    public function testGetHttpProvidersWithNoProviders(): void
    {
        $application = new HttpValkyrja(container: new Container(), config: new Config(providers: []));

        self::assertSame([], $application->getHttpProviders());
    }
}
