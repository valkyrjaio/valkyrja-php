<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileAlreadyMovedException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidDirectoryException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidUploadedFileException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileMoveFailureException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileUnableToWriteFileException;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileUploadErrorException;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Throwable\Exception\Abstract\HttpMessageInvalidArgumentException;
use Valkyrja\Tests\Fixtures\Http\Message\File\InvalidDirectoryExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\File\InvalidUploadedFileExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\File\MoveFailureExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\File\MoveUploadedFileFixture;
use Valkyrja\Tests\Fixtures\Http\Message\File\UnableToWriteFileExceptionFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;
use function constant;
use function count;
use function error_reporting;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function is_file;
use function is_string;
use function mkdir;
use function restore_error_handler;
use function rmdir;
use function scandir;
use function set_error_handler;
use function str_repeat;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const E_ALL;

final class UploadedFileTest extends TestCase
{
    use VectorTrait;

    public static function invalidUploadErrorsProvider(): array
    {
        return [
            [UploadError::INI_SIZE],
            [UploadError::FORM_SIZE],
            [UploadError::PARTIAL],
            [UploadError::NO_FILE],
            [UploadError::NO_TMP_DIR],
            [UploadError::CANT_WRITE],
            [UploadError::EXTENSION],
        ];
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.uploaded-file.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetStreamVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.uploaded-file.get-stream');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMoveToVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.uploaded-file.move-to');
    }

    /**
     * Build the default stream that backs a vector uploaded file, with the content the input names.
     *
     * @param array<string, mixed> $input
     */
    private static function createVectorStream(array $input): Stream|null
    {
        if (! isset($input['stream'])) {
            return null;
        }

        $stream = new Stream();
        $stream->write((string) $input['stream']);
        $stream->rewind();

        return $stream;
    }

    /**
     * Build the uploaded file that a vector input names.
     *
     * @param array<string, mixed> $input
     */
    private static function createVectorUploadedFile(array $input, Stream|null $stream): UploadedFile
    {
        // Pass only the arguments the case names, so an omitted one takes the constructor's own default.
        $args = $stream !== null ? ['stream' => $stream] : [];

        foreach (['file' => 'file', 'size' => 'size', 'fileName' => 'fileName', 'mediaType' => 'mediaType'] as $key => $name) {
            if (array_key_exists($key, $input)) {
                $args[$name] = $input[$key];
            }
        }

        if (array_key_exists('error', $input)) {
            $args['uploadError'] = constant(UploadError::class . '::' . $input['error']);
        }

        return new UploadedFile(...$args);
    }

    /**
     * Make each moveTo target of a vector relative to the given directory.
     *
     * @return list<array{call: string, args?: list<mixed>}>
     */
    private static function resolveVectorTargets(mixed $steps, string $directory): array
    {
        /** @var list<array{call: string, args?: list<mixed>}> $steps */
        foreach ($steps as $index => $step) {
            if ($step['call'] === 'moveTo') {
                $steps[$index]['args'] = [$directory . '/' . (string) ($step['args'][0] ?? '')];
            }
        }

        return $steps;
    }

    /**
     * Run a closure with a new temporary directory, and remove the directory afterward.
     *
     * @template T
     *
     * @param Closure(string): T $run
     *
     * @return T
     */
    private static function runInVectorDirectory(Closure $run): mixed
    {
        $directory = sys_get_temp_dir() . '/valkyrja-vector-' . uniqid('', true);

        mkdir($directory);

        try {
            return $run($directory);
        } finally {
            self::removeVectorDirectory($directory);
        }
    }

    /**
     * Remove a directory and everything in it.
     */
    private static function removeVectorDirectory(string $directory): void
    {
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = "$directory/$entry";

            is_dir($path) ? self::removeVectorDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }

    public function testInvalidFile(): void
    {
        $this->expectException(HttpMessageInvalidArgumentException::class);

        new UploadedFile(uploadError: UploadError::OK);
    }

    #[DataProvider('invalidUploadErrorsProvider')]
    public function testInvalidFileNotThrownForUploadErrors(UploadError $error): void
    {
        $uploadedFile = new UploadedFile(uploadError: $error);

        self::assertSame($error, $uploadedFile->getError());
    }

    public function testStream(): void
    {
        $stream = new Stream();
        $stream->write($contents = 'test');

        $uploadedFile = new UploadedFile(stream: $stream, uploadError: UploadError::OK);

        $uploadedFile->getStream()->rewind();

        self::assertSame($stream, $uploadedFile->getStream());
        self::assertSame($contents, $uploadedFile->getStream()->getContents());
    }

    #[DataProvider('invalidUploadErrorsProvider')]
    public function testGetStreamUploadErrorException(UploadError $error): void
    {
        $this->expectException(UploadedFileUploadErrorException::class);

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream, uploadError: $error);
        $uploadedFile->getStream();
    }

    public function testSubsequentMoveGetStreamException(): void
    {
        $this->expectException(UploadedFileAlreadyMovedException::class);

        $file = Directory::storagePath('/UploadedFileTest-testSubsequentMoveGetStreamException.txt');

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream);
        $uploadedFile->moveTo($file);

        unlink($file);

        $uploadedFile->getStream();
    }

    public function testInvalidUploadedFileException(): void
    {
        $this->expectException(UploadedFileInvalidUploadedFileException::class);

        $uploadedFile = new InvalidUploadedFileExceptionFixture();
        $uploadedFile->getStream();
    }

    #[DataProvider('invalidUploadErrorsProvider')]
    public function testMoveUploadErrorException(UploadError $error): void
    {
        $this->expectException(UploadedFileUploadErrorException::class);

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream, uploadError: $error);
        $uploadedFile->moveTo(Directory::storagePath('/UploadedFileTest-testMoveUploadErrorException.txt'));
    }

    public function testSubsequentMoveException(): void
    {
        $this->expectException(UploadedFileAlreadyMovedException::class);

        $file = Directory::storagePath('/UploadedFileTest-testSubsequentMoveException.txt');

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream);
        $uploadedFile->moveTo($file);

        unlink($file);

        $uploadedFile->moveTo(Directory::storagePath('/UploadedFileTest-testSubsequentMoveException2.txt'));
    }

    public function testMoveTo(): void
    {
        $file  = Directory::storagePath('/UploadedFileTest-testMoveTo.txt');
        $file2 = Directory::storagePath('/UploadedFileTest-testMoveTo2.txt');
        $file3 = Directory::storagePath('/UploadedFileTest-testMoveTo3.txt');

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream);
        $uploadedFile->moveTo($file);

        // Ensure the stream was closed
        self::assertFalse($stream->isReadable());
        self::assertFalse($stream->isWritable());
        self::assertEmpty($stream->getMetadata());
        // Ensure new file was created
        self::assertFileExists($file);

        $uploadedFile2 = new UploadedFile(file: $file);
        $uploadedFile2->moveTo($file2);

        // Ensure previous file was deleted
        self::assertFileDoesNotExist($file);
        // Ensure new file was created
        self::assertFileExists($file2);

        $uploadedFile3 = new MoveUploadedFileFixture(file: $file2);
        $uploadedFile3->moveTo($file3);

        // Ensure previous file was deleted
        self::assertFileDoesNotExist($file2);
        // Ensure new file was created
        self::assertFileExists($file3);

        // Delete the last created file
        unlink($file3);
    }

    public function testMoveFailureException(): void
    {
        $this->expectException(UploadedFileMoveFailureException::class);

        $file = Directory::storagePath('/uploadedFileTest-testMoveFailureException.txt');

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream);
        $uploadedFile->moveTo($file);

        // Should fail since this is not a valid uploaded file
        $uploadedFile2 = new MoveFailureExceptionFixture(file: $file);
        $uploadedFile2->moveTo(Directory::storagePath('/uploadedFileTest-testMoveFailureException2.txt'));
    }

    public function testInvalidDirectoryException(): void
    {
        $this->expectException(UploadedFileInvalidDirectoryException::class);

        // Should fail since this is not a valid uploaded file
        $uploadedFile2 = new InvalidDirectoryExceptionFixture(file: Directory::storagePath('/uploadedFileTest-testInvalidDirectoryException.txt'));
        $uploadedFile2->moveTo(Directory::storagePath('/uploadedFileTest-testInvalidDirectoryException2.txt'));
    }

    public function testUnableToWriteFileException(): void
    {
        $this->expectException(UploadedFileUnableToWriteFileException::class);

        // Should fail since this is not a valid uploaded file
        $uploadedFile2 = new UnableToWriteFileExceptionFixture(file: Directory::storagePath('/uploadedFileTest-testUnableToWriteFileException.txt'));
        $uploadedFile2->moveTo(Directory::storagePath('/uploadedFileTest-testUnableToWriteFileException2.txt'));
    }

    public function testMoveToAPathThatCannotBeOpenedRaisesNoWarning(): void
    {
        $errors = [];

        $stream = new Stream();
        $stream->write('test');

        $uploadedFile = new UploadedFile(stream: $stream);

        // PHPUnit removes the warnings from the level, which makes each one look silenced
        $errorReporting = error_reporting(E_ALL);

        set_error_handler(static function (int $level, string $message) use (&$errors): bool {
            // PHP calls the handler for a silenced error as well
            if ((error_reporting() & $level) !== 0) {
                $errors[] = $message;
            }

            return true;
        });

        try {
            // A directory cannot be opened as a file
            $uploadedFile->moveTo(Directory::storagePath());

            self::fail('The move to a directory did not fail');
        } catch (UploadedFileUnableToWriteFileException) {
            self::assertSame([], $errors);
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
        }
    }

    public function testGetSize(): void
    {
        $uploadedFile  = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetSize.txt'));
        $uploadedFile2 = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetSize.txt'), size: $size = 1);

        self::assertFalse($uploadedFile->hasSize());
        self::assertTrue($uploadedFile2->hasSize());
        self::assertSame($size, $uploadedFile2->getSize());
    }

    public function testGetSizeReturnsEmptyStringWhenNonExistent(): void
    {
        $uploadedFile = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetSizeReturnsEmptyStringWhenNonExistent.txt'));

        self::assertSame(0, $uploadedFile->getSize());
    }

    public function testGetError(): void
    {
        $uploadedFile  = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetError.txt'));
        $uploadedFile2 = new UploadedFile(uploadError: $error = UploadError::NO_FILE);

        self::assertSame(UploadError::OK, $uploadedFile->getError());
        self::assertSame($error, $uploadedFile2->getError());
    }

    public function testGetClientFilename(): void
    {
        $uploadedFile  = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientFilename.txt'));
        $uploadedFile2 = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientFilename.txt'), fileName: $fileName = 'test');

        self::assertFalse($uploadedFile->hasClientFilename());
        self::assertTrue($uploadedFile2->hasClientFilename());
        self::assertSame($fileName, $uploadedFile2->getClientFilename());
    }

    public function testGetClientFilenameReturnsEmptyStringWhenNonExistent(): void
    {
        $uploadedFile = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientFilenameReturnsEmptyStringWhenNonExistent.txt'));

        self::assertSame('', $uploadedFile->getClientFilename());
    }

    public function testGetClientMediaType(): void
    {
        $uploadedFile  = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientMediaType.txt'));
        $uploadedFile2 = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientMediaType.txt'), mediaType: $mediaType = 'txt');

        self::assertFalse($uploadedFile->hasClientMediaType());
        self::assertTrue($uploadedFile2->hasClientMediaType());
        self::assertSame($mediaType, $uploadedFile2->getClientMediaType());
    }

    public function testGetClientMediaTypeReturnsEmptyStringWhenNonExistent(): void
    {
        $uploadedFile = new UploadedFile(file: Directory::storagePath('/uploadedFileTest-testGetClientMediaTypeReturnsEmptyStringWhenNonExistent.txt'));

        self::assertSame('', $uploadedFile->getClientMediaType());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $file = self::createVectorUploadedFile($input, self::createVectorStream($input));

            return [
                'size'               => $file->getSize(),
                'hasSize'            => $file->hasSize(),
                'clientFilename'     => $file->getClientFilename(),
                'hasClientFilename'  => $file->hasClientFilename(),
                'clientMediaType'    => $file->getClientMediaType(),
                'hasClientMediaType' => $file->hasClientMediaType(),
                'failed'             => $file->getError() !== UploadError::OK,
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetStreamVectors')]
    public function testGetStreamVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return self::runInVectorDirectory(static function (string $directory) use ($input): array {
                $file = self::createVectorUploadedFile($input, self::createVectorStream($input));

                $steps = self::resolveVectorTargets($input['steps'] ?? [], $directory);

                $results = self::runVectorSteps($file, $steps);

                // A case whose last step is getStream already holds the stream, so the operation runs once.
                $stream  = $steps !== [] && $steps[count($steps) - 1]['call'] === 'getStream'
                    ? $results[count($results) - 1]
                    : $file->getStream();
                $content = (string) $stream;
                $source  = $input['file'] ?? null;

                return [
                    'content'     => $content,
                    'sourceAfter' => is_string($source) ? file_get_contents($source) : null,
                ];
            });
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideMoveToVectors')]
    public function testMoveToVectors(array $case): void
    {
        /** @var array<string, mixed> $case */
        $case = self::decodeVectorBytes($case);

        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return self::runInVectorDirectory(static function (string $directory) use ($input): array {
                /** @var list<string> $directories */
                $directories = $input['directories'] ?? [];

                foreach ($directories as $subdirectory) {
                    mkdir("$directory/$subdirectory");
                }

                $stream = self::createVectorStream($input);
                $file   = self::createVectorUploadedFile($input, $stream);
                $steps  = self::resolveVectorTargets($input['steps'] ?? [], $directory);

                if (isset($input['position'])) {
                    $stream?->seek((int) $input['position']);
                }

                self::runVectorSteps($file, $steps);

                /** @var string $target */
                $target = $steps[count($steps) - 1]['args'][0];
                $source = $input['file'] ?? null;

                return [
                    'target'         => file_get_contents($target),
                    'sourceExists'   => is_string($source) ? is_file($source) : null,
                    'streamReadable' => $stream?->isReadable(),
                ];
            });
        });
    }

    public function testGetStreamKeepsTheContentsOfTheFile(): void
    {
        $file = Directory::storagePath('/UploadedFileTest-testGetStreamKeepsTheContentsOfTheFile.txt');
        file_put_contents($file, $contents = "test\x00\xFF\xFE\r\n");

        try {
            $uploadedFile = new UploadedFile(file: $file);

            self::assertSame($contents, $uploadedFile->getStream()->getContents());
            self::assertSame($contents, file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function testMoveToKeepsTheContentsOfTheFile(): void
    {
        $file   = Directory::storagePath('/UploadedFileTest-testMoveToKeepsTheContentsOfTheFile.txt');
        $target = Directory::storagePath('/UploadedFileTest-testMoveToKeepsTheContentsOfTheFile2.txt');
        file_put_contents($file, $contents = "test\x00\xFF\xFE\r\n");

        new UploadedFile(file: $file)->moveTo($target);

        $moved = file_get_contents($target);
        unlink($target);

        self::assertSame($contents, $moved);
        self::assertFileDoesNotExist($file);
    }

    public function testMoveToWritesTheWholeContent(): void
    {
        $file    = Directory::storagePath('/UploadedFileTest-testMoveToWritesTheWholeContent.txt');
        $content = str_repeat('0123456789', 1000);

        $stream = new Stream();
        $stream->write($content);

        new UploadedFile(stream: $stream)->moveTo($file);

        $moved = file_get_contents($file);
        unlink($file);

        self::assertSame($content, $moved);
    }

    public function testMoveToWithAnUploadErrorCreatesNoFile(): void
    {
        $file = Directory::storagePath('/UploadedFileTest-testMoveToWithAnUploadErrorCreatesNoFile.txt');

        try {
            new UploadedFile(stream: new Stream(), uploadError: UploadError::PARTIAL)->moveTo($file);

            self::fail('A file with an upload error must not move');
        } catch (UploadedFileUploadErrorException) {
            self::assertFileDoesNotExist($file);
        }
    }

    public function testASecondMoveToCreatesNoFile(): void
    {
        $file  = Directory::storagePath('/UploadedFileTest-testASecondMoveToCreatesNoFile.txt');
        $file2 = Directory::storagePath('/UploadedFileTest-testASecondMoveToCreatesNoFile2.txt');

        $uploadedFile = new UploadedFile(stream: new Stream());
        $uploadedFile->moveTo($file);

        unlink($file);

        try {
            $uploadedFile->moveTo($file2);

            self::fail('A moved file must not move again');
        } catch (UploadedFileAlreadyMovedException) {
            self::assertFileDoesNotExist($file2);
        }
    }
}
