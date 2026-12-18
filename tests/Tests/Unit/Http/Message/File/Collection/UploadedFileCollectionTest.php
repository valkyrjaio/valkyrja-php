<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Collection;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Valkyrja\Http\Message\File\Collection\Contract\UploadedFileCollectionContract;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidKeyException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidParamException;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;

final class UploadedFileCollectionTest extends TestCase
{
    use VectorTrait;

    protected UploadedFileCollection $fileData;

    protected UploadedFileContract $file;

    protected UploadedFileContract $file2;

    protected UploadedFileContract $file3;

    /**
     * @return array<string, array{0: array<array-key, mixed>, 1: string}>
     */
    public static function invalidFilesProvider(): array
    {
        return [
            'a file that is not in a list' => [['avatar' => new stdClass()], 'Files must be a non-empty list of UploadedFileContract instances'],
            'an empty list'                => [['avatar' => []], 'Files must be a non-empty list of UploadedFileContract instances'],
            'a map of files'               => [['avatar' => ['a' => new stdClass()]], 'Files must be a non-empty list of UploadedFileContract instances'],
            'a value that is not a file'   => [['avatar' => [new stdClass()]], 'File must be an UploadedFileContract instance'],
        ];
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetValuesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.get-values');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.has');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetOnlyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.get-only');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAllExceptVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.get-all-except');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.with');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.collection.uploaded-file-collection.with-added');
    }

    /**
     * Build the uploaded files that a vector input names, one list for each name.
     *
     * @param array<string, mixed> $files The files of the vector input
     *
     * @return array<string, mixed>
     */
    private static function createVectorFiles(array $files): array
    {
        $created = [];

        foreach ($files as $name => $list) {
            /** @var list<array{fileName: string}|null> $list */
            $created[$name] = array_map(
                static fn (array|null $file): UploadedFileContract|null => $file === null
                    ? null
                    : new UploadedFile(stream: new Stream(), fileName: $file['fileName']),
                $list
            );
        }

        return $created;
    }

    /**
     * Project files to a list of each name with the client file names of its files.
     *
     * @return list<array{0: array-key, 1: list<string>}>
     */
    private static function projectVectorFiles(mixed $files): array
    {
        $projected = [];

        /** @var array<array-key, list<UploadedFileContract>> $files */
        foreach ($files as $name => $list) {
            $projected[] = [
                $name,
                array_map(static fn (UploadedFileContract $file): string => (string) $file->getClientFilename(), $list),
            ];
        }

        return $projected;
    }

    /**
     * Build the collection that a vector input names.
     */
    private static function createVectorCollection(mixed $input): UploadedFileCollection
    {
        /** @var array{files: array<string, mixed>} $input */
        return new UploadedFileCollection(self::createVectorFiles($input['files']));
    }

    /**
     * Get the names that a vector input passes to the method.
     *
     * @return list<string>
     */
    private static function vectorArgs(mixed $input): array
    {
        /** @var array{args: list<string>} $input */
        return $input['args'];
    }

    /**
     * Call a copying method with the files that a vector input names, and project the copy and the receiver.
     *
     * @param Closure(UploadedFileCollection, array<string, mixed>): UploadedFileCollection $copy The copying call
     *
     * @return array{result: list<array{0: array-key, 1: list<string>}>, original: list<array{0: array-key, 1: list<string>}>}
     */
    private static function callVectorCopy(mixed $input, Closure $copy): array
    {
        /** @var array{files: array<string, mixed>, args: list<array<string, mixed>>} $input */
        $collection = self::createVectorCollection($input);
        $result     = $copy($collection, self::createVectorFiles($input['args'][0]));

        return [
            'result'   => self::projectVectorFiles($result->getAll()),
            'original' => self::projectVectorFiles($collection->getAll()),
        ];
    }

    protected function setUp(): void
    {
        $this->file     = self::createStub(UploadedFileContract::class);
        $this->file2    = self::createStub(UploadedFileContract::class);
        $this->file3    = self::createStub(UploadedFileContract::class);
        $this->fileData = new UploadedFileCollection([
            'avatar' => [$this->file],
            'docs[]' => [$this->file2, $this->file3],
        ]);
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(UploadedFileCollectionContract::class, $this->fileData);
    }

    public function testConstructorWithNoFiles(): void
    {
        self::assertSame([], new UploadedFileCollection()->getAll());
    }

    public function testGetReturnsTheFirstFile(): void
    {
        self::assertSame($this->file, $this->fileData->get('avatar'));
        self::assertSame($this->file2, $this->fileData->get('docs[]'));
    }

    public function testGetThrowsForAMissingName(): void
    {
        $this->expectException(UploadedFileInvalidKeyException::class);
        $this->expectExceptionMessage("The provided key 'missing' does not exist in the collection");

        $this->fileData->get('missing');
    }

    public function testGetValuesReturnsEveryFileInOrder(): void
    {
        self::assertSame([$this->file2, $this->file3], $this->fileData->getValues('docs[]'));
    }

    public function testGetValuesReturnsAnEmptyListForAMissingName(): void
    {
        self::assertSame([], $this->fileData->getValues('missing'));
    }

    public function testHas(): void
    {
        self::assertTrue($this->fileData->has('avatar'));
        self::assertFalse($this->fileData->has('missing'));
    }

    public function testGetAll(): void
    {
        self::assertSame(
            ['avatar' => [$this->file], 'docs[]' => [$this->file2, $this->file3]],
            $this->fileData->getAll()
        );
    }

    public function testGetOnly(): void
    {
        self::assertSame(['avatar' => [$this->file]], $this->fileData->getOnly('avatar', 'missing'));
    }

    public function testGetAllExcept(): void
    {
        self::assertSame(['docs[]' => [$this->file2, $this->file3]], $this->fileData->getAllExcept('avatar'));
    }

    public function testGetOnlyAndGetAllExceptMatchANumericName(): void
    {
        $fileData = new UploadedFileCollection(['0' => [$this->file], '123' => [$this->file2]]);

        self::assertSame([123 => [$this->file2]], $fileData->getOnly('123'));
        self::assertSame([123 => [$this->file2]], $fileData->getAllExcept(0));
    }

    public function testWithReplacesTheCollection(): void
    {
        $new = $this->fileData->with(['photo' => [$this->file3]]);

        self::assertNotSame($this->fileData, $new);
        self::assertSame(['photo' => [$this->file3]], $new->getAll());
        self::assertTrue($this->fileData->has('avatar'));
    }

    public function testWithAddedAppendsToEachList(): void
    {
        $new = $this->fileData->withAdded(['avatar' => [$this->file2], 'photo' => [$this->file3]]);

        self::assertNotSame($this->fileData, $new);
        self::assertSame([$this->file, $this->file2], $new->getValues('avatar'));
        self::assertSame([$this->file3], $new->getValues('photo'));
        self::assertSame([$this->file], $this->fileData->getValues('avatar'));
    }

    /**
     * @param array<array-key, mixed> $files The files
     */
    #[DataProvider('invalidFilesProvider')]
    public function testConstructorThrowsForInvalidFiles(array $files, string $message): void
    {
        $this->expectException(UploadedFileInvalidParamException::class);
        $this->expectExceptionMessage($message);

        /* @phpstan-ignore-next-line */
        new UploadedFileCollection($files);
    }

    public function testWithThrowsForInvalidFiles(): void
    {
        $this->expectException(UploadedFileInvalidParamException::class);

        /* @phpstan-ignore-next-line */
        $this->fileData->with(['avatar' => $this->file]);
    }

    public function testWithAddedThrowsForInvalidFiles(): void
    {
        $this->expectException(UploadedFileInvalidParamException::class);

        /* @phpstan-ignore-next-line */
        $this->fileData->withAdded(['avatar' => [new stdClass()]]);
    }

    public function testFromArrayFlattensANestedArrayIntoBracketNames(): void
    {
        $fileData = UploadedFileCollection::fromArray([
            'avatar' => $this->file,
            'docs'   => [$this->file2, $this->file3],
            'form'   => ['photo' => $this->file],
        ]);

        self::assertSame(
            [
                'avatar'      => [$this->file],
                'docs[]'      => [$this->file2, $this->file3],
                'form[photo]' => [$this->file],
            ],
            $fileData->getAll()
        );
    }

    public function testFromArrayThrowsForAValueThatIsNotAFile(): void
    {
        $this->expectException(UploadedFileInvalidParamException::class);

        UploadedFileCollection::fromArray(['avatar' => 'not a file']);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{files: array<string, mixed>} $input */
            return self::projectVectorFiles(new UploadedFileCollection(self::createVectorFiles($input['files']))->getAll());
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var UploadedFileContract $file */
            $file = self::createVectorCollection($input)->get(...self::vectorArgs($input));

            return (string) $file->getClientFilename();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetValuesVectors')]
    public function testGetValuesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var list<UploadedFileContract> $files */
            $files = self::createVectorCollection($input)->getValues(...self::vectorArgs($input));

            return array_map(static fn (UploadedFileContract $file): string => (string) $file->getClientFilename(), $files);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideHasVectors')]
    public function testHasVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): bool => self::createVectorCollection($input)->has(...self::vectorArgs($input)));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetOnlyVectors')]
    public function testGetOnlyVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::projectVectorFiles(self::createVectorCollection($input)->getOnly(...self::vectorArgs($input))));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetAllExceptVectors')]
    public function testGetAllExceptVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::projectVectorFiles(self::createVectorCollection($input)->getAllExcept(...self::vectorArgs($input))));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithVectors')]
    public function testWithVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::callVectorCopy(
            $input,
            static fn (UploadedFileCollection $collection, array $files): UploadedFileCollection => $collection->with($files)
        ));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAddedVectors')]
    public function testWithAddedVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::callVectorCopy(
            $input,
            static fn (UploadedFileCollection $collection, array $files): UploadedFileCollection => $collection->withAdded($files)
        ));
    }
}
