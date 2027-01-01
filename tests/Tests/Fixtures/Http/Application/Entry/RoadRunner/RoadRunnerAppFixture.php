<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Application\Entry\RoadRunner;

use Override;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Throwable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;

/**
 * Drives RoadRunnerApp's worker loop without the RoadRunner relay.
 */
final class RoadRunnerAppFixture extends RoadRunnerApp
{
    public static ApplicationContract $app;

    public static HttpWorker $worker;

    public static int $handleRoadRunnerRequestCallCount = 0;

    public static ResponseContract $frameworkResponse;

    /** @var list<Request|null> */
    public static array $requests = [];

    public static int $waitForRequestCallCount = 0;

    public static int $getRequestFromRoadRunnerRequestCallCount = 0;

    public static Throwable|null $requestThrowable = null;

    public static int|null $sentStatus = null;

    public static string|null $sentBody = null;

    /** @var array<string, list<string>> */
    public static array $sentHeaders = [];

    /**
     * The name of a header that the entry does not add.
     */
    public static string|null $skippedHeader = null;

    /**
     * Reset all recorded state between tests.
     */
    public static function reset(): void
    {
        self::$handleRoadRunnerRequestCallCount         = 0;
        self::$frameworkResponse                        = new Response();
        self::$requests                                 = [];
        self::$waitForRequestCallCount                  = 0;
        self::$getRequestFromRoadRunnerRequestCallCount = 0;
        self::$requestThrowable                         = null;
        self::$sentStatus                               = null;
        self::$sentBody                                 = null;
        self::$sentHeaders                              = [];
        self::$skippedHeader                            = null;
    }

    #[Override]
    public static function bootstrap(HttpConfigContract $config): ApplicationContract
    {
        return self::$app;
    }

    #[Override]
    public static function handleRoadRunnerRequest(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): ResponseContract
    {
        self::$handleRoadRunnerRequestCallCount++;

        return self::$frameworkResponse;
    }

    #[Override]
    public static function getWorker(): HttpWorker
    {
        return self::$worker;
    }

    #[Override]
    public static function waitForRequest(HttpWorker $worker): Request|null
    {
        $index = self::$waitForRequestCallCount++;

        return self::$requests[$index] ?? null;
    }

    #[Override]
    public static function getRequestFromRoadRunnerRequest(Request $roadRunnerRequest): ServerRequestContract
    {
        self::$getRequestFromRoadRunnerRequestCallCount++;

        if (self::$requestThrowable !== null) {
            throw self::$requestThrowable;
        }

        return new ServerRequest();
    }

    #[Override]
    protected static function getRoadRunnerHeadersWithHeader(array $headers, HeaderContract $header): array
    {
        return $header->getName() === self::$skippedHeader
            ? $headers
            : parent::getRoadRunnerHeadersWithHeader($headers, $header);
    }

    /**
     * @param array<string, list<string>> $headers
     */
    #[Override]
    protected static function sendRoadRunnerResponse(HttpWorker $worker, int $statusCode, string $body, array $headers): void
    {
        self::$sentStatus  = $statusCode;
        self::$sentBody    = $body;
        self::$sentHeaders = $headers;
    }
}
