<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Filesystem\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Filesystem\Data\Contract\FilesystemFlysystemLocalConfigContract;
use Valkyrja\Filesystem\Data\FilesystemFlysystemLocalConfig;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_combine;
use function array_keys;
use function array_map;
use function ucfirst;

final class FilesystemFlysystemLocalConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.data.filesystem-local-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(
            FilesystemFlysystemLocalConfigContract::class,
            new FilesystemFlysystemLocalConfig()
        );
    }

    public function testDefaults(): void
    {
        self::assertSame('/storage/app', new FilesystemFlysystemLocalConfig()->flysystemLocalPath);
    }

    public function testCustomValuesAreStored(): void
    {
        self::assertSame(
            '/storage/test',
            new FilesystemFlysystemLocalConfig(flysystemLocalPath: '/storage/test')->flysystemLocalPath
        );
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{localPath: non-empty-string} $input */
            $names  = array_map(static fn (string $name): string => 'flysystem' . ucfirst($name), array_keys($input));
            $config = new FilesystemFlysystemLocalConfig(...array_combine($names, $input));

            return [
                'localPath' => $config->flysystemLocalPath,
            ];
        });
    }
}
