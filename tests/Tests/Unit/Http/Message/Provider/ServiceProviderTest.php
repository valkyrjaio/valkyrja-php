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
use Valkyrja\Http\Message\Provider\HttpMessageServiceProvider;
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;
use Valkyrja\Http\Message\Response\Factory\ResponseFactory;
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
    protected static string $provider = HttpMessageServiceProvider::class;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.provider.http-message-service-provider.publishers');
    }

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(ResponseFactoryContract::class, new HttpMessageServiceProvider()->publishers());
    }

    public function testPublishResponseFactory(): void
    {
        $callback = new HttpMessageServiceProvider()->publishers()[ResponseFactoryContract::class];
        $callback($this->container);

        self::assertInstanceOf(ResponseFactory::class, $this->container->getSingleton(ResponseFactoryContract::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishersVectors')]
    public function testPublishersVectors(array $case): void
    {
        self::assertVector($case, static fn (): array => array_map(
            static fn (string $binding): string => new ReflectionClass($binding)->getShortName(),
            array_keys(new HttpMessageServiceProvider()->publishers())
        ));
    }
}
