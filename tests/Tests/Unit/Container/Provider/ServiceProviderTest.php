<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Container\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Provider\ContainerServiceProvider;
use Valkyrja\Container\Provider\Contract\ServiceProviderContract;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_keys;
use function array_map;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    use VectorTrait;

    /** @inheritDoc */
    protected static string $provider = ContainerServiceProvider::class;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishersVectors(): array
    {
        return VectorLoaderFixture::provide('container.provider.container-service-provider.publishers');
    }

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(ContainerData::class, new ContainerServiceProvider()->publishers());
    }

    public function testPublishDataRegistersProvidersAndSetsContainerData(): void
    {
        $provider = self::createStub(ServiceProviderContract::class);
        $data     = new ContainerData();

        $app = $this->createMock(ApplicationContract::class);
        $app->expects($this->once())->method('getContainerProviders')->willReturn([$provider]);

        $container = $this->createMock(ContainerContract::class);
        $container->expects($this->once())
            ->method('getSingleton')
            ->with(ApplicationContract::class)
            ->willReturn($app);
        $container->expects($this->once())->method('register')->with($provider);
        $container->expects($this->once())->method('getData')->willReturn($data);
        $container->expects($this->once())->method('setSingleton')->with(ContainerData::class, $data);

        ContainerServiceProvider::publishData($container);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishersVectors')]
    public function testPublishersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => array_map(
            static fn (string $binding): string => new ReflectionClass($binding)->getShortName(),
            array_keys(new ContainerServiceProvider()->publishers())
        ));
    }
}
