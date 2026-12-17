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

use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Valkyrja\Http\Message\File\Collection\Contract\UploadedFileCollectionContract;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidKeyException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidParamException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class UploadedFileCollectionTest extends TestCase
{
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
}
