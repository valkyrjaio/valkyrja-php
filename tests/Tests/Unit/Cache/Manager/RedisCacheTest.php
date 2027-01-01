<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cache\Manager;

use PHPUnit\Framework\MockObject\MockObject;
use Predis\Client;
use Predis\Command\CommandInterface;
use Predis\Connection\NodeConnectionInterface;
use Predis\Connection\Parameters;
use Predis\Response\Status;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Cache\Manager\RedisCache;
use Valkyrja\Cache\Tagger\Contract\TaggerContract;
use Valkyrja\Tests\Fixtures\Vendor\Predis\ClientFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class RedisCacheTest extends TestCase
{
    protected MockObject&Client $client;

    protected RedisCache $cache;

    protected string $prefix = 'test:';

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientFixture::class);
        $this->cache  = new RedisCache($this->client, $this->prefix);
    }

    public function testInstanceOfContract(): void
    {
        $this->client->expects($this->never())->method('exists');
        $this->client->expects($this->never())->method('get');

        self::assertInstanceOf(CacheContract::class, $this->cache);
    }

    public function testHasReturnsTrueWhenKeyExists(): void
    {
        $this->client
            ->expects($this->once())
            ->method('exists')
            ->with($this->prefix . 'my-key')
            ->willReturn(1);

        self::assertTrue($this->cache->has('my-key'));
    }

    public function testHasReturnsFalseWhenKeyDoesNotExist(): void
    {
        $this->client
            ->expects($this->once())
            ->method('exists')
            ->with($this->prefix . 'my-key')
            ->willReturn(0);

        self::assertFalse($this->cache->has('my-key'));
    }

    public function testGetReturnsValueFromRedis(): void
    {
        $this->client
            ->expects($this->once())
            ->method('get')
            ->with($this->prefix . 'my-key')
            ->willReturn('cached-value');

        self::assertSame('cached-value', $this->cache->get('my-key'));
    }

    public function testGetIsEmptyStringWhenKeyNotFound(): void
    {
        $key = 'my-key';

        $this->client
            ->expects($this->once())
            ->method('get')
            ->with($this->prefix . $key)
            ->willReturn(null);

        self::assertSame('', $this->cache->get($key));
    }

    public function testManyReturnsValuesFromRedis(): void
    {
        $this->client
            ->expects($this->once())
            ->method('mget')
            ->with([$this->prefix . 'key1', $this->prefix . 'key2'])
            ->willReturn(['value1', 'value2']);

        self::assertSame(['value1', 'value2'], $this->cache->many('key1', 'key2'));
    }

    public function testPutStoresValueWithExpiry(): void
    {
        $this->client
            ->expects($this->once())
            ->method('setex')
            ->with($this->prefix . 'my-key', 10, 'my-value');

        $this->cache->put('my-key', 'my-value', 10);
    }

    public function testIncrementIncrementsValue(): void
    {
        $this->client
            ->expects($this->once())
            ->method('incrby')
            ->with($this->prefix . 'my-key', 5)
            ->willReturn(6);

        self::assertSame(6, $this->cache->increment('my-key', 5));
    }

    public function testDecrementDecrementsValue(): void
    {
        $this->client
            ->expects($this->once())
            ->method('decrby')
            ->with($this->prefix . 'my-key', 3)
            ->willReturn(2);

        self::assertSame(2, $this->cache->decrement('my-key', 3));
    }

    public function testForeverStoresValueWithoutExpiry(): void
    {
        $this->client
            ->expects($this->once())
            ->method('set')
            ->with($this->prefix . 'my-key', 'my-value');

        $this->cache->forever('my-key', 'my-value');
    }

    public function testForgetDeletesKey(): void
    {
        $this->client
            ->expects($this->once())
            ->method('del')
            ->with([$this->prefix . 'my-key'])
            ->willReturn(1);

        self::assertTrue($this->cache->forget('my-key'));
    }

    public function testForgetReturnsFalseWhenKeyNotDeleted(): void
    {
        $this->client
            ->expects($this->once())
            ->method('del')
            ->with([$this->prefix . 'my-key'])
            ->willReturn(0);

        self::assertFalse($this->cache->forget('my-key'));
    }

    public function testFlushClearsDatabase(): void
    {
        $this->client
            ->expects($this->once())
            ->method('flushdb')
            ->willReturn(true);

        self::assertTrue($this->cache->flush());
    }

    public function testGetPrefixReturnsPrefix(): void
    {
        $this->client->expects($this->never())->method('get');

        self::assertSame($this->prefix, $this->cache->getPrefix());
    }

    public function testGetTaggerReturnsTaggerContract(): void
    {
        $this->client->expects($this->never())->method('get');

        $tagger = $this->cache->getTagger('tag1', 'tag2');

        self::assertInstanceOf(TaggerContract::class, $tagger);
    }

    /**
     * PHP turns an array key of digits into an integer.
     */
    public function testPutManyStoresEachValueInOneTransaction(): void
    {
        $sent = [];

        $connection = self::createStub(NodeConnectionInterface::class);
        $connection->method('isConnected')->willReturn(true);
        $connection->method('getParameters')->willReturn(new Parameters());
        $connection->method('executeCommand')->willReturnCallback(
            static function (CommandInterface $command) use (&$sent): Status|array {
                $sent[] = [$command->getId(), ...$command->getArguments()];

                return match ($command->getId()) {
                    'MULTI' => new Status('OK'),
                    'EXEC'  => [new Status('OK'), new Status('OK')],
                    default => new Status('QUEUED'),
                };
            }
        );

        // A real client, because its transaction calls back with another class than the client
        $cache = new RedisCache(new Client($connection), $this->prefix);

        $this->client->expects($this->never())->method('transaction');

        // PHP turns the key of digits into an integer
        $cache->putMany(['name' => 'first', '42' => 'second'], 10);

        self::assertSame(
            [
                ['MULTI'],
                ['SETEX', $this->prefix . 'name', 10, 'first'],
                ['SETEX', $this->prefix . '42', 10, 'second'],
                ['EXEC'],
            ],
            $sent
        );
    }

    public function testIncrementAndDecrementChangeTheValueByOneByDefault(): void
    {
        $this->client
            ->expects($this->once())
            ->method('incrby')
            ->with($this->prefix . 'my-key', 1)
            ->willReturn(2);
        $this->client
            ->expects($this->once())
            ->method('decrby')
            ->with($this->prefix . 'my-key', 1)
            ->willReturn(1);

        self::assertSame(2, $this->cache->increment('my-key'));
        self::assertSame(1, $this->cache->decrement('my-key'));
    }
}
