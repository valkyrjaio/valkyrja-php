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
use Valkyrja\Filesystem\Data\Contract\FilesystemFlysystemS3ConfigContract;
use Valkyrja\Filesystem\Data\FilesystemFlysystemS3Config;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_combine;
use function array_keys;
use function array_map;
use function ucfirst;

final class FilesystemFlysystemS3ConfigTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.data.filesystem-s3-config.construct');
    }

    public function testImplementsContract(): void
    {
        self::assertInstanceOf(FilesystemFlysystemS3ConfigContract::class, new FilesystemFlysystemS3Config());
    }

    public function testDefaults(): void
    {
        $config = new FilesystemFlysystemS3Config();

        self::assertSame('s3-key', $config->flysystemS3Key);
        self::assertSame('s3-secret', $config->flysystemS3Secret);
        self::assertSame('us-east-1', $config->flysystemS3Region);
        self::assertSame('latest', $config->flysystemS3Version);
        self::assertSame('s3-bucket', $config->flysystemS3Bucket);
        self::assertSame('', $config->flysystemS3Prefix);
        self::assertSame([], $config->flysystemS3Options);
    }

    public function testCustomValuesAreStored(): void
    {
        $config = new FilesystemFlysystemS3Config(
            flysystemS3Key: 'test-key',
            flysystemS3Secret: 'test-secret',
            flysystemS3Region: 'eu-west-1',
            flysystemS3Version: '2006-03-01',
            flysystemS3Bucket: 'test-bucket',
            flysystemS3Prefix: 'test:',
            flysystemS3Options: ['test' => true],
        );

        self::assertSame('test-key', $config->flysystemS3Key);
        self::assertSame('test-secret', $config->flysystemS3Secret);
        self::assertSame('eu-west-1', $config->flysystemS3Region);
        self::assertSame('2006-03-01', $config->flysystemS3Version);
        self::assertSame('test-bucket', $config->flysystemS3Bucket);
        self::assertSame('test:', $config->flysystemS3Prefix);
        self::assertSame(['test' => true], $config->flysystemS3Options);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{s3Key?: non-empty-string, s3Secret?: non-empty-string, s3Region?: non-empty-string, s3Version?: non-empty-string, s3Bucket?: non-empty-string, s3Prefix?: string, s3Options?: array<array-key, mixed>} $input */
            $names  = array_map(static fn (string $name): string => 'flysystem' . ucfirst($name), array_keys($input));
            $config = new FilesystemFlysystemS3Config(...array_combine($names, $input));

            return [
                's3Key'     => $config->flysystemS3Key,
                's3Secret'  => $config->flysystemS3Secret,
                's3Region'  => $config->flysystemS3Region,
                's3Version' => $config->flysystemS3Version,
                's3Bucket'  => $config->flysystemS3Bucket,
                's3Prefix'  => $config->flysystemS3Prefix,
                's3Options' => $config->flysystemS3Options,
            ];
        });
    }
}
