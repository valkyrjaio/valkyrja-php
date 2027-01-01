<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Uri\Psr;

use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Psr\Uri;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class UriTest extends TestCase
{
    protected const string URI_ALL_PARTS = 'https://username:password@example.com:9090/path?arg=value#anchor';

    public function testGetScheme(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getScheme()->value, $psr->getScheme());
    }

    public function testGetAuthority(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getAuthority(), $psr->getAuthority());
    }

    public function testGetUserInfo(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getUserInfo(), $psr->getUserInfo());
    }

    public function testGetHost(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getHost(), $psr->getHost());
    }

    public function testGetPort(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getPort(), $psr->getPort());
    }

    public function testGetPath(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getPath(), $psr->getPath());
    }

    public function testGetQuery(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getQuery(), $psr->getQuery());
    }

    public function testGetFragment(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->getFragment(), $psr->getFragment());
    }

    public function testWithScheme(): void
    {
        $value = Scheme::HTTP->value;

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withScheme($value);

        self::assertSame($value, $psr->getScheme());
        self::assertNotSame($uri->getScheme(), $psr->getScheme());
    }

    public function testWithUserInfo(): void
    {
        $value = 'username2:password2';

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withUserInfo($value);

        self::assertSame($value, $psr->getUserInfo());
        self::assertNotSame($uri->getUserInfo(), $psr->getUserInfo());
    }

    public function testWithHost(): void
    {
        $value = 'test.com';

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withHost($value);

        self::assertSame($value, $psr->getHost());
        self::assertNotSame($uri->getHost(), $psr->getHost());
    }

    public function testWithPort(): void
    {
        $value = 8080;

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withPort($value);

        self::assertSame($value, $psr->getPort());
        self::assertNotSame($uri->getPort(), $psr->getPort());
    }

    public function testWithPortNullRemovesThePort(): void
    {
        $psr = new Uri(UriFactory::fromString(self::URI_ALL_PARTS));

        self::assertNull($psr->withPort(null)->getPort());
        self::assertSame('https://username:password@example.com/path?arg=value#anchor', $psr->withPort(null)->__toString());
        self::assertSame(self::URI_ALL_PARTS, $psr->__toString());
    }

    public function testWithPortNullReturnsNullWithoutAScheme(): void
    {
        $psr = new Uri(UriFactory::fromString('//example.com:9090/a%20path'));

        self::assertNull($psr->withPort(null)->getPort());
        self::assertSame('//example.com/a%20path', $psr->withPort(null)->__toString());
    }

    public function testWithPath(): void
    {
        $value = '/example';

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withPath($value);

        self::assertSame($value, $psr->getPath());
        self::assertNotSame($uri->getPath(), $psr->getPath());
    }

    public function testWithQuery(): void
    {
        $value = 'query=value';

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withQuery($value);

        self::assertSame($value, $psr->getQuery());
        self::assertNotSame($uri->getQuery(), $psr->getQuery());
    }

    public function testWithFragment(): void
    {
        $value = 'fragment';

        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);
        $psr = $psr->withFragment($value);

        self::assertSame($value, $psr->getFragment());
        self::assertNotSame($uri->getFragment(), $psr->getFragment());
    }

    public function testToString(): void
    {
        $uri = UriFactory::fromString(self::URI_ALL_PARTS);

        $psr = new Uri($uri);

        self::assertSame($uri->__toString(), $psr->__toString());
    }

    public function testWithUserInfoWithoutAPassword(): void
    {
        $psr = new Uri(UriFactory::fromString(self::URI_ALL_PARTS));

        self::assertSame('user', $psr->withUserInfo('user')->getUserInfo());
        self::assertSame('user:secret', $psr->withUserInfo('user', 'secret')->getUserInfo());
    }

    public function testEachWithMethodKeepsTheOriginal(): void
    {
        $psr = new Uri(UriFactory::fromString(self::URI_ALL_PARTS));

        $psr->withScheme('http');
        $psr->withUserInfo('user');
        $psr->withHost('localhost');
        $psr->withPort(8080);
        $psr->withPath('/other');
        $psr->withQuery('other=1');
        $psr->withFragment('other');

        self::assertSame(self::URI_ALL_PARTS, $psr->__toString());
    }
}
