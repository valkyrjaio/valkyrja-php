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
use Valkyrja\Broadcast\Data\BroadcastLogConfig;
use Valkyrja\Broadcast\Data\Contract\BroadcastLogConfigContract;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\NullLogger;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class BroadcastLogConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.broadcast-log-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(BroadcastLogConfigContract::class, new BroadcastLogConfig());
    }

    public function testDefaults(): void
    {
        self::assertSame(LoggerContract::class, new BroadcastLogConfig()->broadcastLogLogger);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(PsrLogger::class, new BroadcastLogConfig(broadcastLogLogger: PsrLogger::class)->broadcastLogLogger);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{broadcastLogLogger?: 'NullLogger'} $input */
            $config = isset($input['broadcastLogLogger'])
                ? new BroadcastLogConfig(broadcastLogLogger: match ($input['broadcastLogLogger']) {
                    'NullLogger' => NullLogger::class,
                })
                : new BroadcastLogConfig();

            return ['broadcastLogLogger' => new ReflectionClass($config->broadcastLogLogger)->getShortName()];
        });
    }
}
