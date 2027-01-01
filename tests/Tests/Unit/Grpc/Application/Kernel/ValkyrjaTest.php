<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Grpc\Application\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Grpc\Application\Kernel\Valkyrja;
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Grpc\Application\Provider\SharedContractComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ValkyrjaTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('grpc.application.kernel.valkyrja.get-grpc-providers');
    }

    public function testImplementsTheGrpcContract(): void
    {
        self::assertInstanceOf(ApplicationContract::class, new Valkyrja(new Container(), new Config()));
    }

    public function testGetGrpcProvidersReadsAProviderOfTheGrpcContract(): void
    {
        $application = new Valkyrja(new Container(), new Config(providers: [new GrpcRouteComponentProviderFixture()]));

        self::assertSame([GrpcRouteProviderFixture::class], $application->getGrpcProviders());
    }

    public function testGetGrpcProvidersPassesOverAProviderOfTheSharedContract(): void
    {
        $provider    = new SharedContractComponentProviderFixture();
        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame([GrpcRouteProviderFixture::class], $provider->getGrpcProviders($application));
        self::assertSame([$provider], $application->getProviders());
        self::assertSame([], $application->getGrpcProviders());
    }

    public function testGetGrpcProvidersKeepsItsCollection(): void
    {
        $calls    = 0;
        $provider = self::createStub(ComponentProviderContract::class);
        $provider->method('getGrpcProviders')->willReturnCallback(static function () use (&$calls): array {
            $calls++;

            return [new GrpcRouteProviderFixture()];
        });

        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame($application->getGrpcProviders(), $application->getGrpcProviders());
        self::assertSame(1, $calls);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $application = new Valkyrja(new Container(), new Config(...ConfigVectorFixture::arguments($input)));

            return ProviderTreeFixture::idsOf($application->getGrpcProviders());
        });
    }
}
