<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Application\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Cli\Server\Constant\CommandName;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CliConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.application.data.cli-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(CliConfigContract::class, new CliConfig());
    }

    public function testDefaults(): void
    {
        $config = new CliConfig();

        self::assertSame('App', $config->namespace);
        self::assertSame('production', $config->environment);
        self::assertFalse($config->debugMode);
        self::assertSame('UTC', $config->timezone);
        self::assertSame('', $config->key);
        self::assertSame('valkyrja', $config->applicationName);
        self::assertSame(CommandName::LIST, $config->defaultCommandName);
        self::assertCount(1, $config->providers);
        self::assertInstanceOf(CliApplicationComponentProvider::class, $config->providers[0]);
        self::assertCount(3, $config->inputReceivedMiddleware);
        self::assertCount(1, $config->routeNotMatchedMiddleware);
        self::assertCount(2, $config->throwableCaughtMiddleware);
        self::assertSame([], $config->callbacks);
        self::assertSame([], $config->routeMatchedMiddleware);
        self::assertSame([], $config->routeDispatchedMiddleware);
        self::assertSame([], $config->processExitingMiddleware);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new CliConfig(
            namespace: 'My',
            debugMode: true,
            environment: 'testing',
            applicationName: 'mycli',
        );

        self::assertSame('My', $config->namespace);
        self::assertTrue($config->debugMode);
        self::assertSame('testing', $config->environment);
        self::assertSame('mycli', $config->applicationName);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $config = new CliConfig(...ConfigVectorFixture::arguments($input));

            return [
                ...ConfigVectorFixture::project($config),
                'applicationName'           => $config->applicationName,
                'defaultCommandName'        => $config->defaultCommandName,
                'inputReceivedMiddleware'   => ConfigVectorFixture::middlewareIds($config->inputReceivedMiddleware),
                'routeMatchedMiddleware'    => ConfigVectorFixture::middlewareIds($config->routeMatchedMiddleware),
                'routeNotMatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeNotMatchedMiddleware),
                'routeDispatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeDispatchedMiddleware),
                'throwableCaughtMiddleware' => ConfigVectorFixture::middlewareIds($config->throwableCaughtMiddleware),
                'processExitingMiddleware'  => ConfigVectorFixture::middlewareIds($config->processExitingMiddleware),
            ];
        });
    }
}
