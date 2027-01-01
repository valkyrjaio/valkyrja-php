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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Filesystem\Data\InMemoryFile;
use Valkyrja\Filesystem\Data\InMemoryMetadata;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\InMemoryFilesystem;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemResourceReadException;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemUnableToReadContentsException;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemUnableToRetrieveMetadataException;
use Valkyrja\Tests\Fixtures\Filesystem\FilesystemVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_column;
use function array_filter;
use function fclose;
use function fopen;
use function fwrite;
use function rewind;
use function rtrim;
use function sort;
use function str_repeat;
use function stream_set_blocking;
use function stream_socket_pair;

use const STREAM_PF_UNIX;
use const STREAM_SOCK_STREAM;

final class InMemoryFilesystemTest extends TestCase
{
    use VectorTrait;

    protected InMemoryFilesystem $filesystem;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCopyVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.copy');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.create-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.delete');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteDirVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.delete-dir');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideExistsVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.exists');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideListContentsVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.list-contents');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMetadataVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.metadata');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMimetypeVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.mimetype');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.put');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePutStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.put-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideReadVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.read');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRenameVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.rename');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.set-visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPrivateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.set-visibility-private');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVisibilityPublicVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.set-visibility-public');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSizeVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.size');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideTimestampVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.timestamp');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.update');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideUpdateStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.update-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideVisibilityVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.visibility');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.write');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteStreamVectors(): array
    {
        return VectorLoaderFixture::provide('filesystem.manager.in-memory-filesystem.write-stream');
    }

    /**
     * Run the steps of a vector input on a new filesystem that holds the seed.
     *
     * @return list<mixed>
     */
    private static function runVector(mixed $input): array
    {
        /** @var array{seed?: list<array{path: string, fixture: string, modified?: int}>, steps: list<array{call: string, args?: list<mixed>}>} $input */
        return FilesystemVectorFixture::run(FilesystemVectorFixture::inMemory($input['seed'] ?? []), $input['steps'], $input['seed'] ?? []);
    }

    /**
     * Run the steps of a vector input on a new filesystem that the input constructs.
     *
     * @return list<mixed>
     */
    private static function runConstructVector(mixed $input): array
    {
        /** @var array{files: list<array{path: string, contents: string, metadata?: array{mimetype: string, size: int, visibility: string}}>, steps: list<array{call: string, args?: list<mixed>}>} $input */
        return FilesystemVectorFixture::runConstructed(FilesystemVectorFixture::inMemoryFromFiles($input['files']), $input['steps']);
    }

    protected function setUp(): void
    {
        $this->filesystem = new InMemoryFilesystem();
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(FilesystemContract::class, $this->filesystem);
    }

    public function testConstructorWithFiles(): void
    {
        $file       = new InMemoryFile('test.txt', 'contents');
        $filesystem = new InMemoryFilesystem($file);

        self::assertTrue($filesystem->exists('test.txt'));
        self::assertSame('contents', $filesystem->read('test.txt'));
    }

    public function testExistsReturnsFalseForNonExistentFile(): void
    {
        self::assertFalse($this->filesystem->exists('non-existent.txt'));
    }

    public function testExistsReturnsTrueForExistingFile(): void
    {
        $this->filesystem->write('test.txt', 'contents');

        self::assertTrue($this->filesystem->exists('test.txt'));
    }

    public function testReadReturnsFileContents(): void
    {
        $this->filesystem->write('test.txt', 'file contents');

        self::assertSame('file contents', $this->filesystem->read('test.txt'));
    }

    public function testReadThrowsExceptionForNonExistentFile(): void
    {
        $this->expectException(FilesystemUnableToReadContentsException::class);

        $this->filesystem->read('non-existent.txt');
    }

    public function testWriteCreatesFile(): void
    {
        $result = $this->filesystem->write('test.txt', 'contents');

        self::assertTrue($result);
        self::assertTrue($this->filesystem->exists('test.txt'));
        self::assertSame('contents', $this->filesystem->read('test.txt'));
    }

    public function testWriteStreamCreatesFile(): void
    {
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, 'stream contents');
        rewind($resource);

        $result = $this->filesystem->writeStream('test.txt', $resource);

        self::assertTrue($result);
        self::assertTrue($this->filesystem->exists('test.txt'));
        self::assertSame('stream contents', $this->filesystem->read('test.txt'));

        fclose($resource);
    }

    public function testWriteStreamThrowsExceptionOnReadFailure(): void
    {
        $filesystem = new class extends InMemoryFilesystem {
            protected function readFromResource($resource, int $length): string|false
            {
                return false;
            }
        };

        $resource = fopen('php://memory', 'r+');

        $this->expectException(FilesystemResourceReadException::class);
        $this->expectExceptionMessage('Failed to read provided resource');

        try {
            $filesystem->writeStream('test.txt', $resource);
        } finally {
            fclose($resource);
        }
    }

    public function testUpdateUpdatesFile(): void
    {
        $this->filesystem->write('test.txt', 'original');
        $result = $this->filesystem->update('test.txt', 'updated');

        self::assertTrue($result);
        self::assertSame('updated', $this->filesystem->read('test.txt'));
    }

    public function testUpdateStreamUpdatesFile(): void
    {
        $this->filesystem->write('test.txt', 'original');

        $resource = fopen('php://memory', 'r+');
        fwrite($resource, 'updated stream');
        rewind($resource);

        $result = $this->filesystem->updateStream('test.txt', $resource);

        self::assertTrue($result);
        self::assertSame('updated stream', $this->filesystem->read('test.txt'));

        fclose($resource);
    }

    public function testPutCreatesOrUpdatesFile(): void
    {
        $result1 = $this->filesystem->put('test.txt', 'contents');

        self::assertTrue($result1);
        self::assertSame('contents', $this->filesystem->read('test.txt'));

        $result2 = $this->filesystem->put('test.txt', 'updated');

        self::assertTrue($result2);
        self::assertSame('updated', $this->filesystem->read('test.txt'));
    }

    public function testPutStreamCreatesOrUpdatesFile(): void
    {
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, 'stream contents');
        rewind($resource);

        $result = $this->filesystem->putStream('test.txt', $resource);

        self::assertTrue($result);
        self::assertSame('stream contents', $this->filesystem->read('test.txt'));

        fclose($resource);
    }

    public function testRenameMovesFile(): void
    {
        $this->filesystem->write('old.txt', 'contents');

        $result = $this->filesystem->rename('old.txt', 'new.txt');

        self::assertTrue($result);
        self::assertFalse($this->filesystem->exists('old.txt'));
        self::assertTrue($this->filesystem->exists('new.txt'));
        self::assertSame('contents', $this->filesystem->read('new.txt'));
    }

    public function testRenameReplacesTheFileAtTheNewPath(): void
    {
        $this->filesystem->write('old.txt', 'old contents');
        $this->filesystem->write('new.txt', 'new contents');

        $result = $this->filesystem->rename('old.txt', 'new.txt');

        self::assertTrue($result);
        self::assertSame('old contents', $this->filesystem->read('new.txt'));
    }

    public function testRenameReturnsFalseWhenSourceDoesNotExist(): void
    {
        $result = $this->filesystem->rename('non-existent.txt', 'new.txt');

        self::assertFalse($result);
    }

    public function testCopyCopiesFile(): void
    {
        $this->filesystem->write('source.txt', 'contents');

        $result = $this->filesystem->copy('source.txt', 'destination.txt');

        self::assertTrue($result);
        self::assertTrue($this->filesystem->exists('source.txt'));
        self::assertTrue($this->filesystem->exists('destination.txt'));
        self::assertSame('contents', $this->filesystem->read('destination.txt'));
    }

    public function testCopyReplacesTheFileAtTheNewPath(): void
    {
        $this->filesystem->write('source.txt', 'source contents');
        $this->filesystem->write('destination.txt', 'dest contents');

        $result = $this->filesystem->copy('source.txt', 'destination.txt');

        self::assertTrue($result);
        self::assertSame('source contents', $this->filesystem->read('destination.txt'));
    }

    public function testCopyReturnsFalseWhenSourceDoesNotExist(): void
    {
        $result = $this->filesystem->copy('non-existent.txt', 'destination.txt');

        self::assertFalse($result);
    }

    public function testDeleteRemovesFile(): void
    {
        $this->filesystem->write('test.txt', 'contents');

        $result = $this->filesystem->delete('test.txt');

        self::assertTrue($result);
        self::assertFalse($this->filesystem->exists('test.txt'));
    }

    public function testMetadataReturnsFileMetadata(): void
    {
        $metadata = new InMemoryMetadata('text/plain', 100, Visibility::PUBLIC);
        $file     = new InMemoryFile('test.txt', 'contents', $metadata);

        $filesystem = new InMemoryFilesystem($file);

        self::assertSame(
            ['mimetype' => 'text/plain', 'size' => 100, 'visibility' => 'public'],
            $filesystem->metadata('test.txt')
        );
    }

    public function testMimetypeReturnsFileMimetype(): void
    {
        $metadata = new InMemoryMetadata('text/plain');
        $file     = new InMemoryFile('test.txt', 'contents', $metadata);

        $filesystem = new InMemoryFilesystem($file);

        self::assertSame('text/plain', $filesystem->mimetype('test.txt'));
    }

    public function testSizeReturnsFileSize(): void
    {
        $metadata = new InMemoryMetadata(size: 1024);
        $file     = new InMemoryFile('test.txt', 'contents', $metadata);

        $filesystem = new InMemoryFilesystem($file);

        self::assertSame(1024, $filesystem->size('test.txt'));
    }

    public function testTimestampReturnsFileTimestamp(): void
    {
        $file = new InMemoryFile('test.txt', 'contents', timestamp: 1234567890);

        $filesystem = new InMemoryFilesystem($file);

        self::assertSame(1234567890, $filesystem->timestamp('test.txt'));
    }

    public function testVisibilityReturnsFileVisibility(): void
    {
        $metadata = new InMemoryMetadata(visibility: Visibility::PUBLIC);
        $file     = new InMemoryFile('test.txt', 'contents', $metadata);

        $filesystem = new InMemoryFilesystem($file);

        self::assertSame(Visibility::PUBLIC, $filesystem->visibility('test.txt'));
    }

    public function testSetVisibilityChangesVisibility(): void
    {
        $this->filesystem->write('test.txt', 'contents');

        $result = $this->filesystem->setVisibility('test.txt', Visibility::PUBLIC);

        self::assertTrue($result);
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('test.txt'));
    }

    public function testSetVisibilityReturnsFalseForNonExistentFile(): void
    {
        $result = $this->filesystem->setVisibility('non-existent.txt', Visibility::PUBLIC);

        self::assertFalse($result);
    }

    public function testSetVisibilityPublicSetsPublicVisibility(): void
    {
        $this->filesystem->write('test.txt', 'contents');

        $result = $this->filesystem->setVisibilityPublic('test.txt');

        self::assertTrue($result);
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('test.txt'));
    }

    public function testSetVisibilityPrivateSetsPrivateVisibility(): void
    {
        $this->filesystem->write('test.txt', 'contents');

        $result = $this->filesystem->setVisibilityPrivate('test.txt');

        self::assertTrue($result);
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('test.txt'));
    }

    public function testCreateDirCreatesDirectory(): void
    {
        $result = $this->filesystem->createDir('my-directory');

        self::assertTrue($result);
        self::assertFalse($this->filesystem->exists('my-directory'));
        self::assertSame(['my-directory'], $this->paths('dir'));
    }

    public function testDeleteDirRemovesDirectoryAndContents(): void
    {
        $this->filesystem->write('dir/file1.txt', 'contents1');
        $this->filesystem->write('dir/file2.txt', 'contents2');
        $this->filesystem->write('other/file.txt', 'other');

        $result = $this->filesystem->deleteDir('dir');

        self::assertTrue($result);
        self::assertFalse($this->filesystem->exists('dir/file1.txt'));
        self::assertFalse($this->filesystem->exists('dir/file2.txt'));
        self::assertTrue($this->filesystem->exists('other/file.txt'));
    }

    public function testListContentsReturnsAllFiles(): void
    {
        $this->filesystem->write('file1.txt', 'contents1');
        $this->filesystem->write('file2.txt', 'contents2');

        $contents = $this->filesystem->listContents();

        self::assertCount(2, $contents);
    }

    public function testListContentsFiltersbyDirectory(): void
    {
        $this->filesystem->write('dir/file1.txt', 'contents1');
        $this->filesystem->write('dir/file2.txt', 'contents2');
        $this->filesystem->write('other/file.txt', 'other');

        $contents = $this->filesystem->listContents('dir');

        self::assertCount(2, $contents);
    }

    public function testListContentsLeavesOutTheFilesOfASubdirectoryUnlessRecursive(): void
    {
        $this->filesystem->write('dir/a.txt', 'a');
        $this->filesystem->write('dir/sub/b.txt', 'b');
        $this->filesystem->write('dirt/c.txt', 'c');
        $this->filesystem->write('top.txt', 'top');

        self::assertSame(['top.txt'], $this->paths('file', '', false));
        self::assertSame(['dir', 'dirt'], $this->paths('dir', '', false));
        self::assertSame(['dir/a.txt'], $this->paths('file', 'dir', false));
        self::assertSame(['dir/a.txt'], $this->paths('file', 'dir/', false));
        self::assertSame(['dir/sub'], $this->paths('dir', 'dir', false));
        self::assertSame(['dir/a.txt', 'dir/sub/b.txt'], $this->paths('file', 'dir'));
        self::assertSame(['dir/a.txt', 'dir/sub/b.txt', 'dirt/c.txt', 'top.txt'], $this->paths('file'));
    }

    public function testDeleteDirKeepsASiblingWhoseNameStartsWithTheSameText(): void
    {
        $this->filesystem->createDir('dir');
        $this->filesystem->write('dir/sub/b.txt', 'b');
        $this->filesystem->write('dirt/c.txt', 'c');

        $this->filesystem->deleteDir('dir');

        self::assertFalse($this->filesystem->exists('dir'));
        self::assertFalse($this->filesystem->exists('dir/sub/b.txt'));
        self::assertTrue($this->filesystem->exists('dirt/c.txt'));
    }

    #[TestWith(['dir', 'dir/'])]
    #[TestWith(['dir/', 'dir'])]
    public function testATrailingSlashDoesNotChangeTheDirectory(string $created, string $named): void
    {
        $this->filesystem->createDir($created);
        $this->filesystem->write('dir/a.txt', 'a');

        self::assertSame(['dir/a.txt'], array_column($this->filesystem->listContents($named), 'path'));

        $this->filesystem->deleteDir($named);

        self::assertSame([], $this->filesystem->listContents('', true));
    }

    public function testAVisibilityChangeOnACopyLeavesTheOriginal(): void
    {
        $this->filesystem->write('test.txt', 'contents');
        $this->filesystem->copy('test.txt', 'copy.txt');

        $this->filesystem->setVisibilityPrivate('copy.txt');

        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('test.txt'));
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('copy.txt'));
    }

    public function testACopyKeepsTheMetadataAndHasTheTimeOfTheCopy(): void
    {
        $filesystem = new InMemoryFilesystem(
            new InMemoryFile('test.txt', 'contents', new InMemoryMetadata('text/plain', 1024, Visibility::PRIVATE), 1234567890)
        );

        $filesystem->copy('test.txt', 'copy.txt');

        self::assertSame($filesystem->metadata('test.txt'), $filesystem->metadata('copy.txt'));
        self::assertGreaterThan(1234567890, $filesystem->timestamp('copy.txt'));
        self::assertSame(1234567890, $filesystem->timestamp('test.txt'));
    }

    public function testAWrittenFileReportsItsLengthInBytes(): void
    {
        $this->filesystem->write('test.txt', "caf\u{e9}");

        self::assertSame(5, $this->filesystem->size('test.txt'));

        $this->filesystem->update('test.txt', 'longer text');

        self::assertSame(11, $this->filesystem->size('test.txt'));
    }

    #[TestWith(['writeStream', false])]
    #[TestWith(['updateStream', true])]
    #[TestWith(['putStream', false])]
    public function testAStreamLongerThanOneReadIsWrittenWhole(string $method, bool $exists): void
    {
        if ($exists) {
            $this->filesystem->write('test.txt', 'original');
        }

        $contents = str_repeat('0123456789', 1000);
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, $contents);
        rewind($resource);

        $this->filesystem->{$method}('test.txt', $resource);

        self::assertSame($contents, $this->filesystem->read('test.txt'));
        self::assertSame(10000, $this->filesystem->size('test.txt'));

        fclose($resource);
    }

    public function testWriteStreamThrowsWhenALaterReadFails(): void
    {
        $filesystem = new class extends InMemoryFilesystem {
            private int $reads = 0;

            protected function readFromResource($resource, int $length): string|false
            {
                return $this->reads++ === 0 ? 'first' : false;
            }
        };

        $resource = fopen('php://memory', 'r+');

        try {
            $filesystem->writeStream('test.txt', $resource);

            self::fail('The write did not fail');
        } catch (FilesystemResourceReadException) {
            self::assertFalse($filesystem->exists('test.txt'));
        } finally {
            fclose($resource);
        }
    }

    public function testWriteStreamThrowsWhenTheStreamHasMoreToCome(): void
    {
        [$reader, $writer] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);

        stream_set_blocking($reader, false);
        fwrite($writer, 'first');

        try {
            $this->filesystem->writeStream('test.txt', $reader);

            self::fail('The write did not fail');
        } catch (FilesystemResourceReadException) {
            self::assertFalse($this->filesystem->exists('test.txt'));
        } finally {
            fclose($reader);
            fclose($writer);
        }
    }

    #[TestWith(['dir'])]
    #[TestWith(['dir/'])]
    #[TestWith(['dir//'])]
    public function testListContentsLeavesOutTheDirectoryItself(string $created): void
    {
        $this->filesystem->createDir($created);

        self::assertSame([], $this->filesystem->listContents('dir'));
        self::assertSame([], $this->filesystem->listContents('dir', true));
    }

    #[TestWith(['dir', 'dir/sub'])]
    #[TestWith(['dir', 'dir/sub/'])]
    #[TestWith(['', 'dir'])]
    #[TestWith(['', 'dir/'])]
    public function testListContentsHoldsADirectoryInTheDirectory(string $directory, string $created): void
    {
        $this->filesystem->createDir($created);

        self::assertSame([rtrim($created, '/')], array_column($this->filesystem->listContents($directory), 'path'));
    }

    public function testAWriteKeepsAnExistingFile(): void
    {
        $resource = fopen('php://memory', 'r');

        $this->filesystem->write('test.txt', 'original');

        self::assertFalse($this->filesystem->write('test.txt', 'new'));
        self::assertFalse($this->filesystem->writeStream('test.txt', $resource));
        self::assertSame('original', $this->filesystem->read('test.txt'));

        fclose($resource);
    }

    public function testAnUpdateCreatesNoFile(): void
    {
        $resource = fopen('php://memory', 'r');

        self::assertFalse($this->filesystem->update('test.txt', 'new'));
        self::assertFalse($this->filesystem->updateStream('test.txt', $resource));
        self::assertFalse($this->filesystem->exists('test.txt'));

        fclose($resource);
    }

    #[TestWith(['metadata'])]
    #[TestWith(['mimetype'])]
    #[TestWith(['size'])]
    #[TestWith(['timestamp'])]
    #[TestWith(['visibility'])]
    public function testAQuestionAboutAMissingFileThrows(string $method): void
    {
        $this->expectException(FilesystemUnableToRetrieveMetadataException::class);

        $this->filesystem->{$method}('missing.txt');
    }

    #[TestWith(['dir', 'new'])]
    #[TestWith(['dir/', 'new/'])]
    public function testRenameMovesEverythingInADirectory(string $path, string $newPath): void
    {
        $this->filesystem->createDir('dir');
        $this->filesystem->createDir('dir/empty/');
        $this->filesystem->put('dir/a.txt', 'a');
        $this->filesystem->put('dir/sub/deep/b.txt', 'b');
        $this->filesystem->setVisibilityPrivate('dir/a.txt');
        $this->filesystem->put('dirt/c.txt', 'c');

        self::assertTrue($this->filesystem->rename($path, $newPath));
        self::assertSame(
            ['dirt/c.txt', 'new/a.txt', 'new/sub/deep/b.txt'],
            $this->paths('file')
        );
        self::assertSame(
            ['dirt', 'new', 'new/empty', 'new/sub', 'new/sub/deep'],
            $this->paths('dir')
        );
        self::assertSame('b', $this->filesystem->read('new/sub/deep/b.txt'));
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('new/a.txt'));
    }

    public function testRenameMovesADirectoryThatHoldsOnlyFiles(): void
    {
        $this->filesystem->put('dir/a.txt', 'a');

        self::assertTrue($this->filesystem->rename('dir', 'new'));
        self::assertFalse($this->filesystem->exists('dir/a.txt'));
        self::assertSame('a', $this->filesystem->read('new/a.txt'));
    }

    #[TestWith(['other'])]
    #[TestWith(['file.txt'])]
    #[TestWith(['dir'])]
    #[TestWith(['dir/inside'])]
    #[TestWith([''])]
    public function testRenameKeepsADirectoryThatCannotMoveToThePath(string $newPath): void
    {
        $this->filesystem->put('dir/a.txt', 'a');
        $this->filesystem->put('other/b.txt', 'b');
        $this->filesystem->put('file.txt', 'c');

        self::assertFalse($this->filesystem->rename('dir', $newPath));
        self::assertSame(
            ['dir/a.txt', 'file.txt', 'other/b.txt'],
            $this->paths('file')
        );
    }

    #[TestWith(['file.txt/inside'])]
    #[TestWith(['other'])]
    #[TestWith([''])]
    #[TestWith(['/'])]
    public function testRenameKeepsAFileThatCannotMoveToThePath(string $newPath): void
    {
        $this->filesystem->put('file.txt', 'a');
        $this->filesystem->put('other/b.txt', 'b');

        self::assertFalse($this->filesystem->rename('file.txt', $newPath));
        self::assertSame('a', $this->filesystem->read('file.txt'));
        self::assertSame(['file.txt', 'other/b.txt'], $this->paths('file'));
    }

    public function testAVisibilityChangeOfADirectoryKeepsTheVisibilityOfItsFiles(): void
    {
        $this->filesystem->createDir('dir');
        $this->filesystem->put('dir/a.txt', 'a');
        $this->filesystem->setVisibilityPrivate('dir/a.txt');
        $this->filesystem->setVisibilityPrivate('dir');

        self::assertTrue($this->filesystem->setVisibilityPublic('dir'));
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('dir'));
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('dir/a.txt'));
    }

    #[TestWith(['made'])]
    #[TestWith(['made/'])]
    #[TestWith(['other'])]
    #[TestWith([''])]
    #[TestWith(['/'])]
    public function testCopyOntoADirectoryReturnsFalse(string $newPath): void
    {
        $this->filesystem->put('file.txt', 'a');
        $this->filesystem->put('other/b.txt', 'b');
        $this->filesystem->createDir('made');

        self::assertFalse($this->filesystem->copy('file.txt', $newPath));
        self::assertCount(4, $this->filesystem->listContents('', true));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, self::runConstructVector(...));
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

    public function testAPathWithASlashAtItsEndIsThePathWithoutIt(): void
    {
        $filesystem = new InMemoryFilesystem(new InMemoryFile('dir/a.txt/', 'a'));

        self::assertSame('a', $filesystem->read('dir/a.txt'));
        self::assertTrue($filesystem->delete('dir/a.txt/'));
        self::assertFalse($filesystem->exists('dir/a.txt'));
    }

    public function testADirectoryWhoseNameIsANumberIsListed(): void
    {
        $this->filesystem->put('2026/12', 'a');

        self::assertSame(['2026'], $this->paths('dir'));
        self::assertTrue($this->filesystem->rename('2026', '2027'));
        self::assertSame(['2027/12'], $this->paths('file'));
        self::assertTrue($this->filesystem->deleteDir('2027'));
        self::assertSame([], $this->filesystem->listContents('', true));
    }

    public function testAPathWithASlashAtItsStartIsThePathWithoutIt(): void
    {
        $filesystem = new InMemoryFilesystem(new InMemoryFile('/dir/a.txt', 'a'));

        self::assertSame('a', $filesystem->read('dir/a.txt'));
        self::assertFalse($filesystem->write('/dir/a.txt', 'b'));
        self::assertTrue($filesystem->write('/dir/b.txt', 'b'));
        self::assertSame(['dir/a.txt', 'dir/b.txt'], array_column($filesystem->listContents('/dir'), 'path'));
        self::assertFalse($filesystem->rename('dir/a.txt', '/dir/a.txt'));
    }

    public function testTheRootIsNoDirectoryThatCanChange(): void
    {
        self::assertFalse($this->filesystem->createDir(''));
        self::assertFalse($this->filesystem->createDir('/'));
        self::assertSame([], $this->filesystem->listContents('', true));
        self::assertFalse($this->filesystem->rename('', 'new'));
    }

    public function testTheVisibilityOfADirectoryCanBeSet(): void
    {
        $this->filesystem->put('dir/a.txt', 'a');

        self::assertTrue($this->filesystem->setVisibilityPublic('dir'));
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('dir'));

        self::assertTrue($this->filesystem->setVisibilityPrivate('dir'));
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('dir'));
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('dir/a.txt'));
    }

    public function testEachNewDirectoryIsPrivate(): void
    {
        $filesystem = new InMemoryFilesystem(new InMemoryFile('given/a.txt', 'a'));

        $filesystem->createDir('made/sub');
        $filesystem->write('written/sub/a.txt', 'a');
        $filesystem->copy('given/a.txt', 'copied/a.txt');
        $filesystem->rename('copied/a.txt', 'renamed/a.txt');

        foreach (['given', 'made', 'made/sub', 'written', 'written/sub', 'copied', 'renamed'] as $directory) {
            self::assertSame(Visibility::PRIVATE, $filesystem->visibility($directory));
        }
    }

    public function testAnExistingDirectoryKeepsItsVisibility(): void
    {
        $this->filesystem->createDir('dir');
        $this->filesystem->setVisibilityPublic('dir');

        $this->filesystem->createDir('dir');
        $this->filesystem->write('dir/a.txt', 'a');
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('dir'));

        $this->filesystem->rename('dir', 'moved');
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('moved'));
    }

    public function testListContentsHoldsTheContentsOfAFile(): void
    {
        $this->filesystem->write('test.txt', 'file contents');

        self::assertSame(
            [['type' => 'file', 'path' => 'test.txt', 'contents' => 'file contents']],
            $this->filesystem->listContents()
        );
    }

    /**
     * Get the sorted paths of the files or of the directories in a directory.
     *
     * @return list<string>
     */
    private function paths(string $type, string $directory = '', bool $recursive = true): array
    {
        $entries = array_filter(
            $this->filesystem->listContents($directory, $recursive),
            static fn (array $entry): bool => $entry['type'] === $type
        );

        $paths = array_column($entries, 'path');

        sort($paths);

        return $paths;
    }
}
