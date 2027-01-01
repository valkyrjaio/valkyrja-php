<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Stream\Support;

use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Stream\Support\StreamPosition;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class StreamPositionTest extends TestCase
{
    public function testRewindMovesASeekableStreamToItsStart(): void
    {
        $stream = new Stream();
        $stream->write('test');

        StreamPosition::rewind($stream);

        self::assertSame('test', $stream->getContents());
    }

    public function testRewindLeavesAStreamThatCannotSeek(): void
    {
        $stream = new UnseekableStreamExceptionFixture();
        $stream->write('test');

        StreamPosition::rewind($stream);

        self::assertSame(4, $stream->tell());
    }
}
