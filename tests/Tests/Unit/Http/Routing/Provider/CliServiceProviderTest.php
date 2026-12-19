<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Http\Routing\Cli\Command\ListCommand;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliServiceProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingServiceProvider;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_keys;
use function array_map;

/**
 * Test the CliServiceProviderTest.
 */
final class CliServiceProviderTest extends ServiceProviderTestCase
{
    use VectorTrait;

    /** @inheritDoc */
    protected static string $provider = HttpRoutingServiceProvider::class;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishersVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.provider.http-routing-cli-service-provider.publishers');
    }

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(ListCommand::class, new HttpRoutingCliServiceProvider()->publishers());
    }

    public function testListCommand(): void
    {
        $container = $this->container;

        self::assertFalse($container->has(ListCommand::class));

        $callback = new HttpRoutingCliServiceProvider()->publishers()[ListCommand::class];
        $callback($this->container);

        self::assertTrue($container->has(ListCommand::class));
        self::assertTrue($container->isSingleton(ListCommand::class));
        self::assertInstanceOf(ListCommand::class, $container->getSingleton(ListCommand::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishersVectors')]
    public function testPublishersVectors(array $case): void
    {
        self::assertVectorSet($case, static fn (): array => array_map(
            static fn (string $binding): string => new ReflectionClass($binding)->getShortName(),
            array_keys(new HttpRoutingCliServiceProvider()->publishers())
        ));
    }
}
