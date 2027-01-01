<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Filesystem\Manager;

use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemException;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\LocalFlysystemFilesystem;
use Valkyrja\Filesystem\Support\LocalVisibilityConverter;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemResourceReadException;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function chmod;
use function clearstatcache;
use function fileperms;
use function fopen;
use function is_readable;
use function sys_get_temp_dir;
use function uniqid;

final class LocalFlysystemFilesystemTest extends TestCase
{
    protected string $root;

    protected LocalFlysystemFilesystem $filesystem;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root       = sys_get_temp_dir() . '/' . uniqid('valkyrja-filesystem-', true);
        $this->filesystem = new LocalFlysystemFilesystem(new Filesystem(new LocalFilesystemAdapter($this->root, new LocalVisibilityConverter())));

        $this->filesystem->createDir('dir');
        $this->filesystem->put('dir/a.txt', 'original');
    }

    /**
     * @throws FilesystemException
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->filesystem->getFlysystem()->deleteDirectory('');

        parent::tearDown();
    }

    /**
     * @throws FilesystemException
     */
    public function testAWriteKeepsTheFileAndAnUpdateReplacesIt(): void
    {
        self::assertFalse($this->filesystem->write('dir/a.txt', 'new'));
        self::assertSame('original', $this->filesystem->read('dir/a.txt'));

        self::assertTrue($this->filesystem->update('dir/a.txt', 'new'));
        self::assertSame('new', $this->filesystem->read('dir/a.txt'));
    }

    /**
     * @throws FilesystemException
     */
    public function testADirectoryIsNotAFileToUpdateOrCopy(): void
    {
        self::assertFalse($this->filesystem->update('dir', 'new'));
        self::assertFalse($this->filesystem->copy('dir', 'copy'));
        self::assertFalse($this->filesystem->exists('copy'));
    }

    /**
     * @throws FilesystemException
     */
    public function testADirectoryCanBeRenamed(): void
    {
        $this->filesystem->put('dir/sub/deep/b.txt', 'nested');
        $this->filesystem->put('dirt/c.txt', 'sibling');

        self::assertTrue($this->filesystem->rename('dir', 'moved'));
        self::assertSame('original', $this->filesystem->read('moved/a.txt'));
        self::assertSame('nested', $this->filesystem->read('moved/sub/deep/b.txt'));
        self::assertSame('sibling', $this->filesystem->read('dirt/c.txt'));
        self::assertFalse($this->filesystem->deleteDir('dir'));
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['made'])]
    #[TestWith(['other'])]
    #[TestWith(['dir'])]
    #[TestWith([''])]
    public function testARenameOrACopyOntoADirectoryReturnsFalse(string $newPath): void
    {
        $this->filesystem->createDir('made');
        $this->filesystem->put('other/b.txt', 'b');
        $this->filesystem->put('file.txt', 'c');

        self::assertFalse($this->filesystem->rename('dir', $newPath));
        self::assertFalse($this->filesystem->rename('file.txt', $newPath));
        self::assertFalse($this->filesystem->copy('file.txt', $newPath));
        self::assertSame('original', $this->filesystem->read('dir/a.txt'));
        self::assertSame('c', $this->filesystem->read('file.txt'));
        self::assertCount(6, $this->filesystem->listContents('', true));
    }

    /**
     * @throws FilesystemException
     */
    public function testTheVisibilityOfADirectoryCanBeSet(): void
    {
        $this->filesystem->setVisibilityPrivate('dir/a.txt');

        self::assertTrue($this->filesystem->setVisibility('dir', Visibility::PRIVATE));
        self::assertSame(0o700, $this->directoryPermissions());

        self::assertTrue($this->filesystem->setVisibilityPublic('dir'));
        self::assertSame(0o755, $this->directoryPermissions());
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('dir/a.txt'));

        self::assertTrue($this->filesystem->setVisibilityPrivate('dir'));
        self::assertSame(0o700, $this->directoryPermissions());
    }

    /**
     * @throws FilesystemException
     */
    public function testCreateDirKeepsTheVisibilityOfADirectoryThatExists(): void
    {
        $this->filesystem->setVisibilityPrivate('dir');

        self::assertTrue($this->filesystem->createDir('dir'));
        self::assertSame(0o700, $this->directoryPermissions());
    }

    /**
     * @throws FilesystemException
     */
    public function testEachNewDirectoryIsPrivate(): void
    {
        $this->filesystem->createDir('made/sub');
        $this->filesystem->write('written/sub/a.txt', 'a');
        $this->filesystem->copy('written/sub/a.txt', 'copied/a.txt');
        $this->filesystem->rename('copied/a.txt', 'renamed/a.txt');

        foreach (['made', 'made/sub', 'written', 'written/sub', 'copied', 'renamed'] as $directory) {
            self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility($directory));
        }
    }

    /**
     * @throws FilesystemException
     */
    public function testADirectoryReportsItsOwnVisibility(): void
    {
        $this->filesystem->setVisibilityPrivate('dir');
        self::assertSame(Visibility::PRIVATE, $this->filesystem->visibility('dir'));

        $this->filesystem->setVisibilityPublic('dir');
        self::assertSame(Visibility::PUBLIC, $this->filesystem->visibility('dir'));
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith([''])]
    #[TestWith(['dir'])]
    public function testAReadOfADirectoryThrows(string $path): void
    {
        $this->expectException(UnableToReadFile::class);

        $this->filesystem->read($path);
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith([''])]
    #[TestWith(['dir'])]
    public function testTheTimestampOfADirectoryThrows(string $path): void
    {
        $this->expectException(UnableToRetrieveMetadata::class);

        $this->filesystem->timestamp($path);
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['metadata'])]
    #[TestWith(['mimetype'])]
    #[TestWith(['size'])]
    public function testAnotherFactOfADirectoryThrows(string $method): void
    {
        $this->expectException(UnableToRetrieveMetadata::class);

        $this->filesystem->{$method}('dir');
    }

    /**
     * @throws FilesystemException
     */
    public function testTheVisibilityOfTheRootThrows(): void
    {
        $this->expectException(UnableToRetrieveMetadata::class);

        $this->filesystem->visibility('');
    }

    /**
     * @throws FilesystemException
     */
    public function testTheRootIsADirectoryThatAlwaysStays(): void
    {
        self::assertFalse($this->filesystem->createDir(''));
        self::assertFalse($this->filesystem->deleteDir('/'));
        self::assertFalse($this->filesystem->rename('', 'new'));
        self::assertFalse($this->filesystem->exists(''));
        self::assertSame('original', $this->filesystem->read('dir/a.txt'));
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith([''])]
    #[TestWith(['.'])]
    #[TestWith(['/'])]
    public function testAVisibilityChangeOfTheRootReturnsFalse(string $root): void
    {
        $visibility = $this->filesystem->getFlysystem()->visibility('');

        self::assertFalse($this->filesystem->setVisibilityPublic($root));
        self::assertFalse($this->filesystem->setVisibilityPrivate($root));
        self::assertSame($visibility, $this->filesystem->getFlysystem()->visibility(''));
    }

    /**
     * @throws FilesystemException
     */
    public function testAChangeToAMissingPathReturnsFalse(): void
    {
        self::assertFalse($this->filesystem->update('missing.txt', 'new'));
        self::assertFalse($this->filesystem->rename('missing.txt', 'new.txt'));
        self::assertFalse($this->filesystem->copy('missing.txt', 'new.txt'));
        self::assertFalse($this->filesystem->setVisibility('missing.txt', Visibility::PRIVATE));
        self::assertCount(1, $this->filesystem->listContents());
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataHoldsNullForAMimetypeThatNothingTells(): void
    {
        $this->filesystem->write('dir/empty.zzz', '');
        $this->filesystem->setVisibilityPublic('dir/empty.zzz');

        self::assertSame(
            ['mimetype' => null, 'size' => 0, 'visibility' => 'public'],
            $this->filesystem->metadata('dir/empty.zzz')
        );
    }

    /**
     * @throws FilesystemException
     */
    public function testMetadataThrowsForAMissingFile(): void
    {
        $this->expectException(UnableToRetrieveMetadata::class);

        $this->filesystem->metadata('missing.txt');
    }

    /**
     * @throws FilesystemException
     */
    public function testADirectoryThatCannotBeOpenedStays(): void
    {
        $this->filesystem->createDir('dir/closed');
        chmod($this->root . '/dir/closed', 0o000);

        try {
            // The root user of a container opens each directory
            if (is_readable($this->root . '/dir/closed')) {
                self::markTestSkipped('This user can open each directory');
            }

            self::assertFalse($this->filesystem->deleteDir('dir/closed'));
            self::assertDirectoryExists($this->root . '/dir/closed');
        } finally {
            chmod($this->root . '/dir/closed', 0o700);
        }
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['putStream', 'dir/a.txt'])]
    #[TestWith(['updateStream', 'dir/a.txt'])]
    #[TestWith(['writeStream', 'dir/new.txt'])]
    public function testAStreamThatIsNotOpenForReadingChangesNothing(string $method, string $path): void
    {
        $stream = fopen('php://output', 'w');

        self::assertNotFalse($stream);

        try {
            $this->filesystem->$method($path, $stream);
            self::fail('The write did not report the stream');
        } catch (FilesystemResourceReadException) {
            self::assertSame('original', $this->filesystem->read('dir/a.txt'));
            self::assertFalse($this->filesystem->exists('dir/new.txt'));
        }
    }

    /**
     * Get the permission bits of the directory on the disk.
     */
    private function directoryPermissions(): int
    {
        clearstatcache();

        return (int) fileperms($this->root . '/dir') & 0o777;
    }
}
