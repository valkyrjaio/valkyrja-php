<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Stream\Psr;

use Valkyrja\Http\Message\Stream\Psr\Stream as PsrStream;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class StreamTest extends TestCase
{
    public function testPsr(): void
    {
        $content   = 'pie';
        $psrStream = new PsrStream(
            $stream = new Stream()
        );

        $psrStream->write($content);

        self::assertSame($stream->__toString(), $psrStream->__toString());
        self::assertSame($stream->getSize(), $psrStream->getSize());
        self::assertSame($stream->tell(), $psrStream->tell());
        self::assertSame($stream->eof(), $psrStream->eof());
        self::assertSame($stream->isSeekable(), $psrStream->isSeekable());
        self::assertSame($stream->isWritable(), $psrStream->isWritable());
        self::assertSame($stream->isReadable(), $psrStream->isReadable());
        self::assertSame($stream->getMetadata(), $psrStream->getMetadata());
        self::assertSame($stream->getMetadataItem('mode'), $psrStream->getMetadata('mode'));
        self::assertSame($stream->read(2), $psrStream->read(2));

        $psrStream->rewind();
        $psrContents = $psrStream->getContents();
        $stream->rewind();
        $contents = $psrStream->getContents();

        self::assertSame($contents, $psrContents);

        $psrStream->seek(2);
        $psrContents = $psrStream->getContents();
        $stream->seek(2);
        $contents = $psrStream->getContents();

        self::assertSame($contents, $psrContents);

        $stream->write($content);

        self::assertSame($stream->__toString(), $psrStream->__toString());
        self::assertSame($stream->getSize(), $psrStream->getSize());
        self::assertSame($stream->tell(), $psrStream->tell());
        self::assertSame($stream->eof(), $psrStream->eof());
        self::assertSame($stream->isSeekable(), $psrStream->isSeekable());
        self::assertSame($stream->isWritable(), $psrStream->isWritable());
        self::assertSame($stream->isReadable(), $psrStream->isReadable());
        self::assertSame($stream->getMetadata(), $psrStream->getMetadata());
        self::assertSame($stream->getMetadataItem('mode'), $psrStream->getMetadata('mode'));
        self::assertSame($stream->read(2), $psrStream->read(2));

        $psrStream->close();
        $psrStream->detach();
    }

    public function testCloseClosesTheStream(): void
    {
        $stream    = new Stream();
        $psrStream = new PsrStream($stream);

        $psrStream->close();

        self::assertFalse($stream->isReadable());
    }

    public function testDetachReturnsTheResource(): void
    {
        $psrStream = new PsrStream(new Stream());

        $resource = $psrStream->detach();

        self::assertIsResource($resource);
        self::assertNull($psrStream->detach());
    }
}
