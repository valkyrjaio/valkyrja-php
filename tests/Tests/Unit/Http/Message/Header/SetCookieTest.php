<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\SameSite;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\SetCookie;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;

use function array_map;
use function array_values;
use function strval;

final class SetCookieTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.set-cookie.construct');
    }

    /**
     * @param array<array-key, mixed> $cookie
     */
    private static function vectorCookie(array $cookie): Cookie
    {
        if (isset($cookie['sameSite'])) {
            $cookie['sameSite'] = SameSite::from((string) $cookie['sameSite']);
        }

        return new Cookie(...$cookie);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input  = (array) $input;
            $header = new SetCookie(
                ...array_map(
                    static fn (mixed $cookie): Cookie => self::vectorCookie((array) $cookie),
                    array_values((array) $input['cookies'])
                )
            );

            return [
                'name'           => $header->getName(),
                'normalizedName' => $header->getNormalizedName(),
                'values'         => array_map(strval(...), $header->getValues()),
                'headerLine'     => $header->getHeaderLine(),
                'string'         => $header->__toString(),
            ];
        });
    }

    public function testImplementsHeaderContract(): void
    {
        self::assertInstanceOf(HeaderContract::class, new SetCookie(new Cookie('session')));
    }

    public function testExtendsHeader(): void
    {
        self::assertInstanceOf(Header::class, new SetCookie(new Cookie('session')));
    }

    public function testHeaderNameIsSetCookie(): void
    {
        $header = new SetCookie(new Cookie('session', 'abc'));

        self::assertSame(HeaderName::SET_COOKIE, $header->getName());
        self::assertSame('set-cookie', $header->getNormalizedName());
    }

    public function testWithSingleCookie(): void
    {
        $cookie = new Cookie('session', 'abc');
        $header = new SetCookie($cookie);

        self::assertCount(1, $header->getValues());
        self::assertSame((string) $cookie, $header->getHeaderLine());
        self::assertSame(HeaderName::SET_COOKIE . ': ' . (string) $cookie, $header->__toString());
    }

    public function testWithMultipleCookies(): void
    {
        $first  = new Cookie('a', '1');
        $second = new Cookie('b', '2');
        $header = new SetCookie($first, $second);

        self::assertCount(2, $header->getValues());
        self::assertSame((string) $first . ', ' . (string) $second, $header->getHeaderLine());
    }

    public function testEmpty(): void
    {
        $header = new SetCookie();

        self::assertCount(0, $header->getValues());
        self::assertSame('', $header->getHeaderLine());
    }
}
