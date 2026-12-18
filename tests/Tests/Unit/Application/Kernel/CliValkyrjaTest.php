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
use Valkyrja\Application\Kernel\CliValkyrja;
use Valkyrja\Application\Kernel\Contract\CliApplicationContract;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\EventComponentProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Cli application.
 */
final class CliValkyrjaTest extends TestCase
{
    public function testImplementsTheProtocolContract(): void
    {
        self::assertInstanceOf(
            CliApplicationContract::class,
            new CliValkyrja(container: new Container(), config: new Config(providers: []))
        );
    }

    public function testGetCliProvidersReadsOnlyTheProvidersOfTheProtocol(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture(), new CliRouteComponentProviderFixture()]);
        $application = new CliValkyrja(container: new Container(), config: $config);

        self::assertSame(
            [CliRouteProviderFixture::class],
            $application->getCliProviders(),
        );
    }

    public function testGetCliProvidersIsCached(): void
    {
        $config      = new Config(providers: [new CliRouteComponentProviderFixture()]);
        $application = new CliValkyrja(container: new Container(), config: $config);
        $property    = new ReflectionClass($application)->getProperty('cliRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getCliProviders();

        self::assertSame([CliRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getCliProviders());
    }

    public function testGetCliProvidersWithNoProviders(): void
    {
        $application = new CliValkyrja(container: new Container(), config: new Config(providers: []));

        self::assertSame([], $application->getCliProviders());
    }
}
