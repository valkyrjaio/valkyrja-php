<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header\Value;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Enum\SameSite;
use Valkyrja\Http\Message\Header\Factory\CookieFactory;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Support\Time\Time;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CookieTest extends TestCase
{
    use VectorTrait;

    protected const string COOKIE_NAME = 'test';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.cookie.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDeleteVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.cookie.delete');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetMaxAgeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.cookie.get-max-age');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideToStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.cookie.to-string');
    }

    /**
     * @param array<array-key, mixed> $input
     * @param Closure(Cookie): mixed  $project
     */
    private static function withFrozenVectorTime(array $input, Closure $project): mixed
    {
        Time::freeze((int) $input['now']);

        try {
            return $project(self::vectorCookie((array) $input['cookie']));
        } finally {
            Time::unfreeze();
        }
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
        self::assertVector($case, static fn (mixed $input): mixed => self::withFrozenVectorTime((array) $input, static fn (Cookie $cookie): array => [
            'name'     => $cookie->getName(),
            'value'    => $cookie->getValue(),
            'expire'   => $cookie->getExpire(),
            'path'     => $cookie->getPath(),
            'domain'   => $cookie->getDomain(),
            'secure'   => $cookie->isSecure(),
            'httpOnly' => $cookie->isHttpOnly(),
            'raw'      => $cookie->isRaw(),
            'sameSite' => $cookie->getSameSite()->value,
            'maxAge'   => $cookie->getMaxAge(),
        ]));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideDeleteVectors')]
    public function testDeleteVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::withFrozenVectorTime((array) $input, static fn (Cookie $cookie): string => $cookie->delete()->__toString()));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetMaxAgeVectors')]
    public function testGetMaxAgeVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::withFrozenVectorTime((array) $input, static fn (Cookie $cookie): int => $cookie->getMaxAge()));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideToStringVectors')]
    public function testToStringVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::withFrozenVectorTime((array) $input, static fn (Cookie $cookie): string => $cookie->__toString()));
    }

    public function testDefaults(): void
    {
        Time::freeze(1734553175);

        $cookie = new Cookie(name: self::COOKIE_NAME);

        self::assertSame(self::COOKIE_NAME, $cookie->getName());
        self::assertSame('', $cookie->getValue());
        self::assertSame(0, $cookie->getExpire());
        self::assertSame('/', $cookie->getPath());
        self::assertSame('', $cookie->getDomain());
        self::assertFalse($cookie->isSecure());
        self::assertTrue($cookie->isHttpOnly());
        self::assertFalse($cookie->isRaw());
        self::assertSame(SameSite::LAX, $cookie->getSameSite());

        self::assertSame(
            'test=; path=/; httponly; samesite=lax',
            $cookie->__toString()
        );

        Time::unfreeze();
    }

    public function testAClientReadsBackEachCharacterOfTheValue(): void
    {
        $cookie = new Cookie('name', 'Jane Doe+a~b%20;"');

        self::assertSame('name=Jane%20Doe%2Ba~b%2520%3B%22; path=/; httponly; samesite=lax', $cookie->__toString());
        self::assertSame(
            ['name' => ['Jane Doe+a~b%20;"']],
            CookieFactory::parseCookieHeader('name=Jane%20Doe%2Ba~b%2520%3B%22')
        );
    }

    public function testDelete(): void
    {
        Time::freeze(1734553175);

        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'foo');
        $cookie2 = $cookie->delete();

        self::assertNotSame($cookie, $cookie2);

        self::assertSame('test=foo; path=/; httponly; samesite=lax', $cookie->__toString());

        self::assertSame(
            'test=delete; expires=Tue, 19 Dec 2023 20:19:34 GMT; path=/; httponly; samesite=lax',
            $cookie2->__toString()
        );

        Time::unfreeze();
    }

    public function testMaxAgeIsWrittenOnlyForAnExpiryInTheFuture(): void
    {
        Time::freeze(1734553175);

        $future = new Cookie(name: self::COOKIE_NAME, value: 'foo', expire: 1734553176);
        $now    = new Cookie(name: self::COOKIE_NAME, value: 'foo', expire: 1734553175);

        self::assertSame(
            'test=foo; expires=Wed, 18 Dec 2024 20:19:36 GMT; max-age=1; path=/; httponly; samesite=lax',
            $future->__toString()
        );
        self::assertSame(
            'test=foo; expires=Wed, 18 Dec 2024 20:19:35 GMT; path=/; httponly; samesite=lax',
            $now->__toString()
        );

        Time::unfreeze();
    }

    public function testDeleteOfACookieWithAFutureExpiryWritesNoMaxAge(): void
    {
        Time::freeze(1734553175);

        $cookie = new Cookie(name: self::COOKIE_NAME, value: 'foo', expire: 1734553176)->delete();

        self::assertSame(
            'test=delete; expires=Tue, 19 Dec 2023 20:19:34 GMT; path=/; httponly; samesite=lax',
            $cookie->__toString()
        );

        Time::unfreeze();
    }

    public function testName(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'foo');
        $cookie2 = $cookie->withName($name2 = 'test2');

        self::assertNotSame($cookie, $cookie2);

        self::assertSame(self::COOKIE_NAME, $cookie->getName());
        self::assertSame('test=foo; path=/; httponly; samesite=lax', $cookie->__toString());

        self::assertSame($name2, $cookie2->getName());
        self::assertSame('test2=foo; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testValue(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: $value = 'foo');
        $cookie2 = $cookie->withValue($value2 = 'foo2');

        self::assertNotSame($cookie, $cookie2);

        self::assertSame($value, $cookie->getValue());
        self::assertSame('test=foo; path=/; httponly; samesite=lax', $cookie->__toString());

        self::assertSame($value2, $cookie2->getValue());
        self::assertSame('test=foo2; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testExpire(): void
    {
        Time::freeze(1734553175);

        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', expire: $expire = 10);
        $cookie2 = $cookie->withExpire($expire2 = 20);

        self::assertNotSame($cookie, $cookie2);

        self::assertSame($expire, $cookie->getExpire());
        self::assertSame(
            'test=test; expires=Thu, 01 Jan 1970 00:00:10 GMT; path=/; httponly; samesite=lax',
            $cookie->__toString()
        );

        self::assertSame($expire2, $cookie2->getExpire());
        self::assertSame(
            'test=test; expires=Thu, 01 Jan 1970 00:00:20 GMT; path=/; httponly; samesite=lax',
            $cookie2->__toString()
        );

        Time::unfreeze();
    }

    public function testPath(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', path: $path = '/path');
        $cookie2 = $cookie->withPath($path2 = '/path2');

        self::assertNotSame($cookie, $cookie2);

        self::assertSame($path, $cookie->getPath());
        self::assertSame('test=test; path=/path; httponly; samesite=lax', $cookie->__toString());

        self::assertSame($path2, $cookie2->getPath());
        self::assertSame('test=test; path=/path2; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testDomain(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', domain: $domain = 'www.example.com');
        $cookie2 = $cookie->withDomain($domain2 = 'www.example2.com');

        self::assertNotSame($cookie, $cookie2);

        self::assertSame($domain, $cookie->getDomain());
        self::assertSame('test=test; path=/; domain=www.example.com; httponly; samesite=lax', $cookie->__toString());

        self::assertSame($domain2, $cookie2->getDomain());
        self::assertSame('test=test; path=/; domain=www.example2.com; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testSecure(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', secure: true);
        $cookie2 = $cookie->withSecure(false);

        self::assertNotSame($cookie, $cookie2);

        self::assertTrue($cookie->isSecure());
        self::assertSame('test=test; path=/; secure; httponly; samesite=lax', $cookie->__toString());

        self::assertFalse($cookie2->isSecure());
        self::assertSame('test=test; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testHttpOnly(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', httpOnly: false);
        $cookie2 = $cookie->withHttpOnly(true);

        self::assertNotSame($cookie, $cookie2);

        self::assertFalse($cookie->isHttpOnly());
        self::assertSame('test=test; path=/; samesite=lax', $cookie->__toString());

        self::assertTrue($cookie2->isHttpOnly());
        self::assertSame('test=test; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testRaw(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', raw: true);
        $cookie2 = $cookie->withRaw(false);

        self::assertNotSame($cookie, $cookie2);

        self::assertTrue($cookie->isRaw());
        self::assertSame('test=test; path=/; httponly; samesite=lax', $cookie->__toString());

        self::assertFalse($cookie2->isRaw());
        self::assertSame('test=test; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testSameSite(): void
    {
        $cookie  = new Cookie(name: self::COOKIE_NAME, value: 'test', sameSite: SameSite::STRICT);
        $cookie2 = $cookie->withSameSite(SameSite::LAX);

        self::assertNotSame($cookie, $cookie2);

        self::assertSame(SameSite::STRICT, $cookie->getSameSite());
        self::assertSame('test=test; path=/; httponly; samesite=strict', $cookie->__toString());

        self::assertSame(SameSite::LAX, $cookie2->getSameSite());
        self::assertSame('test=test; path=/; httponly; samesite=lax', $cookie2->__toString());
    }

    public function testMaxAgeOfACookieWithoutAnExpiryIsZero(): void
    {
        self::assertSame(0, new Cookie(name: self::COOKIE_NAME, value: 'test')->getMaxAge());
    }
}
