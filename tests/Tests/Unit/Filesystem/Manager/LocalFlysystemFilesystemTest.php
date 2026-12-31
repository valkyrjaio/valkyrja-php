<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Filesystem\Manager;

use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\FlysystemFilesystem;
use Valkyrja\Filesystem\Manager\LocalFlysystemFilesystem;
use Valkyrja\Tests\Fixtures\Filesystem\FilesystemVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;
use function dirname;

final class LocalFlysystemFilesystemTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCopyVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.copy');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.create-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.delete');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.delete-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideExistsVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.exists');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideListContentsVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.list-contents');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMetadataVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.metadata');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMimetypeVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.mimetype');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.put');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.put-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideReadVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.read');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRenameVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.rename');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.set-visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPrivateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.set-visibility-private');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPublicVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.set-visibility-public');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSizeVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.size');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideTimestampVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.timestamp');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.update');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.update-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.write');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.local-filesystem.write-stream');
    }

    /**
     * Run the steps of a vector input on a new filesystem over a temporary directory.
     *
     * @return list<mixed>
     */
    private static function runVector(mixed $input): array
    {
        /** @var array{seed?: list<array{path: string, fixture: string, modified?: int}>, steps: list<array{call: string, args?: list<mixed>}>} $input */
        $root = FilesystemVectorFixture::createRoot();

        try {
            return FilesystemVectorFixture::run(FilesystemVectorFixture::local($root, $input['seed'] ?? []), $input['steps'], $input['seed'] ?? []);
        } finally {
            new Filesystem(new LocalFilesystemAdapter(dirname($root)))->deleteDirectory(basename($root));
        }
    }

    public function testInstanceOfContract(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new LocalFlysystemFilesystem($flysystem);

        self::assertInstanceOf(FilesystemContract::class, $filesystem);
    }

    public function testExtendsFlysystemFilesystem(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new LocalFlysystemFilesystem($flysystem);

        self::assertInstanceOf(FlysystemFilesystem::class, $filesystem);
    }

    public function testGetFlysystemReturnsOperator(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new LocalFlysystemFilesystem($flysystem);

        self::assertSame($flysystem, $filesystem->getFlysystem());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCopyVectors')]
    public function testCopyVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateDirVectors')]
    public function testCreateDirVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDeleteVectors')]
    public function testDeleteVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDeleteDirVectors')]
    public function testDeleteDirVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideExistsVectors')]
    public function testExistsVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideListContentsVectors')]
    public function testListContentsVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideMetadataVectors')]
    public function testMetadataVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideMimetypeVectors')]
    public function testMimetypeVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePutVectors')]
    public function testPutVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePutStreamVectors')]
    public function testPutStreamVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideReadVectors')]
    public function testReadVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRenameVectors')]
    public function testRenameVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetVisibilityVectors')]
    public function testSetVisibilityVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetVisibilityPrivateVectors')]
    public function testSetVisibilityPrivateVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetVisibilityPublicVectors')]
    public function testSetVisibilityPublicVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSizeVectors')]
    public function testSizeVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideTimestampVectors')]
    public function testTimestampVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideUpdateVectors')]
    public function testUpdateVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideUpdateStreamVectors')]
    public function testUpdateStreamVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideVisibilityVectors')]
    public function testVisibilityVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWriteVectors')]
    public function testWriteVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWriteStreamVectors')]
    public function testWriteStreamVectors(array $case): void
    {
        self::assertVector($case, self::runVector(...));
    }
}
