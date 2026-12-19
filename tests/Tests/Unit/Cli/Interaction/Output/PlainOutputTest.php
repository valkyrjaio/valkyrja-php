<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Output;

use Valkyrja\Cli\Interaction\Message\SuccessMessage;
use Valkyrja\Cli\Interaction\Output\PlainOutput;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_get_clean;
use function ob_start;

/**
 * Test the PlainOutput class.
 */
final class PlainOutputTest extends TestCase
{
    public function testOutputMessage(): void
    {
        $text    = 'text';
        $message = new SuccessMessage($text);

        $output = new PlainOutput()
            ->withAddedMessage($message);

        ob_start();
        $outputWritten = $output->writeMessages();
        $contents      = ob_get_clean();

        self::assertSame([$message], $outputWritten->getMessages());
        self::assertCount(1, $outputWritten->getWrittenMessages());
        self::assertEmpty($outputWritten->getUnwrittenMessages());
        self::assertTrue($outputWritten->hasWrittenMessage());
        self::assertFalse($outputWritten->hasUnwrittenMessage());
        self::assertNotEmpty($contents);
        self::assertSame($text, $contents);
    }

    public function testOutputMessageKeepsAngleBrackets(): void
    {
        $text    = 'Usage: run <name> [--force]';
        $message = new SuccessMessage($text);

        $output = new PlainOutput()
            ->withAddedMessage($message);

        ob_start();
        $output->writeMessages();
        $contents = ob_get_clean();

        self::assertSame($text, $contents);
    }
}
