<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Factory;

use Override;
use Psr\Http\Message\UploadedFileInterface;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\Contract\UploadedFileContract;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\File\Factory\PsrUploadedFileFactory;
use Valkyrja\Http\Message\File\Psr\UploadedFile as PsrUploadedFile;
use Valkyrja\Http\Message\File\Throwable\Exception\UploadedFileInvalidParamException;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Stream\Psr\Stream as PsrStream;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;

final class PsrUploadedFileFactoryTest extends TestCase
{
    public function testFromPsr(): void
    {
        $stream = new Stream();
        $stream->write($contents = 'test');

        $uploadedFile    = new UploadedFile(
            stream: $stream,
            uploadError: $error   = UploadError::OK,
            size: $size           = 1,
            fileName: $fileName   = 'test',
            mediaType: $mediaType = 'txt',
        );
        $psrUploadedFile = new PsrUploadedFile($uploadedFile);

        $uploadedFileFromFactory = PsrUploadedFileFactory::fromPsr($psrUploadedFile);

        self::assertSame($contents, $uploadedFileFromFactory->getStream()->getContents());
        self::assertSame($size, $uploadedFileFromFactory->getSize());
        self::assertSame($error, $uploadedFileFromFactory->getError());
        self::assertSame($fileName, $uploadedFileFromFactory->getClientFilename());
        self::assertSame($mediaType, $uploadedFileFromFactory->getClientMediaType());
    }

    public function testFromPsrArray(): void
    {
        $stream = new Stream();
        $stream->write($contents = 'test');

        $stream2 = new Stream();
        $stream2->write($contents2 = 'test');

        $uploadedFile    = new UploadedFile(
            stream: $stream,
            uploadError: $error   = UploadError::OK,
            size: $size           = 1,
            fileName: $fileName   = 'test',
            mediaType: $mediaType = 'txt',
        );
        $psrUploadedFile = new PsrUploadedFile($uploadedFile);

        $uploadedFile2    = new UploadedFile(
            stream: $stream2,
            uploadError: $error2   = UploadError::OK,
            size: $size2           = 1,
            fileName: $fileName2   = 'test',
            mediaType: $mediaType2 = 'txt',
        );
        $psrUploadedFile2 = new PsrUploadedFile($uploadedFile2);

        $fromPsrArray = PsrUploadedFileFactory::fromPsrArray([$psrUploadedFile, $psrUploadedFile2]);

        $uploadedFileFromFactory  = $fromPsrArray->get(0);
        $uploadedFileFromFactory2 = $fromPsrArray->get(1);

        self::assertSame($contents, $uploadedFileFromFactory->getStream()->getContents());
        self::assertSame($size, $uploadedFileFromFactory->getSize());
        self::assertSame($error, $uploadedFileFromFactory->getError());
        self::assertSame($fileName, $uploadedFileFromFactory->getClientFilename());
        self::assertSame($mediaType, $uploadedFileFromFactory->getClientMediaType());

        self::assertSame($contents2, $uploadedFileFromFactory2->getStream()->getContents());
        self::assertSame($size2, $uploadedFileFromFactory2->getSize());
        self::assertSame($error2, $uploadedFileFromFactory2->getError());
        self::assertSame($fileName2, $uploadedFileFromFactory2->getClientFilename());
        self::assertSame($mediaType2, $uploadedFileFromFactory2->getClientMediaType());
    }

    public function testFromPsrArrayWithNestedArray(): void
    {
        $stream = new Stream();
        $stream->write($contents = 'nested-test');

        $uploadedFile    = new UploadedFile(
            stream: $stream,
            uploadError: UploadError::OK,
            size: 1,
            fileName: 'nested.txt',
            mediaType: 'txt',
        );
        $psrUploadedFile = new PsrUploadedFile($uploadedFile);

        $fromPsrArray = PsrUploadedFileFactory::fromPsrArray(['docs' => [$psrUploadedFile], 'form' => ['photo' => $psrUploadedFile]]);

        self::assertSame(['docs[]', 'form[photo]'], array_keys($fromPsrArray->getAll()));
        self::assertSame($contents, $fromPsrArray->get('docs[]')->getStream()->getContents());
    }

    public function testFromPsrArrayThrowsForAValueThatIsNotAFile(): void
    {
        $this->expectException(UploadedFileInvalidParamException::class);

        PsrUploadedFileFactory::fromPsrArray(['avatar' => 'not a file']);
    }

    public function testToPsrArrayNestsTheBracketNames(): void
    {
        $stream = new Stream();
        $stream->write($contents = 'inner-test');
        $stream->rewind();

        $innerFile  = new UploadedFile(
            stream: $stream,
            uploadError: UploadError::OK,
            size: 1,
            fileName: 'inner.txt',
            mediaType: 'txt',
        );
        $collection = new UploadedFileCollection([
            'avatar'      => [$innerFile],
            'docs[]'      => [$innerFile, $innerFile],
            'form[photo]' => [$innerFile],
        ]);

        $result = PsrUploadedFileFactory::toPsrArray($collection);

        self::assertSame(['avatar', 'docs', 'form'], array_keys($result));
        self::assertInstanceOf(PsrUploadedFile::class, $result['avatar']);
        self::assertIsArray($result['docs']);
        self::assertCount(2, $result['docs']);
        self::assertIsArray($result['form']);
        self::assertInstanceOf(PsrUploadedFile::class, $result['form']['photo']);
        self::assertSame($contents, $result['form']['photo']->getStream()->getContents());
    }

    public function testFromPsrReadsAnUnknownSizeAsNoSize(): void
    {
        $psrFile = self::createStub(UploadedFileInterface::class);
        $psrFile->method('getStream')->willReturn(new PsrStream());
        $psrFile->method('getError')->willReturn(0);
        $psrFile->method('getSize')->willReturn(null);

        $file = PsrUploadedFileFactory::fromPsr($psrFile);

        self::assertFalse($file->hasSize());
        self::assertSame(0, $file->getSize());
    }

    public function testFromPsrArrayRunsAnOverrideOfFromPsr(): void
    {
        $factory = new class extends PsrUploadedFileFactory {
            #[Override]
            public static function fromPsr(UploadedFileInterface $file): UploadedFileContract
            {
                return new UploadedFile(stream: new Stream(), fileName: 'override');
            }
        };

        $files = $factory::fromPsrArray(['file' => new PsrUploadedFile(new UploadedFile(stream: new Stream(), fileName: 'original'))]);
        $file  = $files->get('file');

        self::assertInstanceOf(UploadedFileContract::class, $file);
        self::assertSame('override', $file->getClientFilename());
    }
}
