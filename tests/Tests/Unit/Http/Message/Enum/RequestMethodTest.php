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
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;

use function array_map;
use function count;

final class RequestMethodTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAllVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.request-method.all');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.request-method.from');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAllVectors')]
    public function testAllVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => array_map(static fn (RequestMethod $method): string => $method->value, RequestMethod::all()));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromVectors')]
    public function testFromVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => RequestMethod::from((string) $input)->value);
    }

    public function testAllMethod(): void
    {
        $all = RequestMethod::all();

        self::assertCount(9, $all);
        self::assertCount(count(RequestMethod::cases()) - 1, $all);
        self::assertSame([
            RequestMethod::GET,
            RequestMethod::HEAD,
            RequestMethod::POST,
            RequestMethod::PUT,
            RequestMethod::DELETE,
            RequestMethod::CONNECT,
            RequestMethod::OPTIONS,
            RequestMethod::TRACE,
            RequestMethod::PATCH,
        ], $all);
    }
}
