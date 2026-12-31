<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Middleware\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareComponentProvider;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareServiceProvider;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;

/**
 * Test the Component service.
 */
final class ComponentProviderTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetComponentProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-component-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-container-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-event-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-cli-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-http-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-queue-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-component-provider.get-grpc-providers');
    }

    /**
     * Project a list of providers to their short class names.
     *
     * @param array<array-key, object|class-string> $providers The providers
     *
     * @return list<string>
     */
    private static function projectVectorProviders(array $providers): array
    {
        return array_values(array_map(
            static fn (object|string $provider): string => new ReflectionClass($provider)->getShortName(),
            $providers
        ));
    }

    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getComponentProviders($app));
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(HttpMiddlewareServiceProvider::class, new HttpMiddlewareComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getEventProviders($app));
    }

    public function testGetCliProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getCliProviders($app));
    }

    public function testGetHttpProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getHttpProviders($app));
    }

    public function testGetQueueProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getQueueProviders($app));
    }

    public function testGetGrpcProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMiddlewareComponentProvider()->getGrpcProviders($app));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetComponentProvidersVectors')]
    public function testGetComponentProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getComponentProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getContainerProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventProvidersVectors')]
    public function testGetEventProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getEventProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getCliProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getHttpProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getQueueProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMiddlewareComponentProvider()->getGrpcProviders(self::createStub(ApplicationContract::class))
        ));
    }
}
