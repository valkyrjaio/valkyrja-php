<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Http\Application\Provider\SharedContractComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ValkyrjaTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.application.kernel.valkyrja.get-http-providers');
    }

    public function testImplementsTheHttpContract(): void
    {
        self::assertInstanceOf(ApplicationContract::class, new Valkyrja(new Container(), new Config()));
    }

    public function testGetHttpProvidersReadsAProviderOfTheHttpContract(): void
    {
        $application = new Valkyrja(new Container(), new Config(providers: [new HttpRouteComponentProviderFixture()]));

        self::assertSame([HttpRouteProviderFixture::class], $application->getHttpProviders());
    }

    public function testGetHttpProvidersPassesOverAProviderOfTheSharedContract(): void
    {
        $provider    = new SharedContractComponentProviderFixture();
        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame([HttpRouteProviderFixture::class], $provider->getHttpProviders($application));
        self::assertSame([$provider], $application->getProviders());
        self::assertSame([], $application->getHttpProviders());
    }

    public function testGetHttpProvidersKeepsItsCollection(): void
    {
        $calls    = 0;
        $provider = self::createStub(ComponentProviderContract::class);
        $provider->method('getHttpProviders')->willReturnCallback(static function () use (&$calls): array {
            $calls++;

            return [new HttpRouteProviderFixture()];
        });

        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame($application->getHttpProviders(), $application->getHttpProviders());
        self::assertSame(1, $calls);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $application = new Valkyrja(new Container(), new Config(...ConfigVectorFixture::arguments($input)));

            return ProviderTreeFixture::idsOf($application->getHttpProviders());
        });
    }
}
