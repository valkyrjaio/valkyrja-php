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
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Enum\Support\Enumerable;

use function constant;

final class StatusCodeTest extends TestCase
{
    use VectorTrait;

    /** The name of each case that an earlier revision of the vectors names otherwise. */
    private const array RENAMED_CASES = [
        'I_AM_A_TEAPOT'        => 'IM_A_TEAPOT',
        'PAYLOAD_TOO_LARGE'    => 'CONTENT_TOO_LARGE',
        'UNPROCESSABLE_ENTITY' => 'UNPROCESSABLE_CONTENT',
    ];

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAsPhraseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.as-phrase');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCodeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.code');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsErrorVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.is-error');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsClientErrorVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.is-client-error');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsServerErrorVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.is-server-error');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsRedirectVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.status-code.is-redirect');
    }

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

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAsPhraseVectors')]
    public function testAsPhraseVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => StatusCode::from((int) $input)->asPhrase());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideCodeVectors')]
    public function testCodeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var StatusCode $statusCode */
            $statusCode = constant(StatusCode::class . '::' . (self::RENAMED_CASES[(string) $input] ?? (string) $input));

            return $statusCode->code();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsErrorVectors')]
    public function testIsErrorVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => StatusCode::from((int) $input)->isError());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsClientErrorVectors')]
    public function testIsClientErrorVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => StatusCode::from((int) $input)->isClientError());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsServerErrorVectors')]
    public function testIsServerErrorVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => StatusCode::from((int) $input)->isServerError());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsRedirectVectors')]
    public function testIsRedirectVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => StatusCode::from((int) $input)->isRedirect());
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

    public function testTheCurrentReasonPhrases(): void
    {
        self::assertSame('Content Too Large', StatusCode::CONTENT_TOO_LARGE->asPhrase());
        self::assertSame('I\'m a teapot', StatusCode::IM_A_TEAPOT->asPhrase());
        self::assertSame('Unprocessable Content', StatusCode::UNPROCESSABLE_CONTENT->asPhrase());
    }
}
