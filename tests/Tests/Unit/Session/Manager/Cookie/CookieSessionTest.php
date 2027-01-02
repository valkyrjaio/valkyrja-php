<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Session\Manager\Cookie;

use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Param\Contract\CookieParamCollectionContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Session\Manager\Cookie\CookieSession;
use Valkyrja\Tests\Fixtures\Session\CookieSessionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function strval;

final class CookieSessionTest extends TestCase
{
    protected ServerRequestContract&MockObject $request;

    protected CookieSession $session;

    protected function setUp(): void
    {
        $this->request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->once())
            ->method('has')
            ->with('VALKYRJA_SESSION')
            ->willReturn(false);
        $cookies
            ->expects($this->never())
            ->method('get')
            ->with('VALKYRJA_SESSION')
            ->willReturn('');

        $this->request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $this->session = new CookieSession(new Container(), $this->request);
    }

    public function testImplementsSessionContract(): void
    {
        self::assertInstanceOf(SessionContract::class, $this->session);
    }

    public function testStartLoadsDataFromCookie(): void
    {
        $request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->once())
            ->method('has')
            ->with('session-id')
            ->willReturn(true);
        $cookies
            ->expects($this->once())
            ->method('get')
            ->with('session-id')
            ->willReturn('{"key":"value","key2":"value2"}');

        $request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $session = new CookieSession(new Container(), $request, 'session-id');

        self::assertSame('value', $session->get('key'));
        self::assertSame('value2', $session->get('key2'));
    }

    public function testStartDoesNotLoadDataWhenCookieIsNonExistent(): void
    {
        $request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->never())
            ->method('get')
            ->with('session-id')
            ->willReturn('');

        $request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $session = new CookieSession(new Container(), $request, 'session-id');

        self::assertSame([], $session->all());
    }

    public function testStartDoesNotLoadDataWhenCookieIsEmpty(): void
    {
        $request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->once())
            ->method('has')
            ->with('session-id')
            ->willReturn(true);
        $cookies
            ->expects($this->once())
            ->method('get')
            ->with('session-id')
            ->willReturn('');

        $request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $session = new CookieSession(new Container(), $request, 'session-id');

        self::assertSame([], $session->all());
    }

    public function testSetStoresValue(): void
    {
        // Note: setcookie() won't work in CLI, but we can still test the data storage
        $this->session->set('key', 'value');

        self::assertSame('value', $this->session->get('key'));
    }

    public function testRemoveReturnsTrueWhenItemExists(): void
    {
        $this->session->set('key', 'value');

        self::assertTrue($this->session->remove('key'));
        self::assertFalse($this->session->has('key'));
    }

    public function testRemoveReturnsFalseWhenItemDoesNotExist(): void
    {
        self::assertFalse($this->session->remove('nonexistent'));
    }

    public function testClearRemovesAllData(): void
    {
        $this->session->set('key1', 'value1');
        $this->session->set('key2', 'value2');

        $this->session->clear();

        self::assertSame([], $this->session->all());
    }

    public function testDestroyRemovesAllData(): void
    {
        $this->session->set('key1', 'value1');
        $this->session->set('key2', 'value2');

        $this->session->destroy();

        self::assertSame([], $this->session->all());
    }

    public function testStartReturnsEarlyWhenIdIsEmpty(): void
    {
        $request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->once())
            ->method('has')
            ->with('session-id')
            ->willReturn(true);
        $cookies
            ->expects($this->once())
            ->method('get')
            ->with('session-id')
            ->willReturn('');

        $request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $session = new CookieSession(new Container(), $request, 'session-id');

        // Set id to empty to trigger the early return on line 51
        $session->setId('');
        $session->start();

        // getCookieParams was only called once (during constructor), not during the second start()
        // proving that start() returned early before reaching the cookie lookup
        self::assertSame([], $session->all());
    }

    public function testConstructorWithSessionName(): void
    {
        $request = $this->createMock(ServerRequestContract::class);

        $cookies = $this->createMock(CookieParamCollectionContract::class);
        $cookies
            ->expects($this->once())
            ->method('has')
            ->with('session-id')
            ->willReturn(true);
        $cookies
            ->expects($this->once())
            ->method('get')
            ->with('session-id')
            ->willReturn('');

        $request
            ->expects($this->once())
            ->method('getCookieParams')
            ->willReturn($cookies);

        $session = new CookieSession(new Container(), $request, 'session-id', 'MY_SESSION');

        self::assertSame('session-id', $session->getId());
        self::assertSame('MY_SESSION', $session->getName());
    }

    public function testEveryChangeSendsTheSessionBackToTheVisitor(): void
    {
        $session = new CookieSessionFixture(new Container(), self::createStub(ServerRequestContract::class));

        $session->set('key', 'value');
        $session->set('key2', 'value2');
        $session->remove('key');
        $session->clear();
        $session->set('key3', 'value3');
        $session->destroy();

        self::assertSame(
            ['{"key":"value"}', '{"key":"value","key2":"value2"}', '{"key2":"value2"}', '[]', '{"key3":"value3"}', '[]'],
            $session->sentValues
        );
    }

    public function testTheCookieThatPhpSendsIsTheOneOfTheCollection(): void
    {
        $container = new Container();
        $session   = new CookieSessionFixture($container, self::createStub(ServerRequestContract::class), 'session');

        $session->set('key', 'value');

        $collection = new ResponseCookieCollection();
        $container->setSingleton(ResponseCookieCollectionContract::class, $collection);

        $session->set('key', 'value');

        $expected = ['session=%7B%22key%22%3A%22value%22%7D; path=/; httponly; samesite=lax'];

        self::assertSame($expected, array_map(strval(...), $session->sentCookies));
        self::assertSame($expected, array_map(strval(...), $collection->getAll()));
    }

    public function testRemoveOfAMissingKeySendsNothing(): void
    {
        $session = new CookieSessionFixture(new Container(), self::createStub(ServerRequestContract::class));

        $session->remove('missing');

        self::assertSame([], $session->sentValues);
    }

    public function testSetGeneratedIdKeepsTheNameOfTheCookie(): void
    {
        $this->session->setGeneratedId();

        self::assertSame('VALKYRJA_SESSION', $this->session->getId());
    }
}
