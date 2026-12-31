<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Sms\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Provider\Contract\ServiceProviderContract;
use Valkyrja\Sms\Provider\SmsComponentProvider;
use Valkyrja\Sms\Provider\SmsServiceProvider;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;

/**
 * Test the Component service.
 */
final class ComponentProviderTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('sms.provider.sms-component-provider.get-container-providers');
    }

    public function testGetComponentProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getComponentProviders($app));
    }

    public function testGetContainerProvider(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertInstanceOf(SmsServiceProvider::class, new SmsComponentProvider()->getContainerProviders($app)[0]);
    }

    public function testGetEventProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getEventProviders($app));
    }

    public function testGetCliProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getCliProviders($app));
    }

    public function testGetHttpProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getHttpProviders($app));
    }

    public function testGetQueueProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getQueueProviders($app));
    }

    public function testGetGrpcProviders(): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertEmpty(new SmsComponentProvider()->getGrpcProviders($app));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        $app = self::createStub(ApplicationContract::class);

        self::assertVector($case, static fn (mixed $input): array => array_map(
            static fn (ServiceProviderContract $provider): string => new ReflectionClass($provider)->getShortName(),
            new SmsComponentProvider()->getContainerProviders($app)
        ));
    }
}
