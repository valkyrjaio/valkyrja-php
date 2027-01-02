<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Stream;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Enum\ModeTranslation;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamInvalidLengthException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamInvalidStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamReadException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamSeekException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamTellException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamWriteException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnreadableStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnseekableStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnwritableStreamException;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\FalseFstatStreamFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\StreamReadExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\StreamSeekExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\StreamTellExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\StreamWriteExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function constant;
use function count;
use function is_array;
use function serialize;
use function str_repeat;
use function unserialize;

use const SEEK_END;

final class StreamTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCloseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.close');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDetachVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.detach');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideEofVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.eof');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetBytesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.get-bytes');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContentsVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.get-contents');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetMetadataItemVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.get-metadata-item');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetSizeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.get-size');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsReadableVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.is-readable');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsSeekableVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.is-seekable');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsWritableVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.is-writable');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideReadVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.read');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRewindVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.rewind');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSeekVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.seek');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideTellVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.tell');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideToStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.to-string');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteBytesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.write-bytes');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWriteVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.stream.stream.write');
    }

    /**
     * @return array<string, array{Mode}>
     */
    public static function provideWriteOnlyModes(): array
    {
        return [
            'w' => [Mode::WRITE],
            'a' => [Mode::WRITE_END],
            'x' => [Mode::CREATE_WRITE],
            'c' => [Mode::WRITE_CREATE],
        ];
    }

    /**
     * Build the stream that a vector input names, run its steps, and project each result.
     *
     * @return list<mixed>
     */
    private static function runStreamVector(mixed $input): array
    {
        /** @var array{mode?: string, steps: list<array{call: string, args?: list<mixed>}>} $input */
        $stream = isset($input['mode'])
            ? new Stream(PhpWrapper::temp, constant(Mode::class . '::' . $input['mode']))
            : new Stream();

        return self::runVectorSteps(
            $stream,
            $input['steps'],
            static fn (string $call, mixed $result): mixed => match ($call) {
                'detach'      => $result !== null,
                'getMetadata' => is_array($result) ? count($result) : $result,
                default       => $result,
            }
        );
    }

    /**
     * Run a vector that names the byte methods, which are `write` and `getContents` here because a PHP string holds bytes.
     *
     * @return list<mixed>
     */
    private static function runStreamByteVector(mixed $input): array
    {
        /** @var array{mode?: string, steps: list<array{call: string, args?: list<mixed>}>} $input */
        foreach ($input['steps'] as $index => $step) {
            $input['steps'][$index]['call'] = match ($step['call']) {
                'writeBytes' => 'write',
                'getBytes'   => 'getContents',
                default      => $step['call'],
            };
        }

        return self::runStreamVector($input);
    }

    public function testIsSeekable(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isSeekable());

        $stream->detach();

        self::assertFalse($stream->isSeekable());
    }

    public function testSeek(): void
    {
        $stream = new Stream();
        $stream->write('pie');
        $stream->seek(0);

        self::assertSame('pie', $stream->getContents());

        $stream->seek(1);

        self::assertSame('ie', $stream->getContents());
    }

    public function testSeekFailure(): void
    {
        $this->expectException(HttpStreamStreamSeekException::class);

        $stream = new StreamSeekExceptionFixture();
        $stream->seek(1);
    }

    public function testUnSeekFailure(): void
    {
        $this->expectException(HttpStreamUnseekableStreamException::class);

        $stream = new UnseekableStreamExceptionFixture();
        $stream->seek(1);
    }

    public function testIsReadable(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isReadable());

        $stream->detach();

        self::assertFalse($stream->isReadable());
    }

    public function testRead(): void
    {
        $stream = new Stream();

        $result = $stream->read(4096);

        self::assertEmpty($result);
    }

    #[DataProvider('provideWriteOnlyModes')]
    public function testWriteOnlyModeWritesAndDoesNotRead(Mode $mode): void
    {
        foreach ([PhpWrapper::temp, PhpWrapper::memory, 'php://temp/maxmemory:1024'] as $wrapper) {
            $stream = new Stream($wrapper, $mode);

            self::assertTrue($stream->isWritable());
            self::assertFalse($stream->isReadable());
            self::assertSame(4, $stream->write('test'));
            self::assertSame(4, $stream->getSize());
            self::assertSame('', $stream->__toString());
        }
    }

    #[DataProvider('provideWriteOnlyModes')]
    public function testReadOfAWriteOnlyModeThrows(Mode $mode): void
    {
        $this->expectException(HttpStreamUnreadableStreamException::class);

        new Stream(mode: $mode)->read(1);
    }

    #[DataProvider('provideWriteOnlyModes')]
    public function testGetContentsOfAWriteOnlyModeThrows(Mode $mode): void
    {
        $this->expectException(HttpStreamUnreadableStreamException::class);

        new Stream(mode: $mode)->getContents();
    }

    public function testTheWrapperLimitsTheMode(): void
    {
        self::assertFalse(new Stream(PhpWrapper::input)->isWritable());
        self::assertFalse(new Stream(PhpWrapper::output)->isReadable());
    }

    public function testTheModeLimitsTheWrapper(): void
    {
        self::assertFalse(new Stream(PhpWrapper::output, Mode::READ)->isWritable());
    }

    public function testReadOfZeroBytesReturnsAnEmptyString(): void
    {
        $stream = new Stream();
        $stream->write('test');
        $stream->seek(1);

        self::assertSame('', $stream->read(0));
        self::assertSame(1, $stream->tell());
    }

    public function testReadOfZeroBytesAfterDetach(): void
    {
        $this->expectException(HttpStreamInvalidStreamException::class);

        $stream = new Stream();
        $stream->detach();
        $stream->read(0);
    }

    public function testReadInvalidLength(): void
    {
        $this->expectException(HttpStreamInvalidLengthException::class);

        $stream = new Stream();

        $stream->read(-1);
    }

    public function testReadFailure(): void
    {
        $this->expectException(HttpStreamStreamReadException::class);

        $stream = new StreamReadExceptionFixture();
        $stream->read(4096);
    }

    public function testReadAfterDetach(): void
    {
        $this->expectException(HttpStreamInvalidStreamException::class);

        $stream = new Stream();
        $stream->detach();
        $stream->read(4096);
    }

    public function testReadUsingWritableOnlyMode(): void
    {
        $this->expectException(HttpStreamUnreadableStreamException::class);

        $stream = new Stream(PhpWrapper::output);
        $stream->read(4096);
    }

    public function testIsWritable(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isWritable());

        $stream->detach();

        self::assertFalse($stream->isWritable());
    }

    public function testWrite(): void
    {
        $stream = new Stream();

        $result = $stream->write('pie');

        self::assertGreaterThan(0, $result);
    }

    public function testWriteFailure(): void
    {
        $this->expectException(HttpStreamStreamWriteException::class);

        $stream = new StreamWriteExceptionFixture();
        $stream->write('pie');
    }

    public function testWriteAfterDetach(): void
    {
        $this->expectException(HttpStreamInvalidStreamException::class);

        $stream = new Stream();
        $stream->detach();
        $stream->write('pie');
    }

    public function testWriteUsingReadableOnlyMode(): void
    {
        $this->expectException(HttpStreamUnwritableStreamException::class);

        $stream = new Stream(PhpWrapper::input);

        $stream->write('pie');
    }

    public function testToString(): void
    {
        $contents = 'pie';

        $stream = new Stream();
        $stream->write($contents);

        self::assertSame($contents, $stream->__toString());

        $stream->seek(2);

        // Regardless of what is read before __toString is called it should always return the whole content of the stream
        self::assertSame($contents, $stream->__toString());

        $stream->eof();

        // Regardless of what is read before __toString is called it should always return the whole content of the stream
        self::assertSame($contents, $stream->__toString());

        $stream->detach();

        // Non-readable stream should return an empty string
        self::assertEmpty($stream->__toString());
    }

    public function testToStringFailureEmptyString(): void
    {
        $contents = 'pie';

        $stream = new StreamReadExceptionFixture();
        $stream->write($contents);

        self::assertNotSame($contents, $stream->__toString());
        self::assertEmpty($stream->__toString());
    }

    public function testClose(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isSeekable());

        $stream->close();

        self::assertFalse($stream->isSeekable());
    }

    public function testCloseInvalidStream(): void
    {
        $stream = new Stream();
        $stream->detach();

        self::assertFalse($stream->isSeekable());

        $stream->close();

        self::assertFalse($stream->isSeekable());
    }

    public function testDetach(): void
    {
        $stream = new Stream();

        self::assertTrue($stream->isSeekable());

        $resource = $stream->detach();

        self::assertFalse($stream->isSeekable());
        self::assertIsResource($resource);
    }

    public function testGetSize(): void
    {
        $stream = new Stream();
        $stream->write('pie');

        self::assertSame(3, $stream->getSize());

        $stream->write('test');

        self::assertSame(7, $stream->getSize());

        $stream->detach();

        self::assertSame(0, $stream->getSize());

        $stream2 = new FalseFstatStreamFixture();

        self::assertSame(0, $stream2->getSize());
    }

    public function testTell(): void
    {
        $stream = new Stream();
        $stream->write('pie');

        self::assertSame(3, $stream->tell());

        $stream->seek(2);

        self::assertSame(2, $stream->tell());

        $stream->getContents();

        self::assertSame(3, $stream->tell());

        $stream->rewind();

        self::assertSame(0, $stream->tell());
    }

    public function testTellFailure(): void
    {
        $this->expectException(HttpStreamStreamTellException::class);

        $stream = new StreamTellExceptionFixture();
        $stream->tell();
    }

    public function testTellInvalidStream(): void
    {
        $this->expectException(HttpStreamInvalidStreamException::class);

        $stream = new Stream();
        $stream->detach();
        $stream->tell();
    }

    public function testEof(): void
    {
        $contents = 'pie';

        $stream = new Stream();
        $stream->write($contents);

        // self::assertTrue($stream->eof());

        $stream->rewind();

        self::assertFalse($stream->eof());

        self::assertSame($contents, $stream->getContents());

        self::assertTrue($stream->eof());
        self::assertEmpty($stream->getContents());

        $stream->detach();

        self::assertTrue($stream->eof());
    }

    public function testGetContents(): void
    {
        $contents = 'pie';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        self::assertSame($contents, $stream->getContents());

        $stream->seek(2);

        self::assertSame('e', $stream->getContents());
    }

    public function testGetContentsFailure(): void
    {
        $this->expectException(HttpStreamStreamReadException::class);

        $stream = new StreamReadExceptionFixture();
        $stream->getContents();
    }

    public function testGetContentsNonReadable(): void
    {
        $this->expectException(HttpStreamUnreadableStreamException::class);

        $stream = new Stream();
        $stream->detach();
        $stream->getContents();
    }

    public function testGetMetadata(): void
    {
        $stream = new Stream();

        self::assertIsArray($stream->getMetadata());
        self::assertTrue($stream->getMetadataItem('seekable'));
        self::assertNull($stream->getMetadataItem('nonexistent'));

        $stream->detach();

        self::assertEmpty($stream->getMetadata());
        self::assertNull($stream->getMetadataItem('seekable'));
    }

    public function testInvalidStream(): void
    {
        $this->expectException(HttpStreamInvalidStreamException::class);

        @new Stream('/non-existent', Mode::READ);
    }

    public function testSerializeAndUnserialize(): void
    {
        $contents = 'Test stream content';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertInstanceOf(Stream::class, $unserialized);
        self::assertSame($contents, (string) $unserialized);
    }

    public function testSerializeAndUnserializePreservesContent(): void
    {
        $contents = 'Hello, World! This is a longer test content with special chars: @#$%^&*()';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertSame($contents, $unserialized->getContents());
    }

    public function testSerializeAndUnserializePreservesStreamProperties(): void
    {
        $stream = new Stream(PhpWrapper::temp, Mode::WRITE_READ, ModeTranslation::BINARY_SAFE);
        $stream->write('content');
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertTrue($unserialized->isReadable());
        self::assertTrue($unserialized->isWritable());
        self::assertTrue($unserialized->isSeekable());
    }

    public function testSerializeAndUnserializeEmptyStream(): void
    {
        $stream = new Stream();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertInstanceOf(Stream::class, $unserialized);
        self::assertSame('', (string) $unserialized);
        self::assertTrue($unserialized->isReadable());
        self::assertTrue($unserialized->isWritable());
    }

    public function testSerializeAndUnserializeMultilineContent(): void
    {
        $contents = "Line 1\nLine 2\nLine 3\n";

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertSame($contents, (string) $unserialized);
    }

    public function testSerializeAndUnserializeBinaryContent(): void
    {
        $contents = "\x00\x01\x02\x03\x04\x05";

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertSame($contents, (string) $unserialized);
    }

    public function testSerializeAndUnserializeLargeContent(): void
    {
        $contents = str_repeat('a', 10000);

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertSame($contents, (string) $unserialized);
        self::assertSame(10000, $unserialized->getSize());
    }

    public function testUnserializedStreamCanBeWrittenTo(): void
    {
        $contents = 'Original content';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        $unserialized->seek(0, SEEK_END);
        $unserialized->write(' - appended');
        $unserialized->rewind();

        self::assertSame('Original content - appended', $unserialized->getContents());
    }

    public function testUnserializedStreamCanBeRead(): void
    {
        $contents = 'Read test content';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        self::assertSame('Read', $unserialized->read(4));
        self::assertSame(' test content', $unserialized->getContents());
    }

    public function testUnserializedStreamCanBeRewound(): void
    {
        $contents = 'Rewind test';

        $stream = new Stream();
        $stream->write($contents);
        $stream->rewind();

        $serialized   = serialize($stream);
        $unserialized = unserialize($serialized);

        $unserialized->getContents();
        self::assertTrue($unserialized->eof());

        $unserialized->rewind();
        self::assertSame(0, $unserialized->tell());
        self::assertSame($contents, $unserialized->getContents());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideCloseVectors')]
    public function testCloseVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideDetachVectors')]
    public function testDetachVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideEofVectors')]
    public function testEofVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetContentsVectors')]
    public function testGetContentsVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetMetadataItemVectors')]
    public function testGetMetadataItemVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetSizeVectors')]
    public function testGetSizeVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsReadableVectors')]
    public function testIsReadableVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsSeekableVectors')]
    public function testIsSeekableVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsWritableVectors')]
    public function testIsWritableVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideReadVectors')]
    public function testReadVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideRewindVectors')]
    public function testRewindVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideSeekVectors')]
    public function testSeekVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideTellVectors')]
    public function testTellVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideToStringVectors')]
    public function testToStringVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWriteVectors')]
    public function testWriteVectors(array $case): void
    {
        self::assertVector($case, self::runStreamVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetBytesVectors')]
    public function testGetBytesVectors(array $case): void
    {
        self::assertVector(self::decodeVectorBytes($case), self::runStreamByteVector(...));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWriteBytesVectors')]
    public function testWriteBytesVectors(array $case): void
    {
        self::assertVector(self::decodeVectorBytes($case), self::runStreamByteVector(...));
    }
}
