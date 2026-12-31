<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Constant\ApplicationInfo;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Provider\ApplicationComponentProvider;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Config service.
 */
final class ConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('application.data.config.construct');
    }

    public function testDefault(): void
    {
        $data = new Config();

        self::assertSame('production', $data->environment);
        self::assertSame(ApplicationInfo::VERSION, $data->version);
        self::assertFalse($data->debugMode);
        self::assertNotEmpty($data->providers);
        self::assertInstanceOf(ApplicationComponentProvider::class, $data->providers[0]);
        self::assertSame('UTC', $data->timezone);
        self::assertSame('', $data->key);
        self::assertSame('valkyrja', $data->applicationName);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $config = new Config(...ConfigVectorFixture::arguments($input));

            return ConfigVectorFixture::project($config);
        });
    }
}
