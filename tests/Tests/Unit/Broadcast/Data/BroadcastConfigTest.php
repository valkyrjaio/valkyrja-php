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
use ReflectionClass;
use Valkyrja\Broadcast\Broadcaster\LogBroadcaster;
use Valkyrja\Broadcast\Broadcaster\NullBroadcaster;
use Valkyrja\Broadcast\Broadcaster\PusherBroadcaster;
use Valkyrja\Broadcast\Data\BroadcastConfig;
use Valkyrja\Broadcast\Data\Contract\BroadcastConfigContract;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class BroadcastConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.broadcast-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(BroadcastConfigContract::class, new BroadcastConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(PusherBroadcaster::class, new BroadcastConfig()->defaultBroadcaster);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(
            NullBroadcaster::class,
            new BroadcastConfig(defaultBroadcaster: NullBroadcaster::class)->defaultBroadcaster
        );
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{defaultBroadcaster: 'LogBroadcaster'|'NullBroadcaster'} $input */
            $config = new BroadcastConfig(defaultBroadcaster: match ($input['defaultBroadcaster']) {
                'LogBroadcaster'  => LogBroadcaster::class,
                'NullBroadcaster' => NullBroadcaster::class,
            });

            return ['defaultBroadcaster' => new ReflectionClass($config->defaultBroadcaster)->getShortName()];
        });
    }
}
