<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use OpenSwoole\Http\Server;
use Override;
use Throwable;
use Valkyrja\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Application\Entry\OpenSwoole\OpenSwooleHttp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response as FrameworkResponse;

/**
 * Drives OpenSwooleHttp without the OpenSwoole event loop or a live connection.
 */
final class OpenSwooleHttpFixture extends OpenSwooleHttp
{
    public static ApplicationContract $app;

    public static bool $serverStarted = false;

    public static int $handleSwooleRequestCallCount = 0;

    public static ResponseContract $frameworkResponse;

    public static string $rawContent = '';

    public static Throwable|null $rawContentThrowable = null;

    /** @var array{statusCode: int, reasonPhrase: string}|null */
    public static array|null $sentStatus = null;

    /** @var list<array{name: string, value: string|list<string>}> */
    public static array $sentHeaders = [];

    public static string|null $sentBody = null;

    /**
     * Reset all recorded state between tests.
     */
    public static function reset(): void
    {
        self::$serverStarted                = false;
        self::$handleSwooleRequestCallCount = 0;
        self::$frameworkResponse            = new FrameworkResponse();
        self::$rawContent                   = '';
        self::$rawContentThrowable          = null;
        self::$sentStatus                   = null;
        self::$sentHeaders                  = [];
        self::$sentBody                     = null;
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
    protected static function sendSwooleStatus(Response $response, int $statusCode, string $reasonPhrase): void
    {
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
