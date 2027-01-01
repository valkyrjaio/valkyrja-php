<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Entry\App;
use Valkyrja\Cli\Interaction\Data\CliInteractionConfig;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Message\Banner;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\NewLine;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\Factory\OutputFactory;
use Valkyrja\Cli\Interaction\Output\FileOutput;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Interaction\Output\StreamOutput;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\InputReceivedHandler;
use Valkyrja\Cli\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Cli\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Cli\Routing\Collection\RouteCollection;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Dispatcher\Router;
use Valkyrja\Cli\Server\Handler\Contract\InputHandlerContract;
use Valkyrja\Cli\Server\Handler\InputHandler;
use Valkyrja\Cli\Server\Support\Exiter;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Input\InputRaisingCommandNameFixture;
use Valkyrja\Tests\Fixtures\Cli\Interaction\Output\OutputRaisingExitCodeFixture;
use Valkyrja\Tests\Fixtures\Cli\Middleware\StageInputMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Server\Handler\InputHandlerUnwritableReportFixture;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;
use function array_map;
use function array_slice;
use function fopen;
use function ob_end_clean;
use function ob_get_clean;
use function ob_start;

final class InputHandlerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHandleVectors(): array
    {
        return VectorLoaderFixture::provide('cli.server.handler.input-handler.handle');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRunVectors(): array
    {
        return VectorLoaderFixture::provide('cli.server.handler.input-handler.run');
    }

    public function testHandle(): void
    {
        $output = new Output();
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        $handledResponse = $inputHandler->handle($input);

        self::assertSame($output, $handledResponse);
        self::assertSame($output, $container->get(OutputContract::class));
    }

    public function testHandleWithBeforeMiddleware(): void
    {
        $output  = new Output();
        $output2 = new Output();
        $input   = new Input();

        $router = $this->createMock(Router::class);
        $router
            // Router shouldn't be called since the middleware returns an output
            ->expects($this->never())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $beforeHandler = $this->createMock(InputReceivedHandler::class);
        $beforeHandler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($output2);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            inputReceivedHandler: $beforeHandler,
        );

        $handledResponse = $inputHandler->handle($input);

        self::assertSame($output2, $handledResponse);
        self::assertSame($output2, $container->get(OutputContract::class));
    }

    public function testHandleWithBeforeMiddlewareReturningInput(): void
    {
        $output = new Output();
        $input  = new Input();
        $input2 = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input2)
            ->willReturn($output);

        $beforeHandler = $this->createMock(InputReceivedHandler::class);
        $beforeHandler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input2);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            inputReceivedHandler: $beforeHandler,
        );

        $handledResponse = $inputHandler->handle($input);

        self::assertSame($output, $handledResponse);
        self::assertSame($output, $container->get(OutputContract::class));
    }

    public function testHandleException(): void
    {
        $output    = new Output();
        $input     = new Input();
        $exception = new ValkyrjaRuntimeExceptionFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willThrowException($exception);

        $exceptionHandler = $this->createMock(ThrowableCaughtHandler::class);
        $exceptionHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->with($input, self::anything(), $exception)
            ->willReturnArgument(1);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $exceptionHandler,
        );

        $handledResponse = $inputHandler->handle($input);

        self::assertNotSame($output, $handledResponse);
        self::assertNotEmpty($handledResponse->getMessages());
        self::assertNotEmpty($handledResponse->getUnwrittenMessages());
        self::assertSame($handledResponse->getMessages(), $handledResponse->getUnwrittenMessages());
        self::assertInstanceOf(Banner::class, $handledResponse->getMessages()[0]);
        self::assertStringContainsString('Cli Server Error:', $handledResponse->getMessages()[0]->getText());
        self::assertInstanceOf(NewLine::class, $handledResponse->getMessages()[1]);
        self::assertSame('Command:', $handledResponse->getMessages()[2]->getText());
        self::assertSame(' list', $handledResponse->getMessages()[3]->getText());
        self::assertInstanceOf(NewLine::class, $handledResponse->getMessages()[4]);
        self::assertInstanceOf(NewLine::class, $handledResponse->getMessages()[5]);
        self::assertSame('Message:', $handledResponse->getMessages()[6]->getText());
        self::assertSame(' ' . $exception->getMessage(), $handledResponse->getMessages()[7]->getText());
        // The report ends the line it wrote, so the shell prompt does not land on it.
        self::assertInstanceOf(NewLine::class, $handledResponse->getMessages()[8]);
        self::assertCount(9, $handledResponse->getMessages());
    }

    public function testHandleExceptionWithThrowableCaughtMiddleware(): void
    {
        $output    = new Output();
        $input     = new Input();
        $exception = new ValkyrjaRuntimeExceptionFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willThrowException($exception);

        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->with($input, self::anything(), $exception)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        $handledResponse = $inputHandler->handle($input);

        self::assertSame($output, $handledResponse);
        self::assertSame($output, $container->get(OutputContract::class));
    }

    public function testHandleReportsBothThrowablesWhenTheThrowableCaughtMiddlewareThrows(): void
    {
        $input     = new Input();
        $exception = new ValkyrjaRuntimeExceptionFixture('The command failed.');

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willThrowException($exception);

        // The middleware itself fails, so the stage cannot build the output it owns.
        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The middleware failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        $handledOutput = $inputHandler->handle($input);

        ob_start();
        $handledOutput->writeMessages();
        $handledText = ob_get_clean();

        self::assertStringContainsString('The command failed.', (string) $handledText);
        self::assertStringContainsString('Recovery message:', (string) $handledText);
        self::assertStringContainsString('The middleware failed.', (string) $handledText);
        // The first report names the command, which the report that reads no input cannot.
        self::assertStringContainsString('Command:', (string) $handledText);
        self::assertStringContainsString('list', (string) $handledText);
        self::assertSame(
            ['Message:', ' The command failed.', "\n", "\n", 'Recovery message:', ' The middleware failed.', "\n"],
            array_map(static fn (MessageContract $message): string => $message->getText(), array_slice($handledOutput->getMessages(), 6))
        );
        self::assertSame(ExitCode::ERROR, $handledOutput->getExitCode());
        self::assertSame($handledOutput, $container->get(OutputContract::class));
    }

    public function testRunTakesTheRecoveryReportWhenTheFirstReportRaises(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        // The first report reads the command name, so every report that reads the input raises.
        $input = new InputRaisingCommandNameFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The recovery report reads no input, so it names both throwables and reaches the exiter.
        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('takes no write', (string) $runOutput);
        self::assertStringContainsString('Recovery message:', (string) $runOutput);
        self::assertStringContainsString('The input failed.', (string) $runOutput);
        // The report names no command, because reading the command name is what raised.
        self::assertStringNotContainsString('Command:', (string) $runOutput);
        self::assertStringEndsWith("\n" . ExitCode::ERROR->value, (string) $runOutput);
    }

    public function testRunKeepsTheCommandWhenTheExitStageReportWriteFails(): void
    {
        $output = new Output(exitCode: ExitCode::USAGE_ERROR);
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The exit stage failed.'));

        $container = new Container();

        $inputHandler = new InputHandlerUnwritableReportFixture(
            container: $container,
            router: $router,
            processExitingHandler: $processExitingHandler,
        );
        // The first report writes to a filepath under a directory that does not exist.
        $inputHandler->reportFilepath = Directory::storagePath('missing/report.txt');

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The input reads, so the report that answers the failed one still names the command.
        self::assertStringContainsString('Command:', (string) $runOutput);
        self::assertStringContainsString('The exit stage failed.', (string) $runOutput);
        self::assertStringContainsString('Recovery message:', (string) $runOutput);
        self::assertStringEndsWith("\n" . ExitCode::USAGE_ERROR->value, (string) $runOutput);
    }

    public function testRunSignalsTheExitCodeWhenTheExitStageReportAlsoRaises(): void
    {
        $output = new Output(exitCode: ExitCode::USAGE_ERROR);
        // The report of the exit throwable reads the command name, so it raises with it.
        $input = new InputRaisingCommandNameFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The exit stage failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            processExitingHandler: $processExitingHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The first report reads the input, so the report that reads nothing takes its place.
        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('The exit stage failed.', (string) $runOutput);
        self::assertStringContainsString('The input failed.', (string) $runOutput);
        self::assertStringNotContainsString('Command:', (string) $runOutput);
        // The frozen exiter still prints the command's own code.
        self::assertStringEndsWith("\n" . ExitCode::USAGE_ERROR->value, (string) $runOutput);
    }

    public function testRunReportsAProcessExitingThrowableAndKeepsTheExitCode(): void
    {
        $output = new Output(exitCode: ExitCode::USAGE_ERROR);
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The exit stage failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            processExitingHandler: $processExitingHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The report is the only trace the failure leaves.
        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('The exit stage failed.', (string) $runOutput);
        // The frozen exiter echoes the code, so the command's own code reaches the shell.
        self::assertStringEndsWith((string) ExitCode::USAGE_ERROR->value, (string) $runOutput);
    }

    public function testRun(): void
    {
        $output = new Output()->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertSame($output->getMessages()[0]->getFormattedText() . '0', $runOutput);
    }

    public function testRunRoutesAWriteThrowableThroughTheThrowableCaughtHandler(): void
    {
        $stream = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($stream);

        $output = new StreamOutput($stream)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('takes no write', (string) $runOutput);
        // The report ends its own line, so the exiter's code starts a new one.
        self::assertStringEndsWith("\n" . ExitCode::ERROR->value, (string) $runOutput);
        self::assertSame(ExitCode::ERROR, $container->get(OutputContract::class)->getExitCode());
    }

    public function testRunFallsBackToStdoutWhenTheMiddlewareOutputAlsoFails(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        // The middleware returns an output whose destination also fails, for its own reason.
        $recoveryPath = Directory::storagePath('missing/recovery.txt');

        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->willReturn(new FileOutput($recoveryPath)->withMessages(new Message('Recovery.')));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        $containerOutput = $container->get(OutputContract::class);

        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        // The recovery report names the throwable the command's own destination raised.
        self::assertStringContainsString('takes no write', (string) $runOutput);
        // It also names the second destination, so the misconfiguration is visible.
        self::assertStringContainsString('Recovery message:', (string) $runOutput);
        self::assertStringContainsString($recoveryPath, (string) $runOutput);
        // The input reads, so the recovery report keeps the command the first report names.
        self::assertStringContainsString('Command:', (string) $runOutput);
        self::assertSame(ExitCode::ERROR, $containerOutput->getExitCode());
        self::assertNotInstanceOf(StreamOutput::class, $containerOutput);
    }

    public function testRunFallsBackToStdoutWhenTheThrowableCaughtMiddlewareThrows(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        // The middleware itself fails, so the dispatch throws before any write of its output.
        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The middleware failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        $containerOutput = $container->get(OutputContract::class);

        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        // The recovery report names the throwable the command's own destination raised.
        self::assertStringContainsString('takes no write', (string) $runOutput);
        // It also names the middleware failure, so neither throwable is lost.
        self::assertStringContainsString('Recovery message:', (string) $runOutput);
        self::assertStringContainsString('The middleware failed.', (string) $runOutput);
        self::assertSame(ExitCode::ERROR, $containerOutput->getExitCode());
    }

    public function testRunWritesNoFirstReportOnASilentRun(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        // The output is built directly, so the silent flag reaches the reports and not the write.
        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            outputFactory: new OutputFactory(new CliInteractionConfig(isSilent: true)),
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The write failed, so the first report replaced the output and the exiter still ran.
        self::assertSame(ExitCode::ERROR, $container->get(OutputContract::class)->getExitCode());
        // The factory copies the silent flag, so that report wrote nothing.
        self::assertSame((string) ExitCode::ERROR->value, $runOutput);
    }

    public function testRunEchoesTheRecoveryReportOnASilentRun(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        // The middleware raises, so the run reaches the recovery report.
        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The middleware failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
            outputFactory: new OutputFactory(new CliInteractionConfig(isSilent: true)),
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The recovery report takes an Output this handler builds, so a silent run reads it.
        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('The middleware failed.', (string) $runOutput);
    }

    public function testRunWritesNoExitStageReportOnASilentRun(): void
    {
        $output = new Output(exitCode: ExitCode::USAGE_ERROR);
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The exit stage failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            processExitingHandler: $processExitingHandler,
            outputFactory: new OutputFactory(new CliInteractionConfig(isSilent: true)),
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The factory copies the silent flag, so the first report of the exit throwable
        // writes nothing, and the frozen exiter prints the command's own code alone.
        self::assertSame((string) ExitCode::USAGE_ERROR->value, $runOutput);
    }

    public function testRunEchoesTheExitStageRecoveryReportOnASilentRun(): void
    {
        $output = new Output(exitCode: ExitCode::USAGE_ERROR);
        // The first report reads the command name, so it raises and the recovery report runs.
        $input = new InputRaisingCommandNameFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willThrowException(new ValkyrjaRuntimeExceptionFixture('The exit stage failed.'));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            processExitingHandler: $processExitingHandler,
            outputFactory: new OutputFactory(new CliInteractionConfig(isSilent: true)),
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The recovery report takes an Output this handler builds, so a silent run reads it.
        self::assertStringContainsString('Cli Server Error:', (string) $runOutput);
        self::assertStringContainsString('The exit stage failed.', (string) $runOutput);
        self::assertStringEndsWith("\n" . ExitCode::USAGE_ERROR->value, (string) $runOutput);
    }

    public function testHandleTakesTheRecoveryReportWhenTheFirstReportRaises(): void
    {
        // The first report reads the command name, so building it raises inside handle().
        $input     = new InputRaisingCommandNameFixture();
        $exception = new ValkyrjaRuntimeExceptionFixture('The command failed.');

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willThrowException($exception);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        $handledOutput = $inputHandler->handle($input);

        ob_start();
        $handledOutput->writeMessages();
        $handledText = ob_get_clean();

        // The recovery report reads no input, so it names both throwables and no command.
        self::assertStringContainsString('The command failed.', (string) $handledText);
        self::assertStringContainsString('Recovery message:', (string) $handledText);
        self::assertStringContainsString('The input failed.', (string) $handledText);
        self::assertStringNotContainsString('Command:', (string) $handledText);
        // The report ends the line it wrote, so the shell prompt does not land on it.
        self::assertStringEndsWith("\n", (string) $handledText);
        self::assertSame(ExitCode::ERROR, $handledOutput->getExitCode());
    }

    public function testRunExitsWithTheErrorCodeWhenTheOutputRaisesOnItsCode(): void
    {
        // An output supplies the code, and this one raises on the read.
        $output = new OutputRaisingExitCodeFixture();
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The guard names what it swallowed, and the input reads, so it names the command.
        self::assertStringContainsString('The exit code failed.', (string) $runOutput);
        self::assertStringContainsString('Command:', (string) $runOutput);
        // The report ends the line it wrote, so the shell prompt does not land on it.
        self::assertStringEndsWith("\n" . ExitCode::ERROR->value, (string) $runOutput);
    }

    public function testRunEndsTheReportThatReadsNoInputWithANewLine(): void
    {
        // The exit code raises, and the report of that raise reads a command name that raises
        // as well, so the report that reads no input takes its place.
        $output = new OutputRaisingExitCodeFixture();
        $input  = new InputRaisingCommandNameFixture();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertStringContainsString(" The exit code failed.\n", (string) $runOutput);
        self::assertStringNotContainsString('Command:', (string) $runOutput);
        // The report ends the line it wrote, so the shell prompt does not land on it.
        self::assertStringEndsWith("\n" . ExitCode::ERROR->value, (string) $runOutput);
    }

    public function testRunKeepsTheExitCodeOfAnOutputAThrowableCaughtMiddlewareReturns(): void
    {
        $readOnly = fopen(filename: 'php://memory', mode: 'rb');

        self::assertNotFalse($readOnly);

        $output = new StreamOutput($readOnly)->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        // The middleware returns an output that writes, so the run keeps its code.
        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->willReturn(new Output(exitCode: ExitCode::USAGE_ERROR)->withMessages(new Message('Recovered.')));

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertStringContainsString('Recovered.', (string) $runOutput);
        self::assertStringEndsWith((string) ExitCode::USAGE_ERROR->value, (string) $runOutput);
        self::assertSame(ExitCode::USAGE_ERROR, $container->get(OutputContract::class)->getExitCode());
    }

    public function testRunExitsWithAnIntegerExitCodeTheOutputHolds(): void
    {
        // The contract takes an int as well as the enum, and the read passes it through.
        $output = new Output(exitCode: 5);
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertSame('5', $runOutput);
    }

    public function testRunEchoesTheExitCodeReportOnASilentRun(): void
    {
        // An output supplies the code, and this one raises on the read.
        $output = new OutputRaisingExitCodeFixture();
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            outputFactory: new OutputFactory(new CliInteractionConfig(isSilent: true)),
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        // The report takes an Output this handler builds, so a silent run still reads it.
        self::assertStringContainsString('The exit code failed.', (string) $runOutput);
    }

    public function testTheLaterStagesGetTheInputThatWasDispatched(): void
    {
        $replaced = new Input();
        $seen     = $this->runAndRecordTheStages(new Input(), $replaced, static fn (): OutputContract => new Output());

        self::assertSame(['ProcessExiting'], array_keys($seen));
        self::assertSame($replaced, $seen['ProcessExiting']);
    }

    public function testTheThrowableCaughtStageGetsTheInputThatWasDispatched(): void
    {
        $replaced = new Input();
        $seen     = $this->runAndRecordTheStages(
            new Input(),
            $replaced,
            static fn (): OutputContract => throw new ValkyrjaRuntimeExceptionFixture('test')
        );

        self::assertSame(['ThrowableCaught', 'ProcessExiting'], array_keys($seen));
        self::assertSame($replaced, $seen['ThrowableCaught']);
        self::assertSame($replaced, $seen['ProcessExiting']);
    }

    public function testTheThrowableCaughtStageGetsTheInputThatWasDispatchedAfterAFailedWrite(): void
    {
        $replaced = new Input();
        $output   = self::createStub(OutputContract::class);
        $output->method('writeMessages')->willThrowException(new ValkyrjaRuntimeExceptionFixture('test'));

        $seen = $this->runAndRecordTheStages(new Input(), $replaced, static fn (): OutputContract => $output);

        self::assertSame(['ThrowableCaught', 'ProcessExiting'], array_keys($seen));
        self::assertSame($replaced, $seen['ThrowableCaught']);
        self::assertSame($replaced, $seen['ProcessExiting']);
    }

    public function testTheLaterStagesGetTheInputThatArrivedWhenNothingWasDispatched(): void
    {
        $input = new Input();
        $seen  = $this->runAndRecordTheStages($input, new Output(), static fn (): OutputContract => new Output());

        self::assertSame(['ProcessExiting'], array_keys($seen));
        self::assertSame($input, $seen['ProcessExiting']);
    }

    public function testExitWithoutHandleGetsTheGivenInput(): void
    {
        $input  = new Input();
        $output = new Output();

        $processExiting = $this->createMock(ProcessExitingHandlerContract::class);
        $processExiting->expects($this->once())->method('processExiting')->with(self::identicalTo($input), $output);

        new InputHandler(processExitingHandler: $processExiting)->exit($input, $output);
    }

    public function testRunRegistersTheWrittenOutputOnTheSuccessPath(): void
    {
        $output = new Output()->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        ob_get_clean();

        Exiter::unfreeze();

        $registered = $container->get(OutputContract::class);

        self::assertNotSame($output, $registered);
        self::assertTrue($registered->hasWrittenMessage());
        self::assertFalse($registered->hasUnwrittenMessage());
    }

    public function testHandleExitHandler(): void
    {
        $output = new Output()->withMessages(new Message('This is a test.'));
        $input  = new Input();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($input)
            ->willReturn($output);

        // The middleware receives the written output, not the one the command returned.
        $exited      = null;
        $exitHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $exitHandler
            ->expects($this->once())
            ->method('processExiting')
            ->willReturnCallback(
                static function (InputContract $exitInput, OutputContract $exitOutput) use (&$exited, $input): void {
                    self::assertSame($input, $exitInput);

                    $exited = $exitOutput;
                }
            );

        $container = new Container();

        $inputHandler = new InputHandler(
            container: $container,
            router: $router,
            processExitingHandler: $exitHandler,
        );

        Exiter::freeze();

        ob_start();
        $inputHandler->run($input);
        $runOutput = ob_get_clean();

        Exiter::unfreeze();

        self::assertSame($output->getMessages()[0]->getFormattedText() . '0', $runOutput);
        self::assertInstanceOf(OutputContract::class, $exited);
        self::assertFalse($exited->hasUnwrittenMessage());
        self::assertTrue($exited->hasWrittenMessage());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideHandleVectors')]
    public function testHandleVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input      = (array) $input;
            $collection = new RouteCollection();

            foreach ((array) $input['routes'] as $route) {
                $route   = (array) $route;
                $handler = ($route['handler'] ?? null) === 'throws'
                    ? static fn (): OutputContract => throw new RuntimeException('The handler failed')
                    : static fn (): OutputContract => new Output();

                $collection->add(RouteVectorFixture::route($route, $handler));
            }

            $output = new InputHandler(router: new Router(collection: $collection))
                ->handle(RouteVectorFixture::input((array) $input['input']));

            $exitCode = $output->getExitCode();

            return ['exitCode' => $exitCode instanceof ExitCode ? $exitCode->name : $exitCode];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRunVectors')]
    public function testRunVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input      = (array) $input;
            $middleware = new StageInputMiddlewareFixture($input['arrival']);
            $stage      = [StageInputMiddlewareFixture::class];
            $collection = new RouteCollection();

            if ($input['route'] !== 'missing') {
                $collection->add(RouteVectorFixture::route('run', match ($input['route']) {
                    'answers' => static fn (): OutputContract => new Output(),
                    'throws'  => static fn (): OutputContract => throw new RuntimeException('The handler failed'),
                }));
            }

            $container = App::app(new CliConfig(
                inputReceivedMiddleware: $stage,
                routeMatchedMiddleware: $stage,
                routeNotMatchedMiddleware: $stage,
                routeDispatchedMiddleware: $stage,
                throwableCaughtMiddleware: $stage,
                processExitingMiddleware: $stage,
            ))->getContainer();
            $container->setSingleton(StageInputMiddlewareFixture::class, $middleware);
            $container->setSingleton(RouteCollectionContract::class, $collection);

            Exiter::freeze();
            ob_start();

            try {
                $container->getSingleton(InputHandlerContract::class)->run(new Input(caller: 'arrived', commandName: 'run'));
            } finally {
                ob_end_clean();
                Exiter::unfreeze();
            }

            return $middleware->getCallers();
        });
    }

    public function testTheDefaultRouterHoldsTheContainerOfTheHandler(): void
    {
        $container = new Container();
        $output    = new Output();
        $received  = null;

        $route = new Route(name: 'test', description: 'Test', handler: static function (ContainerContract $container) use (&$received, $output): OutputContract {
            $received = $container;

            return $output;
        });

        // The default router holds no route, so the handler dispatches one directly.
        $handler = new class($container) extends InputHandler {
            public function dispatchRoute(InputContract $input, RouteContract $route): OutputContract
            {
                return $this->router->dispatchRoute($input, $route);
            }
        };

        self::assertSame($output, $handler->dispatchRoute(new Input(), $route));
        self::assertSame($container, $received);
    }

    public function testEachStageFindsItsInputInTheContainer(): void
    {
        $container = new Container();
        $arrived   = new Input(commandName: 'test-command');
        $replaced  = new Input(commandName: 'another-command');
        $seen      = [];

        $inputReceivedHandler = self::createStub(InputReceivedHandler::class);
        $inputReceivedHandler->method('inputReceived')->willReturnCallback(
            static function () use (&$seen, $container, $replaced): InputContract {
                $seen['InputReceived'] = $container->getSingleton(InputContract::class);

                return $replaced;
            }
        );

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback(
            static function () use (&$seen, $container): OutputContract {
                $seen['Router'] = $container->getSingleton(InputContract::class);

                return new Output();
            }
        );

        new InputHandler(container: $container, router: $router, inputReceivedHandler: $inputReceivedHandler)->handle($arrived);

        self::assertSame(['InputReceived' => $arrived, 'Router' => $replaced], $seen);
    }

    /**
     * Run an input, and get the input that each later stage received.
     *
     * @param InputContract|OutputContract $received What the InputReceived stage returns
     * @param callable():OutputContract    $dispatch What the router does
     *
     * @return array<string, InputContract>
     */
    private function runAndRecordTheStages(InputContract $input, InputContract|OutputContract $received, callable $dispatch): array
    {
        $seen = [];

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback($dispatch);

        $inputReceived = self::createStub(InputReceivedHandler::class);
        $inputReceived->method('inputReceived')->willReturn($received);

        $throwableCaught = self::createStub(ThrowableCaughtHandler::class);
        $throwableCaught->method('throwableCaught')->willReturnCallback(
            static function (InputContract $input) use (&$seen): OutputContract {
                $seen['ThrowableCaught'] = $input;

                return new Output();
            }
        );

        $processExiting = self::createStub(ProcessExitingHandlerContract::class);
        $processExiting->method('processExiting')->willReturnCallback(
            static function (InputContract $input) use (&$seen): void {
                $seen['ProcessExiting'] = $input;
            }
        );

        Exiter::freeze();

        ob_start();
        new InputHandler(
            router: $router,
            inputReceivedHandler: $inputReceived,
            throwableCaughtHandler: $throwableCaught,
            processExitingHandler: $processExiting,
        )->run($input);
        ob_get_clean();

        Exiter::unfreeze();

        return $seen;
    }
}
