<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Enum\StatusText;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Enum\Support\Enumerable;

final class StatusCodeTest extends TestCase
{
    /**
     * @return int[][]
     */
    public static function codesProvider(): array
    {
        $codes = [];

        foreach (Enumerable::values(StatusCode::class) as $code) {
            $codes[] = [$code];
        }

        return $codes;
    }

    /**
     * @return StatusCode[][]
     */
    public static function casesProvider(): array
    {
        $cases = [];

        foreach (StatusCode::cases() as $case) {
            $cases[] = [$case];
        }

        return $cases;
    }

    #[DataProvider('casesProvider')]
    public static function testIsRedirect(StatusCode $status): void
    {
        if ($status->value >= StatusCode::MULTIPLE_CHOICES->value && $status->value < StatusCode::BAD_REQUEST->value) {
            self::assertTrue($status->isRedirect());
        } else {
            self::assertFalse($status->isRedirect());
        }
    }

    #[DataProvider('casesProvider')]
    public static function testIsError(StatusCode $status): void
    {
        // RFC 9110 section 15: 4xx is a client error, and 5xx is a server error.
        self::assertSame($status->value >= 400 && $status->value <= 599, $status->isError());
    }

    #[DataProvider('casesProvider')]
    public static function testIsClientError(StatusCode $status): void
    {
        self::assertSame($status->value >= 400 && $status->value <= 499, $status->isClientError());
    }

    #[DataProvider('casesProvider')]
    public static function testIsServerError(StatusCode $status): void
    {
        self::assertSame($status->value >= 500 && $status->value <= 599, $status->isServerError());
    }

    public static function testTheErrorClassesOfNamedCodes(): void
    {
        self::assertTrue(StatusCode::NOT_FOUND->isError());
        self::assertTrue(StatusCode::NOT_FOUND->isClientError());
        self::assertFalse(StatusCode::NOT_FOUND->isServerError());
        self::assertTrue(StatusCode::BAD_GATEWAY->isServerError());
        self::assertFalse(StatusCode::BAD_GATEWAY->isClientError());
        self::assertFalse(StatusCode::OK->isError());
    }

    #[DataProvider('codesProvider')]
    public function testCode(int $status): void
    {
        self::assertSame($status, StatusCode::from($status)->code());
    }

    #[DataProvider('casesProvider')]
    public function testText(StatusCode $status): void
    {
        self::assertSame($status->asPhrase(), StatusText::{$status->name}->value);
    }
}
