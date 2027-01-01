<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\Beanstalkd;

use Override;
use Pheanstalk\Exception\ConnectionException;
use Pheanstalk\Values\Job as BeanstalkdJob;
use Pheanstalk\Values\JobId;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Entry\Beanstalkd\BeanstalkdQueue;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Client\Data\QueueBeanstalkdClientConfig;
use Valkyrja\Queue\Client\Manager\BeanstalkdClient;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;
use Valkyrja\Tests\Fixtures\Application\Entry\BeanstalkdQueueFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\BeanstalkdFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class BeanstalkdQueueTest extends TestCase
{
    /** @var non-empty-string */
    protected const string NAME = 'SendWelcomeEmail';

    /** @var non-empty-string */
    protected const string TUBE = 'valkyrja';

    protected const int JOB_ID = 7;

    protected BeanstalkdFixture $pheanstalk;

    /**
     * @return array<string, array{JobResult}>
     */
    public static function deadLetteredProvider(): array
    {
        return [
            'fail'        => [JobResult::FAIL],
            'dead letter' => [JobResult::DEAD_LETTER],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->pheanstalk = new BeanstalkdFixture();

        BeanstalkdQueueFixture::inject($this->pheanstalk, self::TUBE, timeout: 3);
    }

    #[Override]
    protected function tearDown(): void
    {
        BeanstalkdQueueFixture::reset();

        parent::tearDown();
    }

    public function testConnectWatchesTheConfiguredTube(): void
    {
        BeanstalkdQueueFixture::connect($this->application());

        self::assertSame([[self::TUBE]], $this->pheanstalk->getCalls('watch'));
    }

    public function testConnectReadsTheTubeAndTheTimeoutFromTheConfig(): void
    {
        // The injected tube and timeout differ from the config's, so the watch
        // and the reserve can only carry these if connect read the config
        BeanstalkdQueueFixture::inject($this->pheanstalk, 'stale', timeout: 9);

        BeanstalkdQueueFixture::connect($this->application('configured'));

        BeanstalkdQueueFixture::receive();

        self::assertSame([['configured']], $this->pheanstalk->getCalls('watch'));
        self::assertSame([[1]], $this->pheanstalk->getCalls('reserveWithTimeout'));
    }

    public function testConnectBuildsTheConnectionItThenReservesOn(): void
    {
        // Nothing is injected, so only the assignment in connect() can leave
        // the entry with a connection to reserve on
        BeanstalkdQueueFixture::reset();
        BeanstalkdQueueFixture::offer($this->pheanstalk);

        BeanstalkdQueueFixture::connect($this->application());

        self::assertSame([[self::TUBE]], $this->pheanstalk->getCalls('watch'));
    }

    public function testASettlementWhoseReservationLapsedDoesNotEndTheLoop(): void
    {
        $this->reserved();

        // The time-to-release ran out mid-job, so beanstalkd gave the job to
        // another worker and refuses every settlement on this reservation
        $this->pheanstalk->throwNotFound = true;

        BeanstalkdQueueFixture::settle(
            new JobFactory()->create(self::NAME),
            JobResult::ACK,
            new InMemoryClient(),
        );

        // The settlement was attempted and refused, and nothing escaped: the
        // stage that reports the outcome still runs
        self::assertSame([[(string) self::JOB_ID]], $this->pheanstalk->getCalls('delete'));
    }

    public function testADisconnectWhoseReleaseIsRefusedStillTearsDown(): void
    {
        $this->reserved();

        $this->pheanstalk->throwNotFound = true;

        BeanstalkdQueueFixture::disconnect();

        // A connection left behind would be reserved on by the next run
        $this->expectException(QueueServerNotConnectedException::class);

        BeanstalkdQueueFixture::receive();
    }

    public function testDisconnectWithNoConnectionOpenedIsHarmless(): void
    {
        BeanstalkdQueueFixture::reset();

        // A connect that failed before it opened anything still reaches the
        // loop's finally, so the teardown has to tolerate no connection
        BeanstalkdQueueFixture::disconnect();

        self::assertSame([], $this->pheanstalk->getCalls('disconnect'));
    }

    public function testDisconnectDropsTheConnectionItHeld(): void
    {
        BeanstalkdQueueFixture::connect($this->application());

        BeanstalkdQueueFixture::disconnect();

        // A connection left behind would be reserved on by the next run of the
        // loop, on a socket this one already closed
        $this->expectException(QueueServerNotConnectedException::class);

        BeanstalkdQueueFixture::receive();
    }

    public function testConnectStopsWatchingTheDefaultTube(): void
    {
        // A fresh connection watches `default` already, so without the ignore a
        // reserve could take a job that another producer put on `default`
        BeanstalkdQueueFixture::connect($this->application());

        self::assertSame([['default']], $this->pheanstalk->getCalls('ignore'));
    }

    public function testConnectKeepsTheDefaultTubeWhenItIsTheConfiguredOne(): void
    {
        BeanstalkdQueueFixture::inject($this->pheanstalk, BeanstalkdQueue::DEFAULT_TUBE, timeout: 3);
        BeanstalkdQueueFixture::connect($this->application(BeanstalkdQueue::DEFAULT_TUBE));

        // Ignoring the only watched tube would leave the connection watching none
        self::assertSame([], $this->pheanstalk->getCalls('ignore'));
    }

    public function testReservingWithoutAConnectionFails(): void
    {
        BeanstalkdQueueFixture::reset();

        $this->expectException(QueueServerNotConnectedException::class);

        BeanstalkdQueueFixture::receive();
    }

    public function testAnEmptyTubeYieldsNothing(): void
    {
        self::assertNull(BeanstalkdQueueFixture::receive());
    }

    public function testReserveBlocksForTheConfiguredTimeout(): void
    {
        BeanstalkdQueueFixture::receive();

        self::assertSame([[3]], $this->pheanstalk->getCalls('reserveWithTimeout'));
    }

    public function testAReservedJobIsReadBackAsAJob(): void
    {
        $this->seed(new JobFactory()->create(self::NAME, ['user_id' => 42]));

        $job = BeanstalkdQueueFixture::receive();

        self::assertNotNull($job);
        self::assertSame(self::NAME, $job->getName());
        self::assertSame(['user_id' => 42], $job->getPayload()->getAll());
    }

    public function testAnAcknowledgedJobIsDeleted(): void
    {
        $this->reserved();

        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertSame([[(string) self::JOB_ID]], $this->pheanstalk->getCalls('delete'));
        self::assertSame([], $this->pheanstalk->getCalls('release'));
        self::assertSame([], $this->pheanstalk->getCalls('bury'));
    }

    public function testARetryReleasesTheJobBackOntoTheTube(): void
    {
        $this->reserved();

        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), JobResult::RETRY, new InMemoryClient());

        $calls = $this->pheanstalk->getCalls('release');

        self::assertCount(1, $calls);
        self::assertSame((string) self::JOB_ID, $calls[0][0]);
        self::assertSame([], $this->pheanstalk->getCalls('delete'));
    }

    public function testAReleaseCarriesThePriorityAndTheHold(): void
    {
        $this->reserved();

        // A release assigns both rather than keeping the job's own, and a
        // sub-second hold rounds up rather than down to no hold at all
        BeanstalkdQueueFixture::settle(
            new Job(name: self::NAME, priority: 24, retryDelayMs: 1500),
            JobResult::RETRY,
            new InMemoryClient()
        );

        $calls = $this->pheanstalk->getCalls('release');

        self::assertCount(1, $calls);
        self::assertSame(BeanstalkdClient::LOWEST_PRIORITY - 24, $calls[0][1]);
        self::assertSame(2, $calls[0][2]);
    }

    public function testAReleaseWithNoHoldIsImmediate(): void
    {
        $this->reserved();

        BeanstalkdQueueFixture::settle(
            new Job(name: self::NAME, retryDelayMs: 0),
            JobResult::RETRY,
            new InMemoryClient()
        );

        self::assertSame(0, $this->pheanstalk->getCalls('release')[0][2]);
    }

    #[DataProvider('deadLetteredProvider')]
    public function testADeadLetteredJobIsBuriedRatherThanDeleted(JobResult $result): void
    {
        // A buried job stays for inspection and can be kicked back on
        $this->reserved();

        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), $result, new InMemoryClient());

        self::assertSame([[(string) self::JOB_ID, 1024]], $this->pheanstalk->getCalls('bury'));
        self::assertSame([], $this->pheanstalk->getCalls('delete'));
    }

    public function testSettlingWithNothingReservedDoesNothing(): void
    {
        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertSame([], $this->pheanstalk->getCalls('delete'));
        self::assertSame([], $this->pheanstalk->getCalls('release'));
        self::assertSame([], $this->pheanstalk->getCalls('bury'));
    }

    public function testAJobIsSettledOnlyOnce(): void
    {
        $this->reserved();

        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());
        BeanstalkdQueueFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertCount(1, $this->pheanstalk->getCalls('delete'));
    }

    public function testDisconnectReleasesAReservedJob(): void
    {
        $this->reserved();

        // A worker shutting down mid-job must not make the tube wait out the
        // whole time-to-release before another worker can take it
        BeanstalkdQueueFixture::disconnect();

        self::assertCount(1, $this->pheanstalk->getCalls('release'));
        self::assertTrue($this->pheanstalk->disconnected);
    }

    public function testDisconnectKeepsTheServerPriorityOnTheReleasedJob(): void
    {
        // A release assigns a priority rather than keeping the job's own, so the
        // default would demote every mid-job shutdown to the least urgent
        $this->pheanstalk->priority = 7;

        $this->reserved();

        BeanstalkdQueueFixture::disconnect();

        $calls = $this->pheanstalk->getCalls('release');

        self::assertSame(7, $calls[0][1]);
        self::assertSame(0, $calls[0][2]);
    }

    public function testAnUnreadableEnvelopeIsBuriedRatherThanReserved(): void
    {
        // Nothing settles a body the factory cannot read, so the reserve would
        // return the same bytes forever. beanstalkd has no redrive policy.
        $this->pheanstalk->next = new BeanstalkdJob(new JobId(self::JOB_ID), '{not json');

        self::assertNull(BeanstalkdQueueFixture::receive());
        self::assertSame([[(string) self::JOB_ID, 1024]], $this->pheanstalk->getCalls('bury'));
    }

    public function testAnEnvelopeThatCarriesNoObjectIsBuried(): void
    {
        $this->pheanstalk->next = new BeanstalkdJob(new JobId(self::JOB_ID), '5');

        self::assertNull(BeanstalkdQueueFixture::receive());
        self::assertCount(1, $this->pheanstalk->getCalls('bury'));
    }

    public function testAnUnreadableEnvelopeIsNotReleasedOnDisconnect(): void
    {
        $this->pheanstalk->next = new BeanstalkdJob(new JobId(self::JOB_ID), '{not json');

        BeanstalkdQueueFixture::receive();
        BeanstalkdQueueFixture::disconnect();

        // The bury already answered it, so a release would answer it twice
        self::assertSame([], $this->pheanstalk->getCalls('release'));
    }

    public function testTheReserveCountBecomesTheJobAttempts(): void
    {
        // A processor-owned adapter never rewrites the envelope, so the server's
        // reserve count is the only thing that advances the attempt
        $this->pheanstalk->reserves = 3;

        $this->seed(new JobFactory()->create(self::NAME));

        $job = BeanstalkdQueueFixture::receive();

        self::assertNotNull($job);
        self::assertSame(3, $job->getAttempts());
    }

    public function testAZeroReserveCountStillCountsAsOneAttempt(): void
    {
        $this->pheanstalk->reserves = 0;

        $this->seed(new JobFactory()->create(self::NAME));

        $job = BeanstalkdQueueFixture::receive();

        self::assertNotNull($job);
        self::assertSame(1, $job->getAttempts());
    }

    public function testADeadLetteredJobKeepsTheProducerPriorityWhenBuried(): void
    {
        // A buried job can be kicked back onto the tube, so it must not lose the
        // priority the producer asked for
        $this->reserved();

        BeanstalkdQueueFixture::settle(
            new Job(name: self::NAME, priority: 24),
            JobResult::DEAD_LETTER,
            new InMemoryClient()
        );

        self::assertSame(
            [[(string) self::JOB_ID, BeanstalkdClient::LOWEST_PRIORITY - 24]],
            $this->pheanstalk->getCalls('bury')
        );
    }

    public function testDisconnectWithNothingReservedReleasesNothing(): void
    {
        BeanstalkdQueueFixture::disconnect();

        self::assertSame([], $this->pheanstalk->getCalls('release'));
        self::assertTrue($this->pheanstalk->disconnected);
    }

    public function testDisconnectClosesTheConnectionEvenWhenTheReleaseFails(): void
    {
        $this->reserved();

        $this->pheanstalk->releaseFailure = new ConnectionException(0, 'The connection is gone');

        try {
            BeanstalkdQueueFixture::disconnect();

            self::fail('Expected the release failure to reach the caller');
        } catch (ConnectionException) {
            self::assertTrue($this->pheanstalk->disconnected);
        }

        // A connection left behind would be reserved on by the next run
        $this->expectException(QueueServerNotConnectedException::class);

        BeanstalkdQueueFixture::receive();
    }

    protected function seed(Job $job): void
    {
        $this->pheanstalk->next = new BeanstalkdJob(new JobId(self::JOB_ID), new JobFactory()->toJson($job));
    }

    protected function reserved(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        BeanstalkdQueueFixture::receive();
    }

    /**
     * Build an application whose container carries the beanstalkd client config.
     *
     * @param non-empty-string $tube The tube the worker consumes from
     */
    protected function application(string $tube = self::TUBE): ApplicationContract
    {
        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn(new QueueBeanstalkdClientConfig(queueBeanstalkdClientTube: $tube));

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        return $app;
    }
}
