<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry\Sqs;

use AsyncAws\Core\Exception\Http\HttpException;
use AsyncAws\Sqs\ValueObject\Message;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Client\Data\QueueSqsClientConfig;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;
use Valkyrja\Support\Time\Microtime;
use Valkyrja\Tests\Fixtures\Queue\Application\Entry\Sqs\SqsAppFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\SqsFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class SqsAppTest extends TestCase
{
    /** @var non-empty-string */
    protected const string NAME = 'SendWelcomeEmail';

    /** @var non-empty-string */
    protected const string QUEUE_URL = 'https://sqs.us-east-1.amazonaws.com/1/default';

    /** @var non-empty-string */
    protected const string HANDLE = 'receipt-handle-1';

    /** The instant every test in this class starts from. */
    protected const float FROZEN_SECONDS = 1768564798.0;

    protected SqsFixture $sqs;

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

        Microtime::freeze(self::FROZEN_SECONDS);

        $this->sqs = new SqsFixture();

        SqsAppFixture::inject($this->sqs, self::QUEUE_URL);
    }

    #[Override]
    protected function tearDown(): void
    {
        SqsAppFixture::reset();

        Microtime::unfreeze();

        parent::tearDown();
    }

    public function testAnEmptyQueueYieldsNothing(): void
    {
        self::assertNull(SqsAppFixture::receive());
    }

    public function testReceiveNamesTheQueueAndOneMessage(): void
    {
        SqsAppFixture::receive();

        $input = $this->sqs->getCalls('receiveMessage')[0];

        self::assertSame(self::QUEUE_URL, $input['QueueUrl']);
        self::assertSame(1, $input['MaxNumberOfMessages']);
        // The queue's own ownership window stands, so the receive names none
        self::assertArrayNotHasKey('VisibilityTimeout', $input);
    }

    public function testReceiveUsesTheQueueUrlTheConfigSupplied(): void
    {
        // The injected url and the config's differ, so the receive can only
        // carry this one if connect read the config
        SqsAppFixture::connect($this->application(new QueueSqsClientConfig(
            queueSqsClientQueueUrl: 'https://sqs.test/000000000000/configured',
        )));

        SqsAppFixture::receive();

        self::assertSame(
            'https://sqs.test/000000000000/configured',
            $this->sqs->getCalls('receiveMessage')[0]['QueueUrl']
        );
    }

    public function testADeleteThatTheEndpointRefusesSurfaces(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        // A refused delete must not pass as a settled job. This does not pin
        // the explicit resolve: an unresolved answer throws from its own
        // destructor, so the resolve buys the call site rather than the throw
        $this->sqs->failEveryAnswer = true;

        $this->expectException(HttpException::class);

        SqsAppFixture::settle($job, JobResult::ACK, new InMemoryClient());
    }

    public function testAVisibilityWindowThatLapsedDoesNotEndTheShutdown(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        self::assertNotNull(SqsAppFixture::receive());

        // A handle whose window ran out answers with an HTTP status rather than
        // a network error, and a shutdown still has to finish
        $this->sqs->failVisibilityHttp = true;

        SqsAppFixture::disconnect();

        self::assertCount(1, $this->sqs->getCalls('changeMessageVisibility'));
    }

    public function testReceiveLongPollsWithTheWaitTheConfigSupplied(): void
    {
        // The wait the entry polls with is the one `connect()` read, so a test
        // that asserts the fixture's own default pins nothing
        SqsAppFixture::connect($this->application(new QueueSqsClientConfig(
            queueSqsClientQueueUrl: self::QUEUE_URL,
            queueSqsClientWaitTimeSeconds: 7,
        )));

        SqsAppFixture::receive();

        self::assertSame(7, $this->sqs->getCalls('receiveMessage')[0]['WaitTimeSeconds']);
    }

    public function testAReceivedDeliveryIsReadBackAsAJob(): void
    {
        $this->seed(new JobFactory()->create(self::NAME, ['user_id' => 42]));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(self::NAME, $job->getName());
        self::assertSame(['user_id' => 42], $job->getPayload()->getAll());
    }

    public function testADeliveryWithNoBodyIsRetired(): void
    {
        // SQS types the body as optional, so a body-less delivery is reachable
        $this->sqs->next = [new Message(['MessageId' => 'id-1', 'ReceiptHandle' => self::HANDLE])];

        self::assertNull(SqsAppFixture::receive());

        // Leaving it in flight would poison every later poll
        $calls = $this->sqs->getCalls('deleteMessage');

        self::assertCount(1, $calls);
        self::assertSame(self::HANDLE, $calls[0]['ReceiptHandle']);
    }

    public function testReceiveAsksForTheReceiveCount(): void
    {
        SqsAppFixture::receive();

        $input = $this->sqs->getCalls('receiveMessage')[0];

        // SQS reports the count only when it is asked for
        self::assertSame(['ApproximateReceiveCount'], $input['MessageSystemAttributeNames']);
    }

    public function testTheReceiveCountBecomesTheAttemptCount(): void
    {
        $this->seed(new JobFactory()->create(self::NAME), ['ApproximateReceiveCount' => '4']);

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);
        // SQS owns the count on a processor-owned path, so max_attempts reads it
        self::assertSame(4, $job->getAttempts());
    }

    public function testTheFirstReceiveIsTheFirstAttempt(): void
    {
        $this->seed(new Job(name: self::NAME, attempts: 3), ['ApproximateReceiveCount' => '1']);

        self::assertSame(1, SqsAppFixture::receive()?->getAttempts());
    }

    public function testAnAbsentReceiveCountLeavesTheEnvelopeAlone(): void
    {
        $this->seed(new Job(name: self::NAME, attempts: 2));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(2, $job->getAttempts());
    }

    public function testANonNumericReceiveCountLeavesTheEnvelopeAlone(): void
    {
        $this->seed(new Job(name: self::NAME, attempts: 3), ['ApproximateReceiveCount' => 'not-a-count']);

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(3, $job->getAttempts());
    }

    public function testADeliveryWithNoReceiptHandleIsSkipped(): void
    {
        // SQS types the receipt handle as optional too. Without one the
        // delivery can be neither deleted nor released, so running it would
        // leave SQS redelivering the same message on every visibility timeout
        $this->sqs->next = [
            new Message([
                'MessageId' => 'id-1',
                'Body'      => new JobFactory()->toJson(new JobFactory()->create(self::NAME)),
            ]),
        ];

        self::assertNull(SqsAppFixture::receive());

        // Nothing is in flight, so a later settle must not touch the queue
        SqsAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertSame([], $this->sqs->getCalls('deleteMessage'));
        self::assertSame([], $this->sqs->getCalls('changeMessageVisibility'));
    }

    #[DataProvider('terminalProvider')]
    public function testATerminalOutcomeDeletesTheDelivery(JobResult $result): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        $job    = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, $result, new InMemoryClient());

        $calls = $this->sqs->getCalls('deleteMessage');

        self::assertCount(1, $calls);
        self::assertSame(self::HANDLE, $calls[0]['ReceiptHandle']);
        self::assertSame([], $this->sqs->getCalls('changeMessageVisibility'));
    }

    public function testARetryHoldsTheDeliveryForItsRamp(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        $job    = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        $calls = $this->sqs->getCalls('changeMessageVisibility');

        self::assertCount(1, $calls);
        self::assertSame(self::HANDLE, $calls[0]['ReceiptHandle']);
        // The job's own ramp, so a retrying job does not burn every attempt back
        // to back. SQS redelivers once the hold lapses and counts the receive.
        self::assertSame(1, $calls[0]['VisibilityTimeout']);
        self::assertSame([], $this->sqs->getCalls('deleteMessage'));
    }

    public function testARetryWithNoRampComesBackAtOnce(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 0));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(0, $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']);
    }

    public function testASubSecondRampHoldsForOneSecond(): void
    {
        // Under a second, so rounding down would leave no hold at all
        $this->seed(new Job(name: self::NAME, retryDelayMs: 500));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(1, $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']);
    }

    public function testARampOverAWholeSecondRoundsUp(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 1200));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(2, $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']);
    }

    public function testARampLongerThanSqsAllowsIsClamped(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 90_000_000));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        // The ceiling is twelve hours from the receive, so a frozen clock leaves
        // the whole of it available
        self::assertSame(
            43_200,
            $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']
        );
    }

    public function testTheCeilingShrinksByTheTimeTheJobAlreadyTook(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 90_000_000));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        // SQS measures the ceiling from the receive, so asking for the whole
        // twelve hours once any of it has passed is rejected
        Microtime::freeze(self::FROZEN_SECONDS + 30.0);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(
            43_200 - 30,
            $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']
        );
    }

    public function testReceivingWithoutAConnectionFails(): void
    {
        SqsAppFixture::reset();

        $this->expectException(QueueServerNotConnectedException::class);

        SqsAppFixture::receive();
    }

    public function testAnUnreadableEnvelopeIsRetiredRatherThanRedelivered(): void
    {
        // Nothing settles a body the factory cannot read, so SQS would hand the
        // same message back on every visibility timeout
        $this->sqs->next = [
            new Message(['MessageId' => 'id-1', 'ReceiptHandle' => self::HANDLE, 'Body' => '{not json']),
        ];

        self::assertNull(SqsAppFixture::receive());

        $calls = $this->sqs->getCalls('deleteMessage');

        self::assertCount(1, $calls);
        self::assertSame(self::HANDLE, $calls[0]['ReceiptHandle']);
    }

    public function testAnEnvelopeThatCarriesNoObjectIsRetired(): void
    {
        $this->sqs->next = [
            new Message(['MessageId' => 'id-1', 'ReceiptHandle' => self::HANDLE, 'Body' => '5']),
        ];

        self::assertNull(SqsAppFixture::receive());
        self::assertCount(1, $this->sqs->getCalls('deleteMessage'));
    }

    public function testAnUnreadableEnvelopeLeavesNothingInFlight(): void
    {
        $this->sqs->next = [
            new Message(['MessageId' => 'id-1', 'ReceiptHandle' => self::HANDLE, 'Body' => '{not json']),
        ];

        SqsAppFixture::receive();
        SqsAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        // The retire already answered it, so a settle would answer it twice
        self::assertCount(1, $this->sqs->getCalls('deleteMessage'));
    }

    public function testSettlingWithNothingInFlightDoesNothing(): void
    {
        SqsAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertSame([], $this->sqs->getCalls('deleteMessage'));
        self::assertSame([], $this->sqs->getCalls('changeMessageVisibility'));
    }

    public function testADeliveryIsSettledOnlyOnce(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        $job    = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::ACK, new InMemoryClient());
        SqsAppFixture::settle($job, JobResult::ACK, new InMemoryClient());

        self::assertCount(1, $this->sqs->getCalls('deleteMessage'));
    }

    public function testDisconnectReleasesAnInFlightDelivery(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        SqsAppFixture::connect($this->application());
        SqsAppFixture::receive();
        SqsAppFixture::disconnect();

        $calls = $this->sqs->getCalls('changeMessageVisibility');

        self::assertCount(1, $calls);
        self::assertSame(0, $calls[0]['VisibilityTimeout']);
    }

    public function testDisconnectSurvivesAReleaseTheEndpointRefuses(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        self::assertNotNull(SqsAppFixture::receive());

        $this->sqs->failVisibility = true;

        // `PullApp::loop()` calls disconnect() from a `finally`, so a throw
        // here would replace whatever ended the loop and skip the teardown
        SqsAppFixture::disconnect();

        $this->expectException(QueueServerNotConnectedException::class);

        SqsAppFixture::receive();
    }

    public function testDisconnectWithNothingInFlightReleasesNothing(): void
    {
        SqsAppFixture::connect($this->application());
        SqsAppFixture::disconnect();

        self::assertSame([], $this->sqs->getCalls('changeMessageVisibility'));
    }

    public function testEverySettlementNamesTheQueue(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));
        $job = SqsAppFixture::receive();
        self::assertNotNull($job);
        SqsAppFixture::settle($job, JobResult::ACK, new InMemoryClient());

        $this->seed(new JobFactory()->create(self::NAME));
        $job = SqsAppFixture::receive();
        self::assertNotNull($job);
        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(self::QUEUE_URL, $this->sqs->getCalls('deleteMessage')[0]['QueueUrl']);
        self::assertSame(self::QUEUE_URL, $this->sqs->getCalls('changeMessageVisibility')[0]['QueueUrl']);
    }

    public function testAnHourlyRampHoldsForThatHour(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 3_600_000));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(3_600, $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']);
    }

    public function testTheCeilingShrinksByAWholeSecondForAPartOfOne(): void
    {
        $this->seed(new Job(name: self::NAME, retryDelayMs: 90_000_000));

        $job = SqsAppFixture::receive();

        self::assertNotNull($job);

        // A ceiling rounded the other way asks for a part of a second too much
        Microtime::freeze(self::FROZEN_SECONDS + 30.25);

        SqsAppFixture::settle($job, JobResult::RETRY, new InMemoryClient());

        self::assertSame(
            43_200 - 31,
            $this->sqs->getCalls('changeMessageVisibility')[0]['VisibilityTimeout']
        );
    }

    /**
     * @param array<string, string> $attributes The system attributes SQS reports
     */
    protected function seed(Job $job, array $attributes = []): void
    {
        $this->sqs->next = [
            new Message([
                'MessageId'     => 'id-1',
                'ReceiptHandle' => self::HANDLE,
                'Body'          => new JobFactory()->toJson($job),
                'Attributes'    => $attributes,
            ]),
        ];
    }

    /**
     * Build an application whose container carries the SQS client config.
     */
    protected function application(QueueSqsClientConfig|null $config = null): ApplicationContract
    {
        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($config ?? new QueueSqsClientConfig());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        return $app;
    }
}
