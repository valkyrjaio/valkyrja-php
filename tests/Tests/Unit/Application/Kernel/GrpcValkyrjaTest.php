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
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Application\Kernel\GrpcValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Application\Provider\EventComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Grpc application.
 */
final class GrpcValkyrjaTest extends TestCase
{
    public function testImplementsTheProtocolContract(): void
    {
        self::assertInstanceOf(
            GrpcApplicationContract::class,
            new GrpcValkyrja(container: new Container(), config: new Config(providers: []))
        );
    }

    public function testGetGrpcProvidersReadsOnlyTheProvidersOfTheProtocol(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture(), new GrpcRouteComponentProviderFixture()]);
        $application = new GrpcValkyrja(container: new Container(), config: $config);

        self::assertSame(
            [GrpcRouteProviderFixture::class],
            $application->getGrpcProviders(),
        );
    }

    public function testGetGrpcProvidersIsCached(): void
    {
        $config      = new Config(providers: [new GrpcRouteComponentProviderFixture()]);
        $application = new GrpcValkyrja(container: new Container(), config: $config);
        $property    = new ReflectionClass($application)->getProperty('grpcRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getGrpcProviders();

        self::assertSame([GrpcRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getGrpcProviders());
    }

    public function testGetGrpcProvidersWithNoProviders(): void
    {
        $application = new GrpcValkyrja(container: new Container(), config: new Config(providers: []));

        self::assertSame([], $application->getGrpcProviders());
    }
}
