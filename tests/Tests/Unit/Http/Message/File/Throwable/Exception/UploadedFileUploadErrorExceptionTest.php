<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Throwable\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\File\Constant\UploadErrorExceptionMessage;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidUploadErrorException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileUploadErrorException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function constant;

final class UploadedFileUploadErrorExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{UploadError, string}>
     */
    public static function provideUploadErrors(): array
    {
        return [
            'form size'  => [UploadError::FORM_SIZE, UploadErrorExceptionMessage::FORM_SIZE_MESSAGE],
            'ini size'   => [UploadError::INI_SIZE, UploadErrorExceptionMessage::INI_SIZE_MESSAGE],
            'partial'    => [UploadError::PARTIAL, UploadErrorExceptionMessage::PARTIAL_MESSAGE],
            'no file'    => [UploadError::NO_FILE, UploadErrorExceptionMessage::NO_FILE_MESSAGE],
            'no tmp dir' => [UploadError::NO_TMP_DIR, UploadErrorExceptionMessage::NO_TMP_DIR_MESSAGE],
            'cant write' => [UploadError::CANT_WRITE, UploadErrorExceptionMessage::CANT_WRITE_MESSAGE],
            'extension'  => [UploadError::EXTENSION, UploadErrorExceptionMessage::EXTENSION_MESSAGE],
        ];
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.throwable.exception.uploaded-file-upload-error-exception.construct');
    }

    #[DataProvider('provideUploadErrors')]
    public function testMessageMatchesUploadError(UploadError $uploadError, string $expectedMessage): void
    {
        $exception = new UploadedFileUploadErrorException($uploadError);

        self::assertSame($expectedMessage, $exception->getMessage());
    }

    public function testPreservesCodeAndPrevious(): void
    {
        $previous  = new UploadedFileUploadErrorException(UploadError::NO_FILE);
        $exception = new UploadedFileUploadErrorException(UploadError::PARTIAL, 7, $previous);

        self::assertSame(7, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    public function testOkErrorThrowsInvalidUploadErrorException(): void
    {
        $this->expectException(UploadedFileInvalidUploadErrorException::class);
        $this->expectExceptionMessage(UploadErrorExceptionMessage::OK_MESSAGE);

        new UploadedFileUploadErrorException(UploadError::OK);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): string => new UploadedFileUploadErrorException(constant(UploadError::class . '::' . (string) $input))->getMessage());
    }
}
