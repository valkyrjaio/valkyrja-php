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
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ResponseCookieCollectionTest extends TestCase
{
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
