<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\CliComponentProviderContract;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Application\Provider\Contract\GrpcComponentProviderContract;
use Valkyrja\Application\Provider\Contract\HttpComponentProviderContract;
use Valkyrja\Application\Provider\Contract\QueueComponentProviderContract;
use Valkyrja\Http\Message\Provider\HttpMessageComponentProvider;
use Valkyrja\Http\Message\Provider\HttpMessageServiceProvider;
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
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-component-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-container-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-event-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-cli-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-http-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-queue-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-component-provider.get-grpc-providers');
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

    /**
     * Get the cli route providers of a component provider, which are none when it serves no cli routes.
     *
     * @return object[]
     */
    private static function getCliProvidersOf(ComponentProviderContract $provider): array
    {
        return $provider instanceof CliComponentProviderContract
            ? $provider->getCliProviders(self::createStub(ApplicationContract::class))
            : [];
    }

    /**
     * Get the http route providers of a component provider, which are none when it serves no http routes.
     *
     * @return object[]
     */
    private static function getHttpProvidersOf(ComponentProviderContract $provider): array
    {
        return $provider instanceof HttpComponentProviderContract
            ? $provider->getHttpProviders(self::createStub(ApplicationContract::class))
            : [];
    }

    /**
     * Get the queue route providers of a component provider, which are none when it serves no queue routes.
     *
     * @return object[]
     */
    private static function getQueueProvidersOf(ComponentProviderContract $provider): array
    {
        return $provider instanceof QueueComponentProviderContract
            ? $provider->getQueueProviders(self::createStub(ApplicationContract::class))
            : [];
    }

    /**
     * Get the gRPC route providers of a component provider, which are none when it serves no gRPC routes.
     *
     * @return object[]
     */
    private static function getGrpcProvidersOf(ComponentProviderContract $provider): array
    {
        return $provider instanceof GrpcComponentProviderContract
            ? $provider->getGrpcProviders(self::createStub(ApplicationContract::class))
            : [];
    }

    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMessageComponentProvider()->getComponentProviders($app));
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(HttpMessageServiceProvider::class, new HttpMessageComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new HttpMessageComponentProvider()->getEventProviders($app));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetComponentProvidersVectors')]
    public function testGetComponentProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMessageComponentProvider()->getComponentProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMessageComponentProvider()->getContainerProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventProvidersVectors')]
    public function testGetEventProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            new HttpMessageComponentProvider()->getEventProviders(self::createStub(ApplicationContract::class))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            self::getCliProvidersOf(new HttpMessageComponentProvider())
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            self::getHttpProvidersOf(new HttpMessageComponentProvider())
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            self::getQueueProvidersOf(new HttpMessageComponentProvider())
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => self::projectVectorProviders(
            self::getGrpcProvidersOf(new HttpMessageComponentProvider())
        ));
    }

    public function testImplementsNoUnservedProtocolContract(): void
    {
        $provider = new HttpMessageComponentProvider();

        self::assertNotInstanceOf(CliComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(HttpComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(QueueComponentProviderContract::class, $provider);
        self::assertNotInstanceOf(GrpcComponentProviderContract::class, $provider);
    }
}
