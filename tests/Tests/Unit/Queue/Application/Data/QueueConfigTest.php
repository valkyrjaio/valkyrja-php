<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Constant\ApplicationInfo;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Provider\QueueApplicationComponentProvider;
use Valkyrja\Queue\Server\Middleware\ThrowableCaught\LogThrowableCaughtMiddleware;
use Valkyrja\Queue\Server\Middleware\ThrowableCaught\RetryPolicyThrowableCaughtMiddleware;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class QueueConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('queue.application.data.queue-config.construct');
    }

    public function testDefaults(): void
    {
        $config = new QueueConfig();

        self::assertSame('App', $config->namespace);
        self::assertSame(ApplicationInfo::VERSION, $config->version);
        self::assertSame('production', $config->environment);
        self::assertFalse($config->debugMode);
        self::assertSame('UTC', $config->timezone);
        self::assertSame('', $config->key);
        self::assertSame('valkyrja', $config->applicationName);
        self::assertInstanceOf(QueueApplicationComponentProvider::class, $config->providers[0]);
        self::assertEmpty($config->callbacks);
    }

    public function testMiddlewareDefaults(): void
    {
        $config = new QueueConfig();

        self::assertEmpty($config->jobReceivedMiddleware);
        self::assertEmpty($config->routeMatchedMiddleware);
        self::assertEmpty($config->routeNotMatchedMiddleware);
        self::assertEmpty($config->routeDispatchedMiddleware);
        self::assertEmpty($config->settlingResultMiddleware);
        self::assertEmpty($config->resultSettledMiddleware);

        // The failure is logged before the policy decides the outcome, so the
        // log middleware sees the seeded result rather than the final one
        self::assertSame(
            [LogThrowableCaughtMiddleware::class, RetryPolicyThrowableCaughtMiddleware::class],
            $config->throwableCaughtMiddleware
        );
    }

    public function testConstructor(): void
    {
        $config = new QueueConfig(
            namespace: 'Other',
            dir: '/tmp',
            version: '1.0.0',
            environment: 'local',
            debugMode: true,
            timezone: 'America/New_York',
            key: 'key',
            dataPath: 'Data',
            dataNamespace: 'Data',
            applicationName: 'worker',
            providers: [],
            callbacks: [],
        );

        self::assertSame('Other', $config->namespace);
        self::assertSame('/tmp', $config->dir);
        self::assertSame('1.0.0', $config->version);
        self::assertSame('local', $config->environment);
        self::assertTrue($config->debugMode);
        self::assertSame('America/New_York', $config->timezone);
        self::assertSame('key', $config->key);
        self::assertSame('Data', $config->dataPath);
        self::assertSame('Data', $config->dataNamespace);
        self::assertSame('worker', $config->applicationName);
        self::assertEmpty($config->providers);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $config = new QueueConfig(...ConfigVectorFixture::arguments($input));

            return [
                ...ConfigVectorFixture::project($config),
                'jobReceivedMiddleware'     => ConfigVectorFixture::middlewareIds($config->jobReceivedMiddleware),
                'routeMatchedMiddleware'    => ConfigVectorFixture::middlewareIds($config->routeMatchedMiddleware),
                'routeNotMatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeNotMatchedMiddleware),
                'routeDispatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeDispatchedMiddleware),
                'throwableCaughtMiddleware' => ConfigVectorFixture::middlewareIds($config->throwableCaughtMiddleware),
                'settlingResultMiddleware'  => ConfigVectorFixture::middlewareIds($config->settlingResultMiddleware),
                'resultSettledMiddleware'   => ConfigVectorFixture::middlewareIds($config->resultSettledMiddleware),
            ];
        });
    }
}
