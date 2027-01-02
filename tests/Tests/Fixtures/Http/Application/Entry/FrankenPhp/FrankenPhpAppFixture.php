<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Application\Entry\FrankenPhp;

use Override;
use RuntimeException;
use Throwable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;
use Valkyrja\Tests\Fixtures\Http\Message\Response\ResponseSendRecorderFixture;

use function header;
use function ob_start;

/**
 * Drives FrankenPhpApp's request loop without the FrankenPHP worker runtime.
 */
final class FrankenPhpAppFixture extends FrankenPhpApp
{
    public static ApplicationContract $app;

    public static int $handleCallCount = 0;

    public static bool $handleThrows = false;

    public static bool $headersSent = false;

    public static bool $startedResponse = false;

    /** @var array{flags?: int}|null */
    public static array|null $bufferStatus = null;

    public static Throwable|null $requestThrowable = null;

    public static ResponseSendRecorderFixture|null $invalidRequestResponse = null;

    public static int $maxRequests = 0;

    /** @var list<bool> */
    public static array $keepRunningReturns = [];

    public static int $handleFrankenPhpRequestCallCount = 0;

    /**
     * Reset all recorded state between tests.
     */
    public static function reset(): void
    {
        self::$handleCallCount                  = 0;
        self::$handleThrows                     = false;
        self::$headersSent                      = false;
        self::$startedResponse                  = false;
        self::$bufferStatus                     = null;
        self::$requestThrowable                 = null;
        self::$invalidRequestResponse           = null;
        self::$maxRequests                      = 0;
        self::$keepRunningReturns               = [];
        self::$handleFrankenPhpRequestCallCount = 0;
    }

    #[Override]
    public static function bootstrap(HttpConfigContract $config): ApplicationContract
    {
        return self::$app;
    }

    #[Override]
    public static function handle(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): void
    {
        self::$handleCallCount++;

        if (self::$startedResponse) {
            header('HTTP/1.1 200 OK');
            header('Set-Cookie: user=one');
            echo 'Half a page';
            ob_start();
            echo 'Half a view';
        }

        if (self::$handleThrows) {
            throw new RuntimeException('Handle failure.');
        }
    }

    #[Override]
    public static function getRequest(): ServerRequestContract
    {
        if (self::$requestThrowable !== null) {
            throw self::$requestThrowable;
        }

        return new ServerRequest();
    }

    #[Override]
    public static function getMaxRequests(): int
    {
        return self::$maxRequests;
    }

    #[Override]
    public static function handleFrankenPhpRequest(callable $handler): bool
    {
        $index = self::$handleFrankenPhpRequestCallCount++;

        $handler();

        return self::$keepRunningReturns[$index] ?? false;
    }

    #[Override]
    protected static function getInvalidRequestResponse(HttpInvalidArgumentException $exception): ResponseContract
    {
        $response = parent::getInvalidRequestResponse($exception);

        return self::$invalidRequestResponse = new ResponseSendRecorderFixture(
            statusCode: $response->getStatusCode(),
            headers: $response->getHeaders()
        );
    }

    #[Override]
    protected static function headersSent(): bool
    {
        return self::$headersSent || parent::headersSent();
    }

    /**
     * @return array{flags?: int}
     */
    #[Override]
    protected static function getOutputBufferStatus(): array
    {
        return self::$bufferStatus ?? parent::getOutputBufferStatus();
    }
}
