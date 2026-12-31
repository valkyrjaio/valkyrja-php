<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Broadcast\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Broadcast\Data\BroadcastPusherConfig;
use Valkyrja\Broadcast\Data\Contract\BroadcastPusherConfigContract;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function get_object_vars;

final class BroadcastPusherConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.broadcast-pusher-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(BroadcastPusherConfigContract::class, new BroadcastPusherConfig());
    }

    public function testDefaults(): void
    {
        $config = new BroadcastPusherConfig();

        self::assertSame('pusher-key', $config->pusherKey);
        self::assertSame('pusher-secret', $config->pusherSecret);
        self::assertSame('pusher-id', $config->pusherId);
        self::assertSame('us1', $config->pusherCluster);
        self::assertTrue($config->pusherUseTls);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new BroadcastPusherConfig(
            pusherKey: 'test-key',
            pusherSecret: 'test-secret',
            pusherId: 'test-id',
            pusherCluster: 'eu',
            pusherUseTls: false,
        );

        self::assertSame('test-key', $config->pusherKey);
        self::assertSame('test-secret', $config->pusherSecret);
        self::assertSame('test-id', $config->pusherId);
        self::assertSame('eu', $config->pusherCluster);
        self::assertFalse($config->pusherUseTls);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{pusherKey: non-empty-string, pusherSecret: non-empty-string, pusherId: non-empty-string, pusherCluster?: non-empty-string, pusherUseTls?: bool} $input */
            return get_object_vars(new BroadcastPusherConfig(...$input));
        });
    }
}
