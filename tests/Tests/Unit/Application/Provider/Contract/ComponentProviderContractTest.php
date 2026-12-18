<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Provider\Contract;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\ApplicationComponentProvider;
use Valkyrja\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Application\Provider\GrpcApplicationComponentProvider;
use Valkyrja\Application\Provider\HttpApplicationComponentProvider;
use Valkyrja\Application\Provider\QueueApplicationComponentProvider;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test each application aggregator against the component provider contract vectors.
 */
final class ComponentProviderContractTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetComponentProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-component-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-container-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-event-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-cli-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-http-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-queue-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.provider.component-provider.get-grpc-providers');
    }

    /**
     * Construct the application aggregator that a neutral provider id names.
     */
    private static function makeVectorProvider(string $id): ComponentProviderContract
    {
        return match ($id) {
            'application'               => new ApplicationComponentProvider(),
            'http-application'          => new HttpApplicationComponentProvider(),
            'cli-application'           => new CliApplicationComponentProvider(),
            'cli-with-http-application' => new CliWithHttpApplicationComponentProvider(),
            'grpc-application'          => new GrpcApplicationComponentProvider(),
            'queue-application'         => new QueueApplicationComponentProvider(),
            default                     => throw new LogicException("No application aggregator `$id`"),
        };
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetComponentProvidersVectors')]
    public function testGetComponentProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getComponentProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getContainerProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventProvidersVectors')]
    public function testGetEventProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getEventProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getCliProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getHttpProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getQueueProviders(self::createStub(ApplicationContract::class))
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{provider: string} $input */
            return ProviderTreeFixture::idsOf(
                self::makeVectorProvider($input['provider'])->getGrpcProviders(self::createStub(ApplicationContract::class))
            );
        });
    }
}
