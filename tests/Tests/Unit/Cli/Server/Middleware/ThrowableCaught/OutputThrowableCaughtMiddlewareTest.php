<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Middleware\ThrowableCaught;

use RuntimeException;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Message\Banner;
use Valkyrja\Cli\Interaction\Message\Messages;
use Valkyrja\Cli\Interaction\Message\NewLine;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Cli\Server\Middleware\ThrowableCaught\OutputThrowableCaughtMiddleware;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class OutputThrowableCaughtMiddlewareTest extends TestCase
{
    public function testThrowableCaught(): void
    {
        $input       = new Input(commandName: 'test');
        $output      = new Output();
        $exception   = new ValkyrjaRuntimeExceptionFixture();
        $commandName = $input->getCommandName();

        $handler = $this->createMock(ThrowableCaughtHandler::class);
        $handler->expects($this->once())
            ->method('throwableCaught')
            ->with(
                self::equalTo($input),
                self::anything(),
                self::equalTo($exception),
            )
            ->willReturnArgument(1);

        $middleware = new OutputThrowableCaughtMiddleware();

        $outputAfterMiddleware = $middleware->throwableCaught($input, $output, $exception, $handler);

        self::assertNotSame($output, $outputAfterMiddleware);
        self::assertNotEmpty($outputAfterMiddleware->getMessages());
        self::assertNotEmpty($outputAfterMiddleware->getUnwrittenMessages());
        self::assertSame($outputAfterMiddleware->getMessages(), $outputAfterMiddleware->getUnwrittenMessages());
        self::assertInstanceOf(Banner::class, $outputAfterMiddleware->getMessages()[0]);
        self::assertStringContainsString('Cli Server Error:', $outputAfterMiddleware->getMessages()[0]->getText());
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[1]);
        self::assertSame('Command:', $outputAfterMiddleware->getMessages()[2]->getText());
        self::assertSame(" $commandName", $outputAfterMiddleware->getMessages()[3]->getText());
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[4]);
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[5]);
        self::assertSame('Message:', $outputAfterMiddleware->getMessages()[6]->getText());
        self::assertSame(' ' . $exception->getMessage(), $outputAfterMiddleware->getMessages()[7]->getText());
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[8]);
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[9]);
        self::assertSame('Line:', $outputAfterMiddleware->getMessages()[10]->getText());
        self::assertSame(' ' . ((string) $exception->getLine()), $outputAfterMiddleware->getMessages()[11]->getText());
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[12]);
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[13]);
        self::assertSame('Trace:', $outputAfterMiddleware->getMessages()[14]->getText());
        self::assertInstanceOf(NewLine::class, $outputAfterMiddleware->getMessages()[15]);
        self::assertSame($exception->getTraceAsString() . "\n", $outputAfterMiddleware->getMessages()[16]->getText());
    }

    public function testTheOutputNamesTheCommandAndTheMessage(): void
    {
        $handler = self::createStub(ThrowableCaughtHandler::class);
        $handler->method('throwableCaught')->willReturnArgument(1);

        $output = new OutputThrowableCaughtMiddleware()->throwableCaught(
            new Input(commandName: 'test:run'),
            new Output(),
            new RuntimeException('The disk is full'),
            $handler
        );

        $text = new Messages(...$output->getMessages())->getText();

        self::assertStringContainsString("Command: test:run\n", $text);
        self::assertStringContainsString("Message: The disk is full\n", $text);
    }
}
