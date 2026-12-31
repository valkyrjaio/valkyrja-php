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
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\FlysystemFilesystem;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class S3FlysystemFilesystemTest extends TestCase
{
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
}
