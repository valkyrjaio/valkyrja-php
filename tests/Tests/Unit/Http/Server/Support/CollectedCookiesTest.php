<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Support;

use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Http\Server\Support\CollectedCookies;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CollectedCookiesTest extends TestCase
{
    public function testAddToKeepsTheResponseWithoutACollection(): void
    {
        $response = new Response();

        self::assertSame($response, CollectedCookies::addTo(new Container(), $response));
    }

    public function testAddToPutsTheCookiesBehindTheCookiesOfTheResponse(): void
    {
        $own    = new Cookie('own', '1');
        $first  = new Cookie('first', '2');
        $second = new Cookie('second', '3');

        $collection = new ResponseCookieCollection();
        $collection->add($first);
        $collection->add($second);

        $container = new Container();
        $container->setSingleton(ResponseCookieCollectionContract::class, $collection);

        $response = CollectedCookies::addTo($container, new Response()->withCookie($own));

        self::assertSame([$own, $first, $second], $response->getHeaders()->get('Set-Cookie')->getValues());
    }
}
