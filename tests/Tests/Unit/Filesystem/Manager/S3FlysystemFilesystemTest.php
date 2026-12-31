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

use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\FlysystemFilesystem;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class S3FlysystemFilesystemTest extends TestCase
{
    protected MockObject&FilesystemOperator $flysystem;

    protected S3FlysystemFilesystem $filesystem;

    protected function setUp(): void
    {
        $this->flysystem  = $this->createMock(FilesystemOperator::class);
        $this->filesystem = new S3FlysystemFilesystem($this->flysystem);
    }

    public function testInstanceOfContract(): void
    {
        $this->flysystem->expects($this->never())->method('has');

        self::assertInstanceOf(FilesystemContract::class, $this->filesystem);
    }

    public function testExtendsFlysystemFilesystem(): void
    {
        $this->flysystem->expects($this->never())->method('has');

        self::assertInstanceOf(FlysystemFilesystem::class, $this->filesystem);
    }

    public function testGetFlysystemReturnsOperator(): void
    {
        $this->flysystem->expects($this->never())->method('has');

        self::assertSame($this->flysystem, $this->filesystem->getFlysystem());
    }

    public function testAChangeToADirectoryReturnsFalse(): void
    {
        $this->flysystem->method('has')->willReturn(true);
        $this->flysystem->method('fileExists')->willReturn(false);
        $this->flysystem->expects($this->never())->method('move');
        $this->flysystem->expects($this->never())->method('setVisibility');

        self::assertFalse($this->filesystem->rename('dir', 'moved'));
        self::assertFalse($this->filesystem->setVisibility('dir', Visibility::PRIVATE));
        self::assertFalse($this->filesystem->setVisibilityPublic('dir'));
        self::assertFalse($this->filesystem->setVisibilityPrivate('dir'));
    }

    public function testAFileCanBeRenamedAndChangeItsVisibility(): void
    {
        $this->flysystem->method('fileExists')->willReturn(true);
        $this->flysystem->expects($this->once())->method('move')->with('a.txt', 'b.txt');
        $this->flysystem->expects($this->once())->method('setVisibility')->with('a.txt', Visibility::PRIVATE->value);

        self::assertTrue($this->filesystem->rename('a.txt', 'b.txt'));
        self::assertTrue($this->filesystem->setVisibility('a.txt', Visibility::PRIVATE));
    }
}
