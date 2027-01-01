<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Directory;

use Closure;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function is_array;
use function is_string;

final class DirectoryTest extends TestCase
{
    use VectorTrait;

    /**
     * The static paths of the Directory before the test, restored after it.
     *
     * @var array<string, string>
     */
    private array $original = [];

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAppPathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.app-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBasePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.base-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDataPathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.data-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFrameworkStorageCachePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.framework-storage-cache-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFrameworkStoragePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.framework-storage-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideLogsStoragePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.logs-storage-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublicPathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.public-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideResourcesPathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.resources-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSrcPathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.src-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideStoragePathVectors(): array
    {
        return VectorLoaderFixture::provide('application.directory.directory.storage-path');
    }

    /**
     * @return array<string, array{Closure(string|null): string, non-empty-string}>
     */
    public static function providePaths(): array
    {
        return [
            'base'                    => [Directory::basePath(...), '/srv/app'],
            'app'                     => [Directory::appPath(...), '/srv/app/app'],
            'data'                    => [Directory::dataPath(...), '/srv/app/data'],
            'env'                     => [Directory::envPath(...), '/srv/app/env'],
            'public'                  => [Directory::publicPath(...), '/srv/app/public'],
            'resources'               => [Directory::resourcesPath(...), '/srv/app/resources'],
            'src'                     => [Directory::srcPath(...), '/srv/app/src'],
            'storage'                 => [Directory::storagePath(...), '/srv/app/storage'],
            'framework storage'       => [Directory::frameworkStoragePath(...), '/srv/app/storage/framework'],
            'framework storage cache' => [Directory::frameworkStorageCachePath(...), '/srv/app/storage/framework/cache'],
            'logs storage'            => [Directory::logsStoragePath(...), '/srv/app/storage/logs'],
            'tests'                   => [Directory::testsPath(...), '/srv/app/tests'],
            'vendor'                  => [Directory::vendorPath(...), '/srv/app/vendor'],
        ];
    }

    /**
     * Set the base path and each changed segment that a vector input names.
     *
     * @param array<string, mixed> $input The vector input
     */
    private static function useDirectory(array $input): void
    {
        Directory::$basePath = (string) $input['basePath'];

        $segments = is_array($input['segments'] ?? null) ? $input['segments'] : [];

        foreach ($segments as $name => $value) {
            match ($name) {
                'srcPath'              => Directory::$srcPath              = (string) $value,
                'storagePath'          => Directory::$storagePath          = (string) $value,
                'frameworkStoragePath' => Directory::$frameworkStoragePath = (string) $value,
                'cacheStoragePath'     => Directory::$cacheStoragePath     = (string) $value,
                default                => throw new LogicException("No Directory segment `$name`"),
            };
        }
    }

    /**
     * Get the path argument of a vector input.
     *
     * @param array<string, mixed> $input The vector input
     */
    private static function pathOf(array $input): string|null
    {
        return is_string($input['path'] ?? null) ? $input['path'] : null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setUp(): void
    {
        $this->original = [
            'basePath'             => Directory::$basePath,
            'srcPath'              => Directory::$srcPath,
            'storagePath'          => Directory::$storagePath,
            'frameworkStoragePath' => Directory::$frameworkStoragePath,
            'cacheStoragePath'     => Directory::$cacheStoragePath,
        ];

        // A parallel run gives each process another storage path, and the tests expect the default
        Directory::$storagePath = 'storage';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function tearDown(): void
    {
        Directory::$basePath             = $this->original['basePath'];
        Directory::$srcPath              = $this->original['srcPath'];
        Directory::$storagePath          = $this->original['storagePath'];
        Directory::$frameworkStoragePath = $this->original['frameworkStoragePath'];
        Directory::$cacheStoragePath     = $this->original['cacheStoragePath'];
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideAppPathVectors')]
    public function testAppPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::appPath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBasePathVectors')]
    public function testBasePathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::basePath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDataPathVectors')]
    public function testDataPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::dataPath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideFrameworkStorageCachePathVectors')]
    public function testFrameworkStorageCachePathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::frameworkStorageCachePath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideFrameworkStoragePathVectors')]
    public function testFrameworkStoragePathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::frameworkStoragePath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideLogsStoragePathVectors')]
    public function testLogsStoragePathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::logsStoragePath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePathVectors')]
    public function testPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            return Directory::path(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublicPathVectors')]
    public function testPublicPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::publicPath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideResourcesPathVectors')]
    public function testResourcesPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::resourcesPath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSrcPathVectors')]
    public function testSrcPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::srcPath(self::pathOf($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideStoragePathVectors')]
    public function testStoragePathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            self::useDirectory($input);

            return Directory::storagePath(self::pathOf($input));
        });
    }

    /**
     * @param Closure(string|null): string $path     The path helper
     * @param non-empty-string             $expected The directory that the README documents for it
     */
    #[DataProvider('providePaths')]
    public function testEachPathIsInsideTheBasePath(Closure $path, string $expected): void
    {
        Directory::$basePath = '/srv/app';

        self::assertSame($expected, $path(null));
        self::assertSame($expected . '/file.txt', $path('file.txt'));
        self::assertSame($expected . '/sub/file.txt', $path('/sub/file.txt'));
    }

    public function testPathPutsASlashInFrontOfARelativePathOnly(): void
    {
        self::assertSame('/file.txt', Directory::path('file.txt'));
        self::assertSame('/file.txt', Directory::path('/file.txt'));
        self::assertSame('', Directory::path(''));
        self::assertSame('', Directory::path());
    }
}
