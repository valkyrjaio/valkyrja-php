<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use OpenSwoole\Http\Server;
use Override;
use Throwable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response as FrameworkResponse;

/**
 * Drives OpenSwooleApp without the OpenSwoole event loop or a live connection.
 */
final class OpenSwooleAppFixture extends OpenSwooleApp
{
    public static ApplicationContract $app;

    public static bool $serverStarted = false;

    public static Server|null $server = null;

    public static int $handleSwooleRequestCallCount = 0;

    public static ResponseContract $frameworkResponse;

    public static string $rawContent = '';

    public static Throwable|null $rawContentThrowable = null;

    /** @var array{statusCode: int, reasonPhrase: string}|null */
    public static array|null $sentStatus = null;

    /** @var list<array{name: string, value: string|list<string>}> */
    public static array $sentHeaders = [];

    public static string|null $sentBody = null;

    public static bool $responseEnded = false;

    public static Throwable|null $statusThrowable = null;

    /**
     * The name of a header that the entry does not emit.
     */
    public static string|null $skippedHeader = null;

    /**
     * Reset all recorded state between tests.
     */
    public static function reset(): void
    {
        self::$serverStarted                = false;
        self::$server                       = null;
        self::$handleSwooleRequestCallCount = 0;
        self::$frameworkResponse            = new FrameworkResponse();
        self::$rawContent                   = '';
        self::$rawContentThrowable          = null;
        self::$sentStatus                   = null;
        self::$sentHeaders                  = [];
        self::$sentBody                     = null;
        self::$responseEnded                = false;
        self::$statusThrowable              = null;
        self::$skippedHeader                = null;
    }

    #[Override]
    public static function bootstrap(HttpConfigContract $config): ApplicationContract
    {
        return self::$app;
    }

    #[Override]
    public static function handleSwooleRequest(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): ResponseContract
    {
        self::$handleSwooleRequestCallCount++;

        return self::$frameworkResponse;
    }

    #[Override]
    public static function startServer(Server $server): void
    {
        self::$serverStarted = true;
        self::$server        = $server;
    }

    #[Override]
    protected static function emitSwooleHeader(HeaderContract $header, Response $swooleResponse): void
    {
        if ($header->getName() !== self::$skippedHeader) {
            parent::emitSwooleHeader($header, $swooleResponse);
        }
    }

    #[Override]
    protected static function getContentFromSwooleRequest(Request $request): string
    {
        if (self::$rawContentThrowable !== null) {
            throw self::$rawContentThrowable;
        }

        return self::$rawContent;
    }

    #[Override]
    protected static function isSwooleResponseWritable(Response $response): bool
    {
        return ! self::$responseEnded;
    }

    #[Override]
    protected static function discardSwooleHeaders(Response $response): void
    {
        parent::discardSwooleHeaders($response);

        self::$sentHeaders = [];
    }

    #[Override]
    protected static function sendSwooleStatus(Response $response, int $statusCode, string $reasonPhrase): void
    {
        if (self::$statusThrowable !== null) {
            throw self::$statusThrowable;
        }

        self::$sentStatus = [
            'statusCode'   => $statusCode,
            'reasonPhrase' => $reasonPhrase,
        ];
    }

    #[Override]
    protected static function sendSwooleHeader(Response $response, string $name, string $value): void
    {
        self::$sentHeaders[] = [
            'name'  => $name,
            'value' => $value,
        ];
    }

    #[Override]
    protected static function sendSwooleHeaderLines(Response $response, string $name, array $values): void
    {
        self::$sentHeaders[] = [
            'name'  => $name,
            'value' => $values,
        ];
    }

    #[Override]
    protected static function sendSwooleBody(Response $response, string $body): void
    {
        self::$sentBody = $body;
    }
}
