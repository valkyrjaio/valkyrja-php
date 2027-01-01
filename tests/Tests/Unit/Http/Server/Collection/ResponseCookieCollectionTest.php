<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Collection;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function sort;

final class ResponseCookieCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideAddVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.collection.response-cookie-collection.add');
    }

    /**
     * @return array<string, array{Cookie}>
     */
    public static function provideOtherCookies(): array
    {
        return [
            'another name'   => [new Cookie('cart', 'two', path: '/shop', domain: 'example.com')],
            'another path'   => [new Cookie('theme', 'two', path: '/', domain: 'example.com')],
            'another domain' => [new Cookie('theme', 'two', path: '/shop', domain: 'example.org')],
        ];
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideAddVectors')]
    public function testAddVectors(array $case): void
    {
        /** @var list<array{name: string, value: string, domain: string, path: string, expire: int}> $expect */
        $expect = $case['expect'];
        sort($expect);
        $case['expect'] = $expect;

        self::assertVector($case, static function (mixed $input): array {
            /** @var array{cookies: list<array{name: string, value: string, expire?: int, path?: string, domain?: string}>} $input */
            $collection = new ResponseCookieCollection();

            foreach ($input['cookies'] as $cookie) {
                $collection->add(new Cookie(...$cookie));
            }

            $cookies = array_map(static fn (CookieContract $cookie): array => [
                'name'   => $cookie->getName(),
                'value'  => $cookie->getValue(),
                'domain' => $cookie->getDomain(),
                'path'   => $cookie->getPath(),
                'expire' => $cookie->getExpire(),
            ], $collection->getAll());
            sort($cookies);

            return $cookies;
        });
    }

    public function testImplementsTheContract(): void
    {
        self::assertInstanceOf(ResponseCookieCollectionContract::class, new ResponseCookieCollection());
    }

    public function testANewCollectionIsEmpty(): void
    {
        self::assertSame([], new ResponseCookieCollection()->getAll());
    }

    public function testAddReplacesACookieWithTheSameNameDomainAndPath(): void
    {
        $collection = new ResponseCookieCollection();

        $collection->add(new Cookie('theme', 'one', path: '/shop', domain: 'example.com'));
        $collection->add($last = new Cookie('theme', 'two', path: '/shop', domain: 'example.com', secure: true));

        self::assertSame([$last], $collection->getAll());
    }

    #[DataProvider('provideOtherCookies')]
    public function testAddKeepsACookieThatDiffers(Cookie $other): void
    {
        $collection = new ResponseCookieCollection();

        $collection->add($first = new Cookie('theme', 'one', path: '/shop', domain: 'example.com'));
        $collection->add($other);

        self::assertSame([$first, $other], $collection->getAll());
    }
}
