<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Session\Manager;

use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CacheSessionTest extends TestCase
{
    protected CacheContract&MockObject $cache;

    protected CacheSession $session;

    protected function setUp(): void
    {
        $this->cache = $this->createMock(CacheContract::class);

        $this->cache
            ->expects($this->once())
            ->method('has')
            ->with('_session')
            ->willReturn(true);

        $this->cache
            ->expects($this->once())
            ->method('get')
            ->with('_session')
            ->willReturn('');

        $this->session = new CacheSession($this->cache);
    }

    public function testImplementsSessionContract(): void
    {
        self::assertInstanceOf(SessionContract::class, $this->session);
    }

    public function testStartLoadsCachedDataWhenAvailable(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('test-session_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('test-session_session')
            ->willReturn('{"key":"value","key2":"value2"}');

        $session = new CacheSession($cache, 'test-session');

        self::assertSame('value', $session->get('key'));
        self::assertSame('value2', $session->get('key2'));
    }

    public function testStartDoesNotLoadDataWhenCacheReturnsNull(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('test-session_session')
            ->willReturn(false);

        $session = new CacheSession($cache, 'test-session');

        self::assertSame([], $session->all());
    }

    public function testStartDoesNotLoadDataWhenCacheReturnsEmptyString(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('test-session_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('test-session_session')
            ->willReturn('');

        $session = new CacheSession($cache, 'test-session');

        self::assertSame([], $session->all());
    }

    public function testSetUpdatesCacheSession(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(false);

        $cache
            ->expects($this->once())
            ->method('forever')
            ->with('session-id_session', '{"key":"value"}');

        $session = new CacheSession($cache, 'session-id');
        $session->set('key', 'value');

        self::assertSame('value', $session->get('key'));
    }

    public function testRemoveUpdatesCacheSessionWhenItemExists(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('session-id_session')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->once())
            ->method('forever')
            ->with('session-id_session', '[]');

        $session = new CacheSession($cache, 'session-id');
        $result  = $session->remove('key');

        self::assertTrue($result);
        self::assertFalse($session->has('key'));
    }

    public function testRemoveDoesNotUpdateCacheSessionWhenItemDoesNotExist(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(false);

        $cache
            ->expects($this->never())
            ->method('forever');

        $session = new CacheSession($cache, 'session-id');
        $result  = $session->remove('nonexistent');

        self::assertFalse($result);
    }

    public function testClearUpdatesCacheSession(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('session-id_session')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->once())
            ->method('forever')
            ->with('session-id_session', '[]');

        $session = new CacheSession($cache, 'session-id');
        $session->clear();

        self::assertSame([], $session->all());
    }

    public function testDestroyRemovesTheStoredSession(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('session-id_session')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->once())
            ->method('forget')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->never())
            ->method('forever');

        $session = new CacheSession($cache, 'session-id');
        $session->destroy();

        self::assertSame([], $session->all());
    }

    public function testSetIdMovesTheStoredSessionToTheNewId(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('session-id_session')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->once())
            ->method('forget')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->once())
            ->method('forever')
            ->with('new-id_session', '{"key":"value"}');

        $session = new CacheSession($cache, 'session-id');
        $session->setId('new-id');

        self::assertSame('new-id', $session->getId());
        self::assertSame('value', $session->get('key'));
    }

    public function testSetIdThenStartReadsTheStoredSession(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->method('has')
            ->willReturnCallback(static fn (string $key): bool => $key === 'visitor-id_session');

        $cache
            ->expects($this->once())
            ->method('get')
            ->with('visitor-id_session')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->never())
            ->method('forget');

        $cache
            ->expects($this->never())
            ->method('forever');

        $session = new CacheSession($cache);
        $session->setId('visitor-id');
        $session->start();

        self::assertSame(['key' => 'value'], $session->all());
    }

    public function testConstructorWithSessionNameSetsName(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->once())
            ->method('has')
            ->willReturn(false);

        $session = new CacheSession($cache, 'session-id', 'MY_SESSION');

        self::assertSame('MY_SESSION', $session->getName());
    }
}
