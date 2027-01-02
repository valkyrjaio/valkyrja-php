<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Grpc\Application\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Grpc\Application\Data\GrpcConfig;
use Valkyrja\Grpc\Application\Provider\GrpcApplicationComponentProvider;
use Valkyrja\Grpc\Server\Middleware\ThrowableCaught\LogThrowableCaughtMiddleware;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class GrpcConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('grpc.application.data.grpc-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(GrpcConfigContract::class, new GrpcConfig());
    }

    public function testDefaults(): void
    {
        $config = new GrpcConfig();

        self::assertSame('App', $config->namespace);
        self::assertSame('production', $config->environment);
        self::assertFalse($config->debugMode);
        self::assertSame('UTC', $config->timezone);
        self::assertSame('', $config->key);
        self::assertSame('App/Provider/Data', $config->dataPath);
        self::assertSame('App\\Provider\\Data', $config->dataNamespace);
        self::assertSame(GrpcConfigContract::DEFAULT_MAX_INBOUND_MESSAGES, $config->maxInboundMessages);
        self::assertCount(1, $config->providers);
        self::assertInstanceOf(GrpcApplicationComponentProvider::class, $config->providers[0]);
        self::assertSame([], $config->callbacks);
        self::assertSame([], $config->callReceivedMiddleware);
        self::assertSame([], $config->routeMatchedMiddleware);
        self::assertSame([], $config->routeNotMatchedMiddleware);
        self::assertSame([], $config->routeDispatchedMiddleware);
        self::assertSame([LogThrowableCaughtMiddleware::class], $config->throwableCaughtMiddleware);
        self::assertSame([], $config->sendingResponseMiddleware);
        self::assertSame([], $config->responseSentMiddleware);
    }

    public function testTheDefaultInboundMessageCap(): void
    {
        self::assertSame(1000, GrpcConfigContract::DEFAULT_MAX_INBOUND_MESSAGES);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new GrpcConfig(
            namespace: 'My',
            debugMode: true,
            environment: 'testing',
            maxInboundMessages: 25,
        );

        self::assertSame('My', $config->namespace);
        self::assertTrue($config->debugMode);
        self::assertSame('testing', $config->environment);
        self::assertSame(25, $config->maxInboundMessages);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $config = new GrpcConfig(...ConfigVectorFixture::arguments($input));

            return [
                ...ConfigVectorFixture::project($config),
                'maxInboundMessages'        => $config->maxInboundMessages,
                'callReceivedMiddleware'    => ConfigVectorFixture::middlewareIds($config->callReceivedMiddleware),
                'routeMatchedMiddleware'    => ConfigVectorFixture::middlewareIds($config->routeMatchedMiddleware),
                'routeNotMatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeNotMatchedMiddleware),
                'routeDispatchedMiddleware' => ConfigVectorFixture::middlewareIds($config->routeDispatchedMiddleware),
                'throwableCaughtMiddleware' => ConfigVectorFixture::middlewareIds($config->throwableCaughtMiddleware),
                'sendingResponseMiddleware' => ConfigVectorFixture::middlewareIds($config->sendingResponseMiddleware),
                'responseSentMiddleware'    => ConfigVectorFixture::middlewareIds($config->responseSentMiddleware),
            ];
        });
    }
}
