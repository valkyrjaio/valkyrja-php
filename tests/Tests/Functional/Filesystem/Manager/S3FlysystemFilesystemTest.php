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
use Closure;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperationFailed;
use League\Flysystem\PathTraversalDetected;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Filesystem\Throwable\Exception\FilesystemResourceReadException;
use Valkyrja\Tests\Fixtures\Filesystem\Client\S3HandlerFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_filter;
use function array_values;
use function fopen;
use function fwrite;
use function rewind;
use function str_starts_with;

final class S3FlysystemFilesystemTest extends TestCase
{
    private const array PRIVATE_OBJECT = ['acl' => 'private', 'metadata' => []];

    protected S3HandlerFixture $bucket;

    protected S3FlysystemFilesystem $filesystem;

    /**
     * @return array<string, array{string, Closure(S3FlysystemFilesystem): bool}>
     */
    public static function provideChanges(): array
    {
        return [
            'the check before a write' => ['HeadObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->write('new.txt', 'new')],
            'write'                    => ['PutObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->write('new.txt', 'new')],
            'writeStream'              => ['PutObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->writeStream('new.txt', self::stream())],
            'update'                   => ['PutObject file.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->update('file.txt', 'new')],
            'updateStream'             => ['PutObject file.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->updateStream('file.txt', self::stream())],
            'put'                      => ['PutObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->put('new.txt', 'new')],
            'putStream'                => ['PutObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->putStream('new.txt', self::stream())],
            'rename'                   => ['CopyObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->rename('file.txt', 'new.txt')],
            'copy'                     => ['CopyObject new.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->copy('file.txt', 'new.txt')],
            'delete'                   => ['DeleteObject file.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->delete('file.txt')],
            'setVisibility'            => ['PutObjectAcl file.txt', static fn (S3FlysystemFilesystem $s3): bool => $s3->setVisibility('file.txt', Visibility::PUBLIC)],
            'createDir'                => ['PutObject new/', static fn (S3FlysystemFilesystem $s3): bool => $s3->createDir('new')],
            'deleteDir'                => ['DeleteObjects ', static fn (S3FlysystemFilesystem $s3): bool => $s3->deleteDir('dir')],
        ];
    }

    /**
     * @return array<string, array{Closure(S3FlysystemFilesystem): mixed}>
     */
    public static function provideReadsOfTheRoot(): array
    {
        return [
            'read'       => [static fn (S3FlysystemFilesystem $s3): string => $s3->read('')],
            'metadata'   => [static fn (S3FlysystemFilesystem $s3): array => $s3->metadata('')],
            'mimetype'   => [static fn (S3FlysystemFilesystem $s3): string => $s3->mimetype('')],
            'size'       => [static fn (S3FlysystemFilesystem $s3): int => $s3->size('')],
            'timestamp'  => [static fn (S3FlysystemFilesystem $s3): int => $s3->timestamp('')],
            'visibility' => [static fn (S3FlysystemFilesystem $s3): Visibility => $s3->visibility('')],
        ];
    }

    /**
     * @return resource
     */
    private static function stream()
    {
        $stream = fopen('php://memory', 'rb+');

        self::assertNotFalse($stream);

        fwrite($stream, 'new');
        rewind($stream);

        return $stream;
    }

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

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'dir/c.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testACopyWhoseResponseFailedIsDeleted(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt');
        $this->bucket->lostResponses = ['new/b.txt'];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame(['dir/a.txt', 'dir/b.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testACopyThatCannotBeDeletedDoesNotStopTheOthers(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->refused = ['CopyObject new/c.txt', 'DeleteObject new/a.txt'];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'dir/c.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedCopyKeepsTheCopiesWhenAnotherRenameDeletedAnOriginal(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->deletedBefore = ['CopyObject new/b.txt' => ['dir/a.txt', 'dir/b.txt']];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame(['dir/c.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedCopyKeepsTheCopiesWhenTheOriginalsCannotBeChecked(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt');
        $this->bucket->refused = ['CopyObject new/b.txt', 'HeadObject dir/b.txt'];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame(['dir/a.txt', 'dir/b.txt', 'new/a.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedDeleteKeepsEveryCopy(): void
    {
        $this->put('dir/a.txt', 'dir/b.txt', 'dir/c.txt');
        $this->bucket->refused = ['DeleteObject dir/b.txt'];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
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

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAFailedListChangesNothing(): void
    {
        $this->put('dir/a.txt');
        $this->bucket->refused = ['ListObjectsV2 dir/'];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAListThatFailsAfterTheCheckOfTheDirectoryChangesNothing(): void
    {
        $this->put('dir/a.txt');
        $this->bucket->refusedAfter = ['ListObjectsV2 dir/' => 1];

        self::assertFalse($this->filesystem->rename('dir', 'new'));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAStreamThatIsNotOpenForReadingChangesNothing(): void
    {
        $this->put('file.txt');

        $stream = fopen('php://output', 'w');

        self::assertNotFalse($stream);

        try {
            $this->filesystem->putStream('file.txt', $stream);
            self::fail('The write did not report the stream');
        } catch (FilesystemResourceReadException) {
            self::assertSame([], $this->changes());
        }
    }

    /**
     * @param Closure(S3FlysystemFilesystem): bool $change The change
     *
     * @throws FilesystemException
     */
    #[DataProvider('provideChanges')]
    public function testAChangeThatS3RefusesReturnsFalse(string $request, Closure $change): void
    {
        $this->put('dir/a.txt', 'file.txt');
        $this->bucket->refused = [$request];

        self::assertFalse($change($this->filesystem));
        self::assertSame(['dir/a.txt', 'file.txt'], $this->bucket->keys());
    }

    /**
     * @throws FilesystemException
     */
    public function testAQuestionThatS3RefusesThrows(): void
    {
        $this->put('file.txt');
        $this->bucket->refused = ['HeadObject file.txt'];

        $this->expectException(FilesystemOperationFailed::class);

        $this->filesystem->exists('file.txt');
    }

    /**
     * @param Closure(S3FlysystemFilesystem): mixed $read Reads an empty path
     */
    #[DataProvider('provideReadsOfTheRoot')]
    public function testAReadOfAnEmptyPathThrowsForTheObjectOfThePrefix(Closure $read): void
    {
        $this->put('prefix/');

        $this->expectException(FilesystemOperationFailed::class);

        $read($this->filesystem('prefix'));
    }

    /**
     * @throws FilesystemException
     */
    public function testAVisibilityChangeOfTheRootKeepsTheObjectOfThePrefix(): void
    {
        $this->put('prefix/');

        self::assertFalse($this->filesystem('prefix')->setVisibilityPublic(''));
        self::assertSame([], $this->changes());
    }

    /**
     * @throws FilesystemException
     */
    public function testAPathThatLeavesTheRootThrows(): void
    {
        $this->expectException(PathTraversalDetected::class);

        $this->filesystem->put('../file.txt', 'new');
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
        self::assertFalse($this->filesystem->createDir(''));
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
}
