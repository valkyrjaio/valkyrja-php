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
use Override;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;

/**
 * Drives a full OpenSwooleApp onRequest() round trip, doubling only the OpenSwoole I/O seams.
 */
final class OpenSwooleAppSmokeFixture extends OpenSwooleApp
{
    public static string $rawContent = '';

    public static int|null $sentStatus = null;

    public static string|null $sentReasonPhrase = null;

    /** @var list<array{name: string, value: string}> */
    public static array $sentHeaders = [];

    public static string|null $sentBody = null;

    /**
     * Reset all recorded state between tests.
     */
    public static function reset(): void
    {
        self::$rawContent       = '';
        self::$sentStatus       = null;
        self::$sentReasonPhrase = null;
        self::$sentHeaders      = [];
        self::$sentBody         = null;
    }

    #[Override]
    protected static function getContentFromSwooleRequest(Request $request): string
    {
        return self::$rawContent;
    }

    #[Override]
    protected static function sendSwooleStatus(Response $response, int $statusCode, string $reasonPhrase): void
    {
        self::$sentStatus       = $statusCode;
        self::$sentReasonPhrase = $reasonPhrase;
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
        foreach ($values as $value) {
            self::sendSwooleHeader($response, $name, $value);
        }
    }

    #[Override]
    protected static function sendSwooleBody(Response $response, string $body): void
    {
        self::$sentBody = $body;
    }
}
