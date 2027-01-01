<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Stream\Factory;

use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Enum\ModeTranslation;
use Valkyrja\Http\Message\Stream\Factory\PsrStreamFactory;
use Valkyrja\Http\Message\Stream\Psr\Stream as PsrStream;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\Psr\StreamEmptyModeFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PsrStreamFactoryTest extends TestCase
{
    public function testFromPsr(): void
    {
        $stream = new Stream(mode: Mode::READ_WRITE);
        $stream->write('test');
        $stream->rewind();

        $streamBinarySafe = new Stream(mode: Mode::READ_WRITE, modeTranslation: ModeTranslation::BINARY_SAFE);
        $streamBinarySafe->write('binarySafe');
        $streamBinarySafe->rewind();

        $streamNoTranslation = new Stream(mode: Mode::READ_WRITE, modeTranslation: ModeTranslation::NONE);
        $streamNoTranslation->write('noModeTranslation');
        $streamNoTranslation->rewind();

        $streamWindows = new Stream(mode: Mode::READ_WRITE, modeTranslation: ModeTranslation::WINDOWS);
        $streamWindows->write('windows');
        $streamWindows->rewind();

        $psrStream              = new PsrStream($stream);
        $psrStreamNullMode      = new StreamEmptyModeFixture();
        $psrStreamBinarySafe    = new PsrStream($streamBinarySafe);
        $psrStreamNoTranslation = new PsrStream($streamNoTranslation);
        $psrStreamWindows       = new PsrStream($streamWindows);

        $streamFromPsr           = PsrStreamFactory::fromPsr($psrStream);
        $streamFromNullMode      = PsrStreamFactory::fromPsr($psrStreamNullMode);
        $streamFromBinarySafe    = PsrStreamFactory::fromPsr($psrStreamBinarySafe);
        $streamFromNoTranslation = PsrStreamFactory::fromPsr($psrStreamNoTranslation);
        $streamFromWindows       = PsrStreamFactory::fromPsr($psrStreamWindows);

        // Doesn't matter what the original mode was because we're taking the content and writing it to a new temp stream
        self::assertSame('w+b', $streamFromPsr->getMetadataItem('mode'));
        self::assertSame('w+b', $streamFromNullMode->getMetadataItem('mode'));
        self::assertSame('w+b', $streamFromBinarySafe->getMetadataItem('mode'));
        self::assertSame('w+b', $streamFromNoTranslation->getMetadataItem('mode'));
        self::assertSame('w+b', $streamFromWindows->getMetadataItem('mode'));

        self::assertSame('test', $streamFromPsr->getContents());
        self::assertSame(0, $psrStream->tell());
        self::assertSame('', $streamFromNullMode->getContents());
        self::assertSame('binarySafe', $streamFromBinarySafe->getContents());
        self::assertSame('noModeTranslation', $streamFromNoTranslation->getContents());
        self::assertSame('windows', $streamFromWindows->getContents());
    }

    public function testFromPsrLeavesTheOriginalStreamAtTheStart(): void
    {
        $psrStream = new PsrStream(new Stream());
        $psrStream->write('test');

        PsrStreamFactory::fromPsr($psrStream);

        self::assertSame('test', $psrStream->getContents());
    }

    public function testFromPsrReadsTheRestOfAStreamThatCannotSeek(): void
    {
        $stream = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $stream->read(1);

        self::assertSame('est', PsrStreamFactory::fromPsr(new PsrStream($stream))->getContents());
    }
}
