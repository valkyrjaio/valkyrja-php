<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Application\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Kernel\Valkyrja;
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Cli\Application\Provider\SharedContractComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ValkyrjaTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('cli.application.kernel.valkyrja.get-cli-providers');
    }

    public function testImplementsTheCliContract(): void
    {
        self::assertInstanceOf(ApplicationContract::class, new Valkyrja(new Container(), new Config()));
    }

    public function testGetCliProvidersReadsAProviderOfTheCliContract(): void
    {
        $application = new Valkyrja(new Container(), new Config(providers: [new CliRouteComponentProviderFixture()]));

        self::assertSame([CliRouteProviderFixture::class], $application->getCliProviders());
    }

    public function testGetCliProvidersPassesOverAProviderOfTheSharedContract(): void
    {
        $provider    = new SharedContractComponentProviderFixture();
        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame([CliRouteProviderFixture::class], $provider->getCliProviders($application));
        self::assertSame([$provider], $application->getProviders());
        self::assertSame([], $application->getCliProviders());
    }

    public function testGetCliProvidersKeepsItsCollection(): void
    {
        $calls    = 0;
        $provider = self::createStub(ComponentProviderContract::class);
        $provider->method('getCliProviders')->willReturnCallback(static function () use (&$calls): array {
            $calls++;

            return [new CliRouteProviderFixture()];
        });

        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame($application->getCliProviders(), $application->getCliProviders());
        self::assertSame(1, $calls);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $application = new Valkyrja(new Container(), new Config(...ConfigVectorFixture::arguments($input)));

            return ProviderTreeFixture::idsOf($application->getCliProviders());
        });
    }
}
