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

use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\FlysystemFilesystem;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Tests\Fixtures\Filesystem\FilesystemVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class S3FlysystemFilesystemTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCopyVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.copy');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.create-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.delete');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.delete-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideListContentsVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.list-contents');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.put');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.put-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRenameVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.rename');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.set-visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPrivateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.set-visibility-private');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPublicVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.set-visibility-public');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.update');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.update-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.write');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.s3-filesystem.write-stream');
    }

    /**
     * Run the steps of a vector input on a new filesystem that holds its seed.
     *
     * @return list<mixed>
     */
    private static function runVector(mixed $input): array
    {
        /** @var array{seed?: list<array{path: string, fixture: string, modified?: int}>, pageSize?: int, copyFails?: string, steps: list<array{call: string, args?: list<mixed>}>} $input */
        return FilesystemVectorFixture::run(FilesystemVectorFixture::s3($input), $input['steps'], $input['seed'] ?? []);
    }

    public function testInstanceOfContract(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new S3FlysystemFilesystem($flysystem, self::createStub(FilesystemAdapter::class));

        self::assertInstanceOf(FilesystemContract::class, $filesystem);
    }

    public function testExtendsFlysystemFilesystem(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new S3FlysystemFilesystem($flysystem, self::createStub(FilesystemAdapter::class));

        self::assertInstanceOf(FlysystemFilesystem::class, $filesystem);
    }

    public function testGetFlysystemReturnsOperator(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new S3FlysystemFilesystem($flysystem, self::createStub(FilesystemAdapter::class));

        self::assertSame($flysystem, $filesystem->getFlysystem());
    }

    public function testAVisibilityChangeOfADirectoryReturnsFalse(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new S3FlysystemFilesystem($flysystem, self::createStub(FilesystemAdapter::class));

        $flysystem->method('has')->willReturn(true);
        $flysystem->method('fileExists')->willReturn(false);
        $flysystem->expects($this->never())->method('setVisibility');

        self::assertFalse($filesystem->setVisibility('dir', Visibility::PRIVATE));
        self::assertFalse($filesystem->setVisibilityPublic('dir'));
        self::assertFalse($filesystem->setVisibilityPrivate('dir'));
    }

    public function testAFileCanBeRenamedAndChangeItsVisibility(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new S3FlysystemFilesystem($flysystem, self::createStub(FilesystemAdapter::class));

        $flysystem->method('fileExists')->willReturn(true);
        $flysystem->expects($this->once())->method('move')->with('a.txt', 'b.txt');
        $flysystem->expects($this->once())->method('setVisibility')->with('a.txt', Visibility::PRIVATE->value);

        self::assertTrue($filesystem->rename('a.txt', 'b.txt'));
        self::assertTrue($filesystem->setVisibility('a.txt', Visibility::PRIVATE));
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
    #[DataProvider('provideListContentsVectors')]
    public function testListContentsVectors(array $case): void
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
