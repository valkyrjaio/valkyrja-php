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

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Cache\Manager\NullCache;
use Valkyrja\Session\Manager\CacheSession;
use Valkyrja\Session\Manager\Contract\SessionContract;
use Valkyrja\Tests\Fixtures\Cache\ArrayCacheFixture;
use Valkyrja\Tests\Fixtures\Session\CacheSessionWithOwnKeyFixture;
use Valkyrja\Tests\Fixtures\Session\CacheSessionWithOwnLifetimeFixture;
use Valkyrja\Tests\Fixtures\Session\CacheSessionWithOwnStoreFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CacheSessionTest extends TestCase
{
    protected CacheContract&MockObject $cache;

    protected CacheSession $session;

    /**
     * @return array<string, array{string|null}>
     */
    public static function noIdProvider(): array
    {
        return [
            'null'            => [null],
            'an empty string' => [''],
        ];
    }

    protected function setUp(): void
    {
        $this->cache = $this->createMock(CacheContract::class);

        $this->cache
            ->expects($this->once())
            ->method('has')
            ->with(self::matchesRegularExpression('/^[0-9a-f]{64}_session$/'))
            ->willReturn(false);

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
            ->expects($this->atLeastOnce())
            ->method('has')
            ->with('test-session_session')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
            ->method('has')
            ->with('test-session_session')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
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
            ->expects($this->atLeastOnce())
            ->method('has')
            ->with('session-id_session')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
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
            ->expects($this->exactly(2))
            ->method('has')
            ->willReturnCallback(static fn (string $key): bool => $key === 'session-id_session');

        $cache
            ->expects($this->atLeastOnce())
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

    public function testSetIdReadsTheStoredSession(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->method('has')
            ->willReturnCallback(static fn (string $key): bool => $key === 'visitor-id_session');

        $cache
            ->expects($this->atLeastOnce())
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

        self::assertSame(['key' => 'value'], $session->all());
    }

    public function testSetIdOpensTheSessionThatTheStoreHoldsUnderTheId(): void
    {
        $stored = [
            'session-id_session' => '{"key":"value"}',
            'visitor-id_session' => '{"other":"visitor"}',
            'cleared-id_session' => '[]',
        ];

        $cache = $this->createMock(CacheContract::class);

        $cache
            ->method('has')
            ->willReturnCallback(static fn (string $key): bool => isset($stored[$key]));

        $cache
            ->method('get')
            ->willReturnCallback(static fn (string $key): string => $stored[$key]);

        $cache
            ->expects($this->never())
            ->method('forget');

        $cache
            ->expects($this->never())
            ->method('forever');

        $session = new CacheSession($cache, 'session-id');
        $session->setId('visitor-id');

        self::assertSame(['other' => 'visitor'], $session->all());

        $session->setId('cleared-id');

        self::assertSame([], $session->all());
    }

    public function testSetIdToTheCurrentIdKeepsTheValues(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->atLeastOnce())
            ->method('has')
            ->willReturn(true);

        $cache
            ->expects($this->atLeastOnce())
            ->method('get')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->never())
            ->method('forget');

        $session = new CacheSession($cache, 'session-id');
        $session->setId('session-id');

        self::assertSame(['key' => 'value'], $session->all());
    }

    public function testAValueAfterDestroyGoesUnderANewId(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id');
        $session->set('user', 'one');
        $session->destroy();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $session->getId());

        $session->set('user', 'two');

        self::assertSame([$session->getId() . '_session' => '{"user":"two"}'], $cache->items);
    }

    public function testDestroyEndsTheIdWhenTheCacheFails(): void
    {
        $cache = $this->createMock(CacheContract::class);
        $cache
            ->expects($this->once())
            ->method('forget')
            ->with('session-id_session')
            ->willThrowException(new RuntimeException('The cache failed'));

        $session = new CacheSession($cache, 'session-id');
        $failure = null;

        try {
            $session->destroy();
        } catch (RuntimeException $exception) {
            $failure = $exception->getMessage();
        }

        self::assertSame('The cache failed', $failure);
        self::assertNotSame('session-id', $session->getId());
    }

    public function testAnApplicationCanKeepItsIdAfterDestroy(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'fixed-id');
        $session->set('user', 'one');
        $session->destroy();
        $session->setId('fixed-id');
        $session->set('user', 'two');

        self::assertSame(['fixed-id_session' => '{"user":"two"}'], $cache->items);
    }

    public function testGenerateIdReturnsARandomIdAndKeepsTheSessionId(): void
    {
        $session = new CacheSession(self::createStub(CacheContract::class), 'session-id');

        $id = $session->generateId();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $id);
        self::assertNotSame($id, $session->generateId());
        self::assertSame('session-id', $session->getId());
    }

    public function testEachRandomIdOfTheSessionComesFromGenerateId(): void
    {
        $session = new class(new NullCache()) extends CacheSession {
            #[Override]
            public function generateId(): string
            {
                return 'own-id';
            }
        };

        self::assertSame('own-id', $session->getId());

        $session->setId('');

        self::assertSame('own-id', $session->getId());

        $session->setId('visitor-id');
        $session->destroy();

        self::assertSame('own-id', $session->getId());
    }

    public function testSetGeneratedIdMovesTheSessionToARandomId(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->method('has')
            ->willReturnCallback(static fn (string $key): bool => $key === 'session-id_session');

        $cache
            ->method('get')
            ->willReturn('{"key":"value"}');

        $cache
            ->expects($this->once())
            ->method('forget')
            ->with('session-id_session')
            ->willReturn(true);

        $session = new CacheSession($cache, 'session-id');
        $session->setGeneratedId();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $session->getId());
        self::assertSame(['key' => 'value'], $session->all());
    }

    public function testConstructorWithSessionNameSetsName(): void
    {
        $cache = $this->createMock(CacheContract::class);

        $cache
            ->expects($this->atLeastOnce())
            ->method('has')
            ->willReturn(false);

        $session = new CacheSession($cache, 'session-id', 'MY_SESSION');

        self::assertSame('MY_SESSION', $session->getName());
    }

    public function testSetIdKeepsTheValuesWithACacheThatHoldsNothing(): void
    {
        $session = new CacheSession(new NullCache(), 'session-id');
        $session->set('key', 'value');
        $session->setId('new-id');

        self::assertSame(['key' => 'value'], $session->all());
    }

    #[DataProvider('noIdProvider')]
    public function testTwoSessionsWithoutAnIdDoNotShareValues(string|null $id): void
    {
        $cache = new ArrayCacheFixture();
        $first = new CacheSession($cache, $id);
        $first->set('user', 'one');
        $second = new CacheSession($cache, $id);

        self::assertSame([], $second->all());
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first->getId());
        self::assertNotSame($first->getId(), $second->getId());

        $second->set('user', 'two');

        self::assertSame(['user' => 'one'], new CacheSession($cache, $first->getId())->all());
        self::assertSame(['user' => 'two'], new CacheSession($cache, $second->getId())->all());
    }

    public function testASessionThatNeverHeldAValueLeavesNoEntry(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache);
        $session->clear();
        $session->setId('new-id');
        $session->remove('user');
        $session->clear();

        self::assertSame([], $cache->items);
    }

    public function testSetIdWithAnEmptyIdMovesTheValuesToARandomId(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id');
        $session->set('user', 'one');
        $session->setId('');

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $session->getId());
        self::assertSame([$session->getId() . '_session' => '{"user":"one"}'], $cache->items);
    }

    public function testSetIdOpensTheStoredSessionOfAVisitor(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSession($cache, 'visitor-id')->set('user', 'one');

        $session = new CacheSession($cache);
        $session->setId('visitor-id');
        $session->set('role', 'admin');

        self::assertSame(['user' => 'one', 'role' => 'admin'], new CacheSession($cache, 'visitor-id')->all());
    }

    public function testSetIdNeverReplacesAStoredSessionWithTheCurrentValues(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSession($cache, 'visitor-id')->set('user', 'one');

        $session = new CacheSession($cache, 'other-id');
        $session->set('user', 'two');
        $session->setId('visitor-id');

        self::assertSame(['user' => 'one'], $session->all());
        self::assertSame(['user' => 'one'], new CacheSession($cache, 'visitor-id')->all());
        self::assertSame(['user' => 'two'], new CacheSession($cache, 'other-id')->all());
    }

    public function testSetIdWithTheCurrentIdKeepsTheSession(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id');
        $session->set('user', 'one');
        $session->setId('session-id');

        self::assertSame(['user' => 'one'], $session->all());
        self::assertSame(['session-id_session' => '{"user":"one"}'], $cache->items);
    }

    public function testSetIdAfterClearRemovesThePreviousEntry(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id');
        $session->set('user', 'one');
        $session->clear();
        $session->setId('new-id');

        self::assertSame([], $cache->items);
    }

    public function testClearAfterDestroyLeavesNoEntry(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id');
        $session->set('user', 'one');
        $session->destroy();
        $session->clear();

        self::assertSame([], $cache->items);
    }

    public function testASessionHasNoLifetimeByDefault(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSession($cache, 'session-id')->set('user', 'one');
        new CacheSession($cache, 'session-id');

        self::assertSame(['session-id_session' => '{"user":"one"}'], $cache->items);
        self::assertSame([], $cache->lifetimes);
    }

    public function testEachUseOfASessionRenewsItsLifetime(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSession($cache, 'session-id', lifetime: 60)->set('user', 'one');

        self::assertSame([['session-id_session', 60]], $cache->lifetimes);

        $session = new CacheSession($cache, 'session-id', lifetime: 60);

        self::assertSame(['user' => 'one'], $session->all());
        self::assertSame([['session-id_session', 60], ['session-id_session', 60]], $cache->lifetimes);
        self::assertSame(['session-id_session' => '{"user":"one"}'], $cache->items);
    }

    public function testASessionWithoutValuesDoesNotRenewItsLifetime(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSession($cache, 'session-id', lifetime: 60);
        $session->set('user', 'one');
        $session->clear();

        $cache->lifetimes = [];

        new CacheSession($cache, 'session-id', lifetime: 60);

        self::assertSame([], $cache->lifetimes);
    }

    public function testASubclassWithAKeyOfItsOwnKeepsItsSession(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSessionWithOwnKeyFixture($cache)->set('user', 'one');

        self::assertSame(['user' => 'one'], new CacheSessionWithOwnKeyFixture($cache)->all());
    }

    public function testSetIdRemovesTheEntryThatASubclassStored(): void
    {
        $cache   = new ArrayCacheFixture();
        $session = new CacheSessionWithOwnStoreFixture($cache, 'session-id');
        $session->set('user', 'one');
        $session->setId('new-id');

        self::assertSame(['new-id_session' => '{"user":"one"}'], $cache->items);
    }

    public function testASubclassKeepsALifetimeOfItsOwn(): void
    {
        $cache = new ArrayCacheFixture();
        new CacheSessionWithOwnLifetimeFixture($cache, 'session-id')->set('user', 'one');

        self::assertSame([['session-id_session', 60]], $cache->lifetimes);
        self::assertSame(['user' => 'one'], new CacheSessionWithOwnLifetimeFixture($cache, 'session-id')->all());
    }
}
