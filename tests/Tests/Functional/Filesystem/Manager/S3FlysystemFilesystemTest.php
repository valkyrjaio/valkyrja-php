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

use Aws\S3\S3Client;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemException;
use League\Flysystem\UnableToCheckDirectoryExistence;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Tests\Fixtures\Filesystem\Client\S3HandlerFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_filter;
use function array_values;
use function str_starts_with;

final class S3FlysystemFilesystemTest extends TestCase
{
    private const array PRIVATE_OBJECT = ['acl' => 'private', 'metadata' => []];

    protected S3HandlerFixture $bucket;

    protected S3FlysystemFilesystem $filesystem;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->bucket     = new S3HandlerFixture();
        $this->filesystem = $this->filesystem();
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['dir', 'new'])]
    #[TestWith(['dir/', 'new/'])]
    #[TestWith(['/dir', './new'])]
    public function testRenameMovesEveryObjectOfADirectory(string $path, string $newPath): void
    {
        $this->put('dir/', 'dir/a.txt', 'dir/empty/', 'dir/sub/deep/b c.txt', 'dir/sub/dir/c.txt', 'dirt/d.txt', 'other.txt');

        self::assertTrue($this->filesystem->rename($path, $newPath));
        self::assertSame(
            ['dirt/d.txt', 'new/', 'new/a.txt', 'new/empty/', 'new/sub/deep/b c.txt', 'new/sub/dir/c.txt', 'other.txt'],
            $this->bucket->keys()
        );
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameMovesAnEmptyDirectory(): void
    {
        $this->put('dir/');

        self::assertTrue($this->filesystem->rename('dir', 'new'));
        self::assertSame(['new/'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameMakesNoObjectForADirectoryThatHasNone(): void
    {
        $this->put('dir/a.txt');

        self::assertTrue($this->filesystem->rename('dir', 'new'));
        self::assertSame(['new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameKeepsTheVisibilityAndTheMetadataOfEachObject(): void
    {
        $public  = ['acl' => 'public-read', 'metadata' => ['owner' => 'ada']];
        $private = ['acl' => 'private', 'metadata' => ['owner' => 'grace']];

        $this->bucket->objects = ['dir/' => $public, 'dir/a.txt' => $public, 'dir/b.txt' => $private];

        self::assertTrue($this->filesystem->rename('dir', 'new'));
        self::assertSame(['new/' => $public, 'new/a.txt' => $public, 'new/b.txt' => $private], $this->bucket->objects);
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameStaysUnderTheConfiguredPrefix(): void
    {
        $this->put('app/dir/', 'app/dir/a.txt', 'dir/b.txt');

        self::assertTrue($this->filesystem('app')->rename('dir', 'new'));
        self::assertSame(['app/new/', 'app/new/a.txt', 'dir/b.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameCopiesEveryObjectBeforeItDeletesOne(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->filesystem->rename('dir', 'new');

        self::assertSame(
            [
                'CopyObject new/a.txt',
                'CopyObject new/b.txt',
                'CopyObject new/c.txt',
                'DeleteObject dir/a.txt',
                'DeleteObject dir/b.txt',
                'DeleteObject dir/c.txt',
            ],
            $this->changes()
        );
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['dir', 'dir'])]
    #[TestWith(['dir', 'dir/inside'])]
    #[TestWith(['dir', 'other'])]
    #[TestWith(['dir', 'made'])]
    #[TestWith(['dir', 'file.txt'])]
    #[TestWith(['dir', ''])]
    #[TestWith(['', 'new'])]
    #[TestWith(['missing', 'new'])]
    #[TestWith(['file.txt', 'other'])]
    #[TestWith(['file.txt', 'made'])]
    public function testRenameReturnsFalseAndChangesNothing(string $path, string $newPath): void
    {
        $this->put('dir/a.txt', 'other/b.txt', 'made/', 'file.txt');

        self::assertFalse($this->filesystem->rename($path, $newPath));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testRenameMovesOnlyTheFileOfAPathThatIsAlsoADirectory(): void
    {
        $this->put('both', 'both/a.txt');

        self::assertTrue($this->filesystem->rename('both', 'new'));
        self::assertSame(['both/a.txt', 'new'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['other'])]
    #[TestWith(['made'])]
    public function testCopyOntoADirectoryReturnsFalse(string $newPath): void
    {
        $this->put('other/b.txt', 'made/', 'file.txt');

        self::assertFalse($this->filesystem->copy('file.txt', $newPath));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedCopyLeavesTheDirectoryAsItWas(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->refused = ['CopyObject new/b.txt'];

        self::assertInstanceOf(UnableToCopyFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'dir/c.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testACopyWhoseResponseFailedIsDeleted(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt');
        $this->bucket->lostResponses = ['new/b.txt'];

        self::assertInstanceOf(UnableToCopyFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/a.txt', 'dir/b.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testACopyThatCannotBeDeletedDoesNotStopTheOthers(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->refused = ['CopyObject new/c.txt', 'DeleteObject new/a.txt'];

        self::assertInstanceOf(UnableToCopyFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'dir/c.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedCopyKeepsTheCopiesWhenAnotherRenameDeletedAnOriginal(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->deletedBefore = ['CopyObject new/b.txt' => ['dir/a.txt', 'dir/b.txt']];

        self::assertInstanceOf(UnableToCopyFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/c.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedCopyKeepsTheCopiesWhenTheOriginalsCannotBeChecked(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt');
        $this->bucket->refused = ['CopyObject new/b.txt', 'HeadObject dir/b.txt'];

        self::assertInstanceOf(UnableToCopyFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedDeleteKeepsEveryCopy(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->refused = ['DeleteObject dir/b.txt'];

        self::assertInstanceOf(UnableToDeleteFile::class, $this->renameFailure()->getPrevious());
        self::assertSame(['dir/b.txt', 'dir/c.txt', 'new/a.txt', 'new/b.txt', 'new/c.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    #[TestWith(['dir//'])]
    #[TestWith(['dir/', 'dir//'])]
    #[TestWith(['dir/sub//'])]
    #[TestWith(['dir/sub/', 'dir/sub//'])]
    public function testAKeyThatEndsWithTwoSlashesChangesNothing(string ...$keys): void
    {
        $this->put('dir/a.txt', ...$keys);

        self::assertStringContainsString('ends with two slashes', $this->renameFailure()->getMessage());
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedListChangesNothing(): void
    {
        $this->put('dir/a.txt');
        $this->bucket->refused = ['ListObjectsV2 dir/'];

        try {
            $this->filesystem->rename('dir', 'new');
            self::fail('The rename did not report the failure');
        } catch (UnableToCheckDirectoryExistence) {
            self::assertSame([], $this->changes());
        }
    }

    /**
     * @throws FilesystemException
     */
    public function testAPathThatCannotHoldAFileSendsNoWrite(): void
    {
        $this->put('dir/a.txt', 'file.txt');

        self::assertFalse($this->filesystem->put('dir', 'new'));
        self::assertFalse($this->filesystem->put('', 'new'));
        self::assertFalse($this->filesystem->write('file.txt/new.txt', 'new'));
        self::assertFalse($this->filesystem->createDir('file.txt/new'));
        self::assertFalse($this->filesystem->delete('dir'));
        self::assertFalse($this->filesystem->deleteDir('missing'));
        self::assertTrue($this->filesystem->createDir(''));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testCreateDirMakesAnObjectForEachDirectoryOfThePath(): void
    {
        self::assertTrue($this->filesystem->createDir('dir/sub/deep'));
        self::assertSame(['dir/', 'dir/sub/', 'dir/sub/deep/'], $this->bucket->keys());
    }

    private function filesystem(string $prefix = ''): S3FlysystemFilesystem
    {
        $adapter = new AwsS3V3Adapter(
            client: new S3Client([
                'credentials' => ['key' => 'key', 'secret' => 'secret'],
                'region'      => 'us-east-1',
                'version'     => 'latest',
                'handler'     => $this->bucket,
            ]),
            bucket: 'bucket',
            prefix: $prefix
        );

        return new S3FlysystemFilesystem(new Filesystem($adapter), $adapter);
    }

    private function put(string ...$keys): void
    {
        foreach ($keys as $key) {
            $this->bucket->objects[$key] = self::PRIVATE_OBJECT;
        }
    }

    /**
     * Get each request that changes the bucket.
     *
     * @return list<string>
     */
    private function changes(): array
    {
        return array_values(array_filter(
            $this->bucket->requests,
            static fn (string $request): bool => ! str_starts_with($request, 'HeadObject')
                && ! str_starts_with($request, 'GetObject')
                && ! str_starts_with($request, 'List')
        ));
    }

    /**
     * Rename the directory, and get the failure that the rename reports.
     *
     * @throws FilesystemException
     */
    private function renameFailure(): UnableToMoveFile
    {
        try {
            $this->filesystem->rename('dir', 'new');
        } catch (UnableToMoveFile $exception) {
            return $exception;
        }

        self::fail('The rename did not report the failure');
    }
}
