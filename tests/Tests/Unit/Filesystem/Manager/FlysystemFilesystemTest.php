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

use League\Flysystem\DirectoryListing;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\FlysystemFilesystem;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function fclose;
use function fopen;

final class FlysystemFilesystemTest extends TestCase
{
    public function testInstanceOfContract(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        self::assertInstanceOf(FilesystemContract::class, $filesystem);
    }

    public function testGetFlysystemReturnsOperator(): void
    {
        $flysystem  = self::createStub(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        self::assertSame($flysystem, $filesystem->getFlysystem());
    }

    /**
     * @throws FilesystemException
     */
    public function testExistsReturnsTrueWhenFileExists(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('test.txt')
            ->willReturn(true);

        self::assertTrue($filesystem->exists('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testExistsReturnsFalseWhenFileDoesNotExist(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('test.txt')
            ->willReturn(false);

        self::assertFalse($filesystem->exists('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testReadReturnsFileContents(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('read')
            ->with('test.txt')
            ->willReturn('file contents');

        self::assertSame('file contents', $filesystem->read('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testReadThrowsExceptionOnFailure(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('read')
            ->with('test.txt')
            ->willThrowException(UnableToReadFile::fromLocation('test.txt'));

        $this->expectException(FilesystemException::class);

        $filesystem->read('test.txt');
    }

    /**
     * @throws FilesystemException
     */
    public function testWriteWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('write')
            ->with('test.txt', 'contents');

        self::assertTrue($filesystem->write('test.txt', 'contents'));
    }

    /**
     * @throws FilesystemException
     */
    public function testWriteStreamWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $resource = fopen('php://memory', 'r');

        $flysystem
            ->expects($this->once())
            ->method('writeStream')
            ->with('test.txt', $resource);

        self::assertTrue($filesystem->writeStream('test.txt', $resource));

        fclose($resource);
    }

    /**
     * @throws FilesystemException
     */
    public function testUpdateWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('test.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('write')
            ->with('test.txt', 'updated contents');

        self::assertTrue($filesystem->update('test.txt', 'updated contents'));
    }

    /**
     * @throws FilesystemException
     */
    public function testUpdateStreamWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $resource = fopen('php://memory', 'r');

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('test.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('writeStream')
            ->with('test.txt', $resource);

        self::assertTrue($filesystem->updateStream('test.txt', $resource));

        fclose($resource);
    }

    /**
     * @throws FilesystemException
     */
    public function testPutWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('write')
            ->with('test.txt', 'contents');

        self::assertTrue($filesystem->put('test.txt', 'contents'));
    }

    /**
     * @throws FilesystemException
     */
    public function testPutStreamWritesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $resource = fopen('php://memory', 'r');

        $flysystem
            ->expects($this->once())
            ->method('writeStream')
            ->with('test.txt', $resource);

        self::assertTrue($filesystem->putStream('test.txt', $resource));

        fclose($resource);
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameMovesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('old.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('move')
            ->with('old.txt', 'new.txt');

        self::assertTrue($filesystem->rename('old.txt', 'new.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testCopyCopiesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileExists')
            ->with('source.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('copy')
            ->with('source.txt', 'destination.txt');

        self::assertTrue($filesystem->copy('source.txt', 'destination.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testDeleteDeletesFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->method('fileExists')->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('delete')
            ->with('test.txt');

        self::assertTrue($filesystem->delete('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataReturnsWhatTheAdapterKnows(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->expects($this->once())->method('fileSize')->with('test.txt')->willReturn(1024);
        $flysystem->expects($this->once())->method('mimeType')->with('test.txt')->willReturn('text/plain');
        $flysystem->expects($this->once())->method('visibility')->with('test.txt')->willReturn('private');

        self::assertSame(
            ['mimetype' => 'text/plain', 'size' => 1024, 'visibility' => 'private'],
            $filesystem->metadata('test.txt')
        );
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataHoldsNullForAMimetypeTheAdapterCannotTell(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->expects($this->once())->method('fileSize')->willReturn(0);
        $flysystem->expects($this->once())->method('visibility')->willReturn('public');
        $flysystem->expects($this->once())->method('mimeType')
            ->willThrowException(UnableToRetrieveMetadata::mimeType('test.zzz'));

        self::assertSame(
            ['mimetype' => null, 'size' => 0, 'visibility' => 'public'],
            $filesystem->metadata('test.zzz')
        );
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['denied', null])]
    #[TestWith(['', new RuntimeException('denied')])]
    public function testMetadataThrowsWhenARequestForTheMimetypeFails(string $reason, RuntimeException|null $cause): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $failure = UnableToRetrieveMetadata::mimeType('test.txt', $reason, $cause);

        $flysystem->expects($this->once())->method('fileSize')->willReturn(1024);
        $flysystem->expects($this->once())->method('mimeType')->willThrowException($failure);

        $this->expectExceptionObject($failure);

        $filesystem->metadata('test.txt');
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataThrowsWhenARequestForTheVisibilityFails(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $failure = UnableToRetrieveMetadata::visibility('test.txt', 'denied', new RuntimeException('denied'));

        $flysystem->expects($this->once())->method('fileSize')->willReturn(1024);
        $flysystem->expects($this->once())->method('mimeType')->willReturn('text/plain');
        $flysystem->expects($this->once())->method('visibility')->willThrowException($failure);

        $this->expectExceptionObject($failure);

        $filesystem->metadata('test.txt');
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataThrowsForAMissingFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->expects($this->once())->method('fileSize')
            ->willThrowException(UnableToRetrieveMetadata::fileSize('missing.txt'));

        $this->expectException(UnableToRetrieveMetadata::class);

        $filesystem->metadata('missing.txt');
    }

    /**
     * @throws FilesystemException
     */
    public function testAChangeToAMissingFileReturnsFalse(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->method('fileExists')->willReturn(false);
        $flysystem->expects($this->exactly(3))->method('has')->with('missing.txt')->willReturn(false);
        $flysystem->expects($this->never())->method('move');
        $flysystem->expects($this->never())->method('copy');
        $flysystem->expects($this->never())->method('setVisibility');

        self::assertFalse($filesystem->rename('missing.txt', 'new.txt'));
        self::assertFalse($filesystem->copy('missing.txt', 'new.txt'));
        self::assertFalse($filesystem->setVisibility('missing.txt', Visibility::PRIVATE));
        self::assertFalse($filesystem->setVisibilityPublic('missing.txt'));
        self::assertFalse($filesystem->setVisibilityPrivate('missing.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testMimetypeReturnsMimeType(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('mimeType')
            ->with('test.txt')
            ->willReturn('text/plain');

        self::assertSame('text/plain', $filesystem->mimetype('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testSizeReturnsFileSize(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('fileSize')
            ->with('test.txt')
            ->willReturn(1024);

        self::assertSame(1024, $filesystem->size('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testTimestampReturnsLastModified(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('lastModified')
            ->with('test.txt')
            ->willReturn(1234567890);

        self::assertSame(1234567890, $filesystem->timestamp('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testVisibilityReturnsVisibility(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('visibility')
            ->with('test.txt')
            ->willReturn('public');

        self::assertSame(Visibility::PUBLIC, $filesystem->visibility('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testSetVisibilitySetsVisibility(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('has')
            ->with('test.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('setVisibility')
            ->with('test.txt', 'public');

        self::assertTrue($filesystem->setVisibility('test.txt', Visibility::PUBLIC));
    }

    /**
     * @throws FilesystemException
     */
    public function testSetVisibilityPublicSetsPublicVisibility(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('has')
            ->with('test.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('setVisibility')
            ->with('test.txt', 'public');

        self::assertTrue($filesystem->setVisibilityPublic('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testSetVisibilityPrivateSetsPrivateVisibility(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('has')
            ->with('test.txt')
            ->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('setVisibility')
            ->with('test.txt', 'private');

        self::assertTrue($filesystem->setVisibilityPrivate('test.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testCreateDirCreatesDirectory(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem
            ->expects($this->once())
            ->method('createDirectory')
            ->with('my-directory');

        self::assertTrue($filesystem->createDir('my-directory'));
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testCreateDirReportsWhetherTheDirectoryExistsAfterAFailure(bool $existsNow): void
    {
        $flysystem = self::createStub(FilesystemOperator::class);
        $flysystem->method('directoryExists')->willReturn(false, $existsNow);
        $flysystem->method('createDirectory')->willThrowException(UnableToCreateDirectory::atLocation('my-directory'));

        self::assertSame($existsNow, new FlysystemFilesystem($flysystem)->createDir('my-directory'));
    }

    /**
     * @throws FilesystemException
     */
    public function testDeleteDirDeletesDirectory(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->method('directoryExists')->willReturn(true);
        $flysystem
            ->expects($this->once())
            ->method('deleteDirectory')
            ->with('my-directory');

        self::assertTrue($filesystem->deleteDir('my-directory'));
    }

    /**
     * @throws FilesystemException
     */
    public function testListContentsReturnsDirectoryContents(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $fileAttributes = new FileAttributes('test.txt');
        $listing        = new DirectoryListing([$fileAttributes]);

        $flysystem
            ->expects($this->once())
            ->method('listContents')
            ->with('', false)
            ->willReturn($listing);

        $contents = $filesystem->listContents();

        self::assertCount(1, $contents);
    }

    /**
     * @throws FilesystemException
     */
    public function testListContentsWithDirectoryAndRecursive(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $listing = new DirectoryListing([]);

        $flysystem
            ->expects($this->once())
            ->method('listContents')
            ->with('my-directory', true)
            ->willReturn($listing);

        $contents = $filesystem->listContents('my-directory', true);

        self::assertSame([], $contents);
    }

    /**
     * @throws FilesystemException
     */
    public function testAWriteKeepsAnExistingFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $resource = fopen('php://memory', 'r');

        $flysystem->expects($this->exactly(2))->method('fileExists')->with('test.txt')->willReturn(true);
        $flysystem->expects($this->never())->method('write');
        $flysystem->expects($this->never())->method('writeStream');

        self::assertFalse($filesystem->write('test.txt', 'new'));
        self::assertFalse($filesystem->writeStream('test.txt', $resource));

        fclose($resource);
    }

    /**
     * @throws FilesystemException
     */
    public function testAnUpdateCreatesNoFile(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $resource = fopen('php://memory', 'r');

        $flysystem->expects($this->exactly(2))->method('fileExists')->with('test.txt')->willReturn(false);
        $flysystem->expects($this->never())->method('write');
        $flysystem->expects($this->never())->method('writeStream');

        self::assertFalse($filesystem->update('test.txt', 'new'));
        self::assertFalse($filesystem->updateStream('test.txt', $resource));

        fclose($resource);
    }

    /**
     * @throws FilesystemException
     */
    public function testAMoveOntoADirectoryReturnsFalse(): void
    {
        $flysystem  = $this->createMock(FilesystemOperator::class);
        $filesystem = new FlysystemFilesystem($flysystem);

        $flysystem->method('has')->willReturn(true);
        $flysystem->method('fileExists')->willReturn(true);
        $flysystem->expects($this->exactly(2))->method('directoryExists')->with('dir')->willReturn(true);
        $flysystem->expects($this->never())->method('move');
        $flysystem->expects($this->never())->method('copy');

        self::assertFalse($filesystem->rename('test.txt', 'dir'));
        self::assertFalse($filesystem->copy('test.txt', 'dir'));
    }

    public function testMimetypeThrowsForTheRoot(): void
    {
        $flysystem = $this->createMock(FilesystemOperator::class);
        $flysystem->expects($this->never())->method('mimeType');

        $this->expectException(UnableToRetrieveMetadata::class);

        new FlysystemFilesystem($flysystem)->mimetype('');
    }
}
