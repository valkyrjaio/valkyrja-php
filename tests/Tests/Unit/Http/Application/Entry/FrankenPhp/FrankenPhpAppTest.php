<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\FrankenPhp;

use ErrorException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\FrankenPhp\FrankenPhpAppFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function file_get_contents;
use function headers_list;
use function http_response_code;
use function ini_set;
use function ob_end_clean;
use function ob_get_clean;
use function ob_get_level;
use function ob_start;
use function restore_error_handler;
use function set_error_handler;
use function substr_count;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const PHP_OUTPUT_HANDLER_REMOVABLE;

/**
 * Test the FrankenPhpApp entry point.
 */
final class FrankenPhpAppTest extends TestCase
{
    protected function setUp(): void
    {
        FrankenPhpAppFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        FrankenPhpAppFixture::$app = $app;
    }

    public function testRunHandlesRequestsUntilRuntimeStops(): void
    {
        FrankenPhpAppFixture::$keepRunningReturns = [true, true, false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(3, FrankenPhpAppFixture::$handleCallCount);
        self::assertSame(3, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
    }

    public function testRunStopsAfterMaxRequests(): void
    {
        FrankenPhpAppFixture::$maxRequests         = 2;
        FrankenPhpAppFixture::$keepRunningReturns  = [true, true, true, true];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(2, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
    }

    #[RunInSeparateProcess]
    public function testAnErrorIsLoggedAndGetsA500AndTheWorkerGoesOn(): void
    {
        FrankenPhpAppFixture::$handleThrows       = true;
        FrankenPhpAppFixture::$keepRunningReturns = [true, false];

        $log = $this->runWithErrorLog();

        self::assertSame(2, FrankenPhpAppFixture::$handleCallCount);
        self::assertSame(2, substr_count($log, 'RuntimeException: Handle failure.'));
        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR->value, http_response_code());
    }

    #[RunInSeparateProcess]
    public function testAnErrorAfterTheResponseWasSentIsLoggedAndKeepsTheStatus(): void
    {
        FrankenPhpAppFixture::$handleThrows       = true;
        FrankenPhpAppFixture::$headersSent        = true;
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        http_response_code(StatusCode::OK->value);

        $log = $this->runWithErrorLog();

        self::assertSame(1, substr_count($log, 'RuntimeException: Handle failure.'));
        self::assertSame(StatusCode::OK->value, http_response_code());
    }

    #[RunInSeparateProcess]
    public function testAnErrorDiscardsTheResponseThatHadStarted(): void
    {
        FrankenPhpAppFixture::$startedResponse    = true;
        FrankenPhpAppFixture::$handleThrows       = true;
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        ob_start();

        $level = ob_get_level();

        $this->runWithErrorLog();

        self::assertSame($level, ob_get_level());
        self::assertSame('', ob_get_clean());
        self::assertSame([], headers_list());
        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR->value, http_response_code());
    }

    /**
     * @param array{flags?: int} $status The status of a locked buffer, or of no buffer
     */
    #[RunInSeparateProcess]
    #[TestWith([['flags' => 0]])]
    #[TestWith([[]])]
    public function testAnOutputBufferStatusWithoutFlagsKeepsTheAnswer(array $status): void
    {
        FrankenPhpAppFixture::$startedResponse    = true;
        FrankenPhpAppFixture::$bufferStatus       = $status;
        FrankenPhpAppFixture::$handleThrows       = true;
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        ob_start();

        $level = ob_get_level();

        // Debug mode throws a warning in the same way
        set_error_handler(static fn (int $level, string $message): never => throw new ErrorException($message));

        try {
            $log = $this->runWithErrorLog();
        } finally {
            restore_error_handler();
        }

        self::assertSame($level + 1, ob_get_level());
        self::assertSame('Half a view', ob_get_clean());
        self::assertSame('Half a page', ob_get_clean());
        self::assertSame(1, substr_count($log, 'RuntimeException: Handle failure.'));
        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR->value, http_response_code());
    }

    #[RunInSeparateProcess]
    public function testABufferThatCannotBeCleanedKeepsTheAnswerAndTheLog(): void
    {
        FrankenPhpAppFixture::$handleThrows       = true;
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        // Debug mode throws a notice in the same way
        set_error_handler(static fn (int $level, string $message): never => throw new ErrorException($message));
        ob_start(null, 0, PHP_OUTPUT_HANDLER_REMOVABLE);

        try {
            $log = $this->runWithErrorLog();
        } finally {
            ob_end_clean();
            restore_error_handler();
        }

        self::assertSame(1, substr_count($log, 'RuntimeException: Handle failure.'));
        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR->value, http_response_code());
    }

    public function testGetMaxRequestsReturnsZeroWhenUnset(): void
    {
        unset($_SERVER['MAX_REQUESTS']);

        self::assertSame(0, FrankenPhpApp::getMaxRequests());
    }

    public function testGetMaxRequestsReadsServerValue(): void
    {
        $_SERVER['MAX_REQUESTS'] = '5';

        try {
            self::assertSame(5, FrankenPhpApp::getMaxRequests());
        } finally {
            unset($_SERVER['MAX_REQUESTS']);
        }
    }

    public function testARequestThatIsNotValidGetsA400(): void
    {
        FrankenPhpAppFixture::$requestThrowable   = new HttpUriInvalidPortException('Invalid port');
        FrankenPhpAppFixture::$keepRunningReturns = [true, false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(0, FrankenPhpAppFixture::$handleCallCount);
        self::assertSame(2, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, FrankenPhpAppFixture::$invalidRequestResponse?->responseCode);
        self::assertSame(['HTTP/1.1 400 Bad Request', true], FrankenPhpAppFixture::$invalidRequestResponse?->sentHeaders);
    }

    public function testAnErrorThatIsNotAboutTheRequestGetsNo400(): void
    {
        FrankenPhpAppFixture::$requestThrowable   = new RuntimeException('Failure');
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        $log = $this->runWithErrorLog();

        self::assertStringContainsString('RuntimeException: Failure', $log);
        self::assertNull(FrankenPhpAppFixture::$invalidRequestResponse);
    }

    /**
     * Run the worker and get what it wrote to the error log of PHP.
     */
    private function runWithErrorLog(): string
    {
        $file     = (string) tempnam(sys_get_temp_dir(), 'frankenphp');
        $previous = (string) ini_set('error_log', $file);

        try {
            FrankenPhpAppFixture::run(new HttpConfig());

            return (string) file_get_contents($file);
        } finally {
            ini_set('error_log', $previous);
            unlink($file);
        }
    }
}
