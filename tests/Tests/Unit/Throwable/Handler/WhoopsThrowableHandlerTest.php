<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Throwable\Handler;

use Exception;
use Override;
use Valkyrja\Tests\Fixtures\Throwable\Handler\BrowserWhoopsThrowableHandlerFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Throwable\Handler\WhoopsThrowableHandler;
use Whoops\Handler\HandlerInterface;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PlainTextHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

use function array_map;
use function dirname;
use function fclose;
use function fwrite;
use function is_array;
use function json_decode;
use function proc_close;
use function proc_open;
use function restore_error_handler;
use function restore_exception_handler;
use function set_error_handler;
use function set_exception_handler;
use function stream_get_contents;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

/**
 * Test the whoops throwable handler.
 */
final class WhoopsThrowableHandlerTest extends TestCase
{
    /**
     * Enable a handler, and get the whoops handlers that it registers.
     *
     * @return class-string<HandlerInterface>[]
     */
    private static function getHandlers(WhoopsThrowableHandler $handler): array
    {
        return array_map(
            static fn (HandlerInterface $whoopsHandler): string => $whoopsHandler::class,
            self::getRun($handler)->getHandlers()
        );
    }

    /**
     * Enable a handler, and get the whoops run that it registers.
     */
    private static function getRun(WhoopsThrowableHandler $handler): Run
    {
        WhoopsThrowableHandler::$enabled = false;

        $handler->enable();

        $exceptionHandler = set_exception_handler(null);
        restore_exception_handler();
        restore_exception_handler();
        restore_error_handler();

        self::assertTrue(is_array($exceptionHandler));
        self::assertInstanceOf(Run::class, $exceptionHandler[0]);

        return $exceptionHandler[0];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_REQUESTED_WITH']);

        parent::tearDown();
    }

    public function testEnable(): void
    {
        $originalExceptionHandler = set_exception_handler(null);
        $originalErrorHandler     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        WhoopsThrowableHandler::$enabled = false;

        new WhoopsThrowableHandler()->enable();

        $whoopsExceptionHandler = set_exception_handler(null);
        $whoopsErrorHandler     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        self::assertTrue(WhoopsThrowableHandler::$enabled);
        self::assertNotSame($originalExceptionHandler, $whoopsExceptionHandler);
        self::assertNotSame($originalErrorHandler, $whoopsErrorHandler);

        // Testing calling enable again, shouldn't remake the handler
        new WhoopsThrowableHandler()->enable();

        $whoopsExceptionHandler2 = set_exception_handler(null);
        $whoopsErrorHandler2     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        self::assertSame($whoopsExceptionHandler, $whoopsExceptionHandler2);
        self::assertSame($whoopsErrorHandler, $whoopsErrorHandler2);

        restore_exception_handler();
        restore_error_handler();
    }

    public function testEnableJson(): void
    {
        $originalExceptionHandler = set_exception_handler(null);
        $originalErrorHandler     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        WhoopsThrowableHandler::$enabled = false;

        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';

        new WhoopsThrowableHandler()->enable();

        $whoopsExceptionHandler = set_exception_handler(null);
        $whoopsErrorHandler     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        self::assertTrue(WhoopsThrowableHandler::$enabled);
        self::assertNotSame($originalExceptionHandler, $whoopsExceptionHandler);
        self::assertNotSame($originalErrorHandler, $whoopsErrorHandler);

        // Testing calling enable again, shouldn't remake the handler
        new WhoopsThrowableHandler()->enable();

        $whoopsExceptionHandler2 = set_exception_handler(null);
        $whoopsErrorHandler2     = set_error_handler(null);
        restore_exception_handler();
        restore_error_handler();

        self::assertSame($whoopsExceptionHandler, $whoopsExceptionHandler2);
        self::assertSame($whoopsErrorHandler, $whoopsErrorHandler2);

        restore_exception_handler();
        restore_error_handler();
    }

    public function testEnableUsesPlainTextOnTheCommandLine(): void
    {
        self::assertSame([PlainTextHandler::class], self::getHandlers(new WhoopsThrowableHandler()));
    }

    public function testEnableUsesTheErrorPageInTheBrowser(): void
    {
        self::assertSame([PrettyPageHandler::class], self::getHandlers(new BrowserWhoopsThrowableHandlerFixture()));
    }

    public function testEnableAddsJsonForAnAjaxRequest(): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';

        self::assertSame(
            [PrettyPageHandler::class, JsonResponseHandler::class],
            self::getHandlers(new BrowserWhoopsThrowableHandlerFixture())
        );
    }

    public function testAnUncaughtThrowableFailsTheCommandLineProcess(): void
    {
        $bootstrap = dirname(__DIR__, 5) . '/.github/ci/phpunit/bootstrap.php';
        $code      = '<?php require $argv[1];'
            . 'new ' . WhoopsThrowableHandler::class . '()->enable(displayErrors: true);'
            . 'throw new RuntimeException("The process failed");';

        // PHP calls no exception handler for the code of `php -r`, so the script goes through stdin.
        $process = proc_open([PHP_BINARY, '--', $bootstrap], [['pipe', 'r'], ['pipe', 'w']], $pipes);

        self::assertIsResource($process);

        fwrite($pipes[0], $code);
        fclose($pipes[0]);

        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        self::assertSame(1, proc_close($process));
        self::assertIsString($output);
        self::assertStringContainsString('RuntimeException: The process failed', $output);
        self::assertStringContainsString('Stack trace:', $output);
    }

    public function testAnAjaxRequestGetsTheTraceAsJson(): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'xmlhttprequest';

        $run = self::getRun(new BrowserWhoopsThrowableHandlerFixture());
        $run->writeToOutput(false);
        $run->allowQuit(false);

        $json = json_decode($run->handleException(new Exception('The request failed')), true, flags: JSON_THROW_ON_ERROR);

        // The json:api specification holds errors in a list
        self::assertSame('The request failed', $json['errors'][0]['message'] ?? null);
        self::assertNotEmpty($json['errors'][0]['trace'] ?? null);
    }
}
