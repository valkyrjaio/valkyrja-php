<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry\Redis;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Application\Entry\Redis\RedisApp;
use Valkyrja\Queue\Client\Data\QueueRedisClientConfig;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Client\Manager\RedisClient;
use Valkyrja\Queue\Message\Constant\EnvelopeField;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;
use Valkyrja\Support\Time\Microtime;
use Valkyrja\Tests\Fixtures\Queue\Application\Entry\Redis\RedisAppFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\RedisFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function json_encode;

final class RedisAppTest extends TestCase
{
    /** @var non-empty-string */
    protected const string QUEUE = 'queues:default';

    /** The in-flight key of the default worker slot. */
    protected const string IN_FLIGHT = self::QUEUE . RedisApp::IN_FLIGHT_SUFFIX . ':default';

    protected RedisFixture $redis;

    /**
     * @return array<string, array{JobResult}>
     */
    public static function terminalProvider(): array
    {
        return [
            'ack'         => [JobResult::ACK],
            'fail'        => [JobResult::FAIL],
            'dead letter' => [JobResult::DEAD_LETTER],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Microtime::freeze(1768564798.0);

        $this->redis = new RedisFixture();

        RedisAppFixture::inject($this->redis, self::QUEUE);
    }

    #[Override]
    protected function tearDown(): void
    {
        RedisAppFixture::reset();

        Microtime::unfreeze();

        parent::tearDown();
    }

    public function testConnectReadsTheConfigAndConnects(): void
    {
        RedisAppFixture::reset();
        RedisAppFixture::inject($this->redis, 'queues:injected');

        RedisAppFixture::connect($this->application());

        self::assertTrue($this->redis->connected);
    }

    public function testDisconnectClosesTheConnection(): void
    {
        RedisAppFixture::connect($this->application());
        RedisAppFixture::disconnect();

        self::assertFalse($this->redis->connected);
    }

    public function testPollingWithoutAConnectionFails(): void
    {
        RedisAppFixture::reset();

        $this->expectException(QueueServerNotConnectedException::class);

        RedisAppFixture::receive();
    }

    public function testReceiveReturnsNullOnATimeout(): void
    {
        // A blocking move that timed out returns nothing, which is what lets
        // the entry's loop come back and check its bounds
        self::assertNull(RedisAppFixture::receive());
    }

    public function testReceiveReturnsNullForANonStringValue(): void
    {
        $this->redis->returns['blmove'] = 42;

        self::assertNull(RedisAppFixture::receive());
    }

    public function testReceiveMovesTheEnvelopeOntoTheInFlightList(): void
    {
        RedisAppFixture::inject($this->redis, 'queues:emails', 5);

        RedisAppFixture::receive();

        // Taking the envelope off the ready list and putting it on the
        // in-flight list is one step, so a crash cannot lose it
        self::assertSame(
            [['queues:emails', 'queues:emails' . RedisApp::IN_FLIGHT_SUFFIX . ':default', 'LEFT', 'RIGHT', 5]],
            $this->redis->getCalls('blmove')
        );
    }

    public function testReceiveParksABodyThatIsNotJson(): void
    {
        $this->redis->returns['blmove'] = 'not json at all';

        self::assertNull(RedisAppFixture::receive());

        // A discard would retire the message while the worker kept reporting
        // healthy, so the envelope leaves a record instead
        self::assertSame(
            [[self::QUEUE . RedisApp::UNREADABLE_SUFFIX, ['not json at all']]],
            $this->redis->getCalls('rpush')
        );
        self::assertSame(
            [[self::IN_FLIGHT, 1, 'not json at all']],
            $this->redis->getCalls('lrem')
        );
    }

    public function testReceiveParksAnEnvelopeWithoutAName(): void
    {
        $envelope = (string) json_encode(['attempts' => 2]);

        $this->redis->returns['blmove'] = $envelope;

        self::assertNull(RedisAppFixture::receive());
        self::assertSame(
            [[self::QUEUE . RedisApp::UNREADABLE_SUFFIX, [$envelope]]],
            $this->redis->getCalls('rpush')
        );
    }

    public function testReceiveDecodesTheEnvelope(): void
    {
        $this->redis->returns['blmove'] = (string) json_encode(
            [EnvelopeField::NAME => 'SendWelcomeEmail', EnvelopeField::ATTEMPTS => 3]
        );

        $job = RedisAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame('SendWelcomeEmail', $job->getName());
        self::assertSame(3, $job->getAttempts());
        // A readable envelope stays on the in-flight list until it settles
        self::assertSame([], $this->redis->getCalls('lrem'));
    }

    public function testReceivePromotesDueDelayedJobsInOneAtomicStep(): void
    {
        RedisAppFixture::receive();

        // One script, so a worker that dies mid-promotion cannot leave a job on
        // neither key, and the limit stops a backlog stalling the poll
        self::assertSame(
            [[
                <<<'LUA'
                    local due = redis.call('ZRANGEBYSCORE', KEYS[1], '-inf', ARGV[1], 'LIMIT', 0, ARGV[2])

                    for index = 1, #due do
                        if redis.call('ZREM', KEYS[1], due[index]) == 1 then
                            local envelope = string.match(due[index], ARGV[3]) or due[index]

                            redis.call('RPUSH', KEYS[2], envelope)
                        end
                    end

                    return #due
                    LUA,
                2,
                self::QUEUE . RedisClient::DELAYED_SUFFIX,
                self::QUEUE,
                '1768564798000',
                '100',
                // A token is a run of the VLID alphabet, so an envelope's
                // leading brace cannot start one. Spelled out rather than
                // rebuilt, which would move both sides together.
                '^[0123456789ABCDEFGHJKMNPQRSTVWXYZabcdefghjkmnpqrstvwxyz]+|(.*)$',
            ]],
            $this->redis->getCalls('eval')
        );
    }

    public function testNowFloorsAtZero(): void
    {
        Microtime::freeze(-1.0);

        RedisAppFixture::receive();

        self::assertSame('0', $this->redis->getCalls('eval')[0][4]);
    }

    public function testARetryIsPublishedAgainBecauseRedisOwnsNoRetryLoop(): void
    {
        $client   = new InMemoryClient();
        $envelope = (string) json_encode([EnvelopeField::NAME => 'SendWelcomeEmail']);

        RedisAppFixture::holding($envelope);
        RedisAppFixture::settle(new Job(name: 'SendWelcomeEmail', attempts: 1), JobResult::RETRY, $client);

        self::assertCount(1, $client->getPushed());
        self::assertSame(2, $client->getPushed()[0]->getAttempts());
        // The re-queue lands before the in-flight copy goes, so a crash between
        // them leaves a duplicate delivery rather than no delivery at all
        self::assertSame(
            [[self::IN_FLIGHT, 1, $envelope]],
            $this->redis->getCalls('lrem')
        );
    }

    #[DataProvider('terminalProvider')]
    public function testATerminalOutcomeDropsTheInFlightCopy(JobResult $result): void
    {
        $client   = new InMemoryClient();
        $envelope = (string) json_encode([EnvelopeField::NAME => 'SendWelcomeEmail']);

        RedisAppFixture::holding($envelope);
        RedisAppFixture::settle(new Job(name: 'SendWelcomeEmail'), $result, $client);

        self::assertSame([], $client->getPushed());
        self::assertSame(
            [[self::IN_FLIGHT, 1, $envelope]],
            $this->redis->getCalls('lrem')
        );
    }

    public function testSettlingWithNothingInFlightTouchesNoKey(): void
    {
        // A settle the entry did not receive for, such as a job the loop never
        // took off a list, has no in-flight copy to drop
        RedisAppFixture::settle(new Job(name: 'SendWelcomeEmail'), JobResult::ACK, new InMemoryClient());

        self::assertSame([], $this->redis->getCalls('lrem'));
    }

    public function testSettlingTwiceDropsTheInFlightCopyOnce(): void
    {
        $client = new InMemoryClient();

        RedisAppFixture::holding('{"name":"SendWelcomeEmail"}');
        RedisAppFixture::settle(new Job(name: 'SendWelcomeEmail'), JobResult::ACK, $client);
        RedisAppFixture::settle(new Job(name: 'SendWelcomeEmail'), JobResult::ACK, $client);

        self::assertCount(1, $this->redis->getCalls('lrem'));
    }

    public function testDisconnectReturnsHeldEnvelopesToTheReadyList(): void
    {
        RedisAppFixture::connect($this->application());
        $this->redis->calls = [];

        RedisAppFixture::disconnect();

        // A graceful stop hands the slot's work back rather than leaving it for
        // the next start of this slot
        self::assertSame(
            [[RedisAppFixture::reclaimScript(), 2, self::IN_FLIGHT, self::QUEUE, '1000']],
            $this->redis->getCalls('eval')
        );
        self::assertFalse($this->redis->connected);
    }

    public function testConnectReclaimsTheSlotsOwnHeldEnvelopes(): void
    {
        RedisAppFixture::reset();
        RedisAppFixture::inject($this->redis, self::QUEUE);

        // A slot the config names, not the default, so a hardcoded name fails
        RedisAppFixture::connect($this->application(new QueueRedisClientConfig(
            queueRedisClientQueue: self::QUEUE,
            queueRedisClientWorkerName: 'worker.2',
        )));

        // The reclaim names this slot's key alone, so it cannot take an
        // envelope a live worker on another slot is running
        self::assertSame(
            [[
                RedisAppFixture::reclaimScript(),
                2,
                self::QUEUE . RedisApp::IN_FLIGHT_SUFFIX . ':worker.2',
                self::QUEUE,
                '1000',
            ]],
            $this->redis->getCalls('eval')
        );
    }

    public function testConnectPrefixesEveryKeyItBuilds(): void
    {
        RedisAppFixture::reset();
        RedisAppFixture::inject($this->redis, self::QUEUE);

        RedisAppFixture::connect($this->application(new QueueRedisClientConfig(
            queueRedisClientPrefix: 'app:',
            queueRedisClientQueue: self::QUEUE,
            queueRedisClientWorkerName: 'worker.2',
        )));

        // The prefix namespaces the application on a redis it may share, so it
        // has to reach the ready list and the in-flight list alike
        self::assertSame(
            [[
                RedisAppFixture::reclaimScript(),
                2,
                'app:' . self::QUEUE . RedisApp::IN_FLIGHT_SUFFIX . ':worker.2',
                'app:' . self::QUEUE,
                '1000',
            ]],
            $this->redis->getCalls('eval')
        );
    }

    public function testEachWorkerSlotHoldsItsDeliveryOnItsOwnKey(): void
    {
        RedisAppFixture::inject($this->redis, self::QUEUE, 1, 'worker.7');

        RedisAppFixture::receive();

        self::assertSame(
            [[self::QUEUE, self::QUEUE . RedisApp::IN_FLIGHT_SUFFIX . ':worker.7', 'LEFT', 'RIGHT', 1]],
            $this->redis->getCalls('blmove')
        );
    }

    protected function application(QueueRedisClientConfig|null $config = null): ApplicationContract
    {
        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($config ?? new QueueRedisClientConfig());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        return $app;
    }
}
