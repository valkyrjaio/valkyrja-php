<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry\PubSub;

use Google\Cloud\Core\Exception\DeadlineExceededException;
use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Core\Exception\ServiceException;
use Google\Cloud\PubSub\Message;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Application\Entry\PubSub\PubSubApp;
use Valkyrja\Queue\Client\Data\QueuePubSubClientConfig;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;
use Valkyrja\Tests\Fixtures\Queue\Application\Entry\PubSub\PubSubAppFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\PubSubSubscriptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PubSubAppTest extends TestCase
{
    /** @var non-empty-string */
    protected const string NAME = 'SendWelcomeEmail';

    protected PubSubSubscriptionFixture $subscription;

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

        $this->subscription = new PubSubSubscriptionFixture();

        PubSubAppFixture::inject($this->subscription, timeoutMs: 250);
    }

    #[Override]
    protected function tearDown(): void
    {
        PubSubAppFixture::reset();

        parent::tearDown();
    }

    public function testTheSubscriptionNameDefaultsToTheTopic(): void
    {
        // A subscription usually carries the name of its topic
        self::assertSame(
            'jobs',
            PubSubAppFixture::readSubscriptionName(new QueuePubSubClientConfig(queuePubSubClientTopic: 'jobs'))
        );
    }

    public function testAnApplicationCanNameTheSubscription(): void
    {
        PubSubAppFixture::nameSubscription('jobs-worker');

        self::assertSame(
            'jobs-worker',
            PubSubAppFixture::readSubscriptionName(new QueuePubSubClientConfig(queuePubSubClientTopic: 'jobs'))
        );
    }

    public function testConnectOpensTheSubscriptionFromTheConfig(): void
    {
        // setUp() already holds one, and an assignment is unobservable while
        // the slot it writes to is still full
        PubSubAppFixture::disconnect();

        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn(new QueuePubSubClientConfig());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        PubSubAppFixture::connect($app);

        // A connect that assigned nothing leaves the entry unconnected, and
        // this read raises rather than answering
        self::assertNull(PubSubAppFixture::receive());
    }

    public function testAnEmptySubscriptionYieldsNothing(): void
    {
        self::assertNull(PubSubAppFixture::receive());
    }

    public function testAPullAsksForOneDeliveryWithinItsDeadline(): void
    {
        PubSubAppFixture::receive();

        self::assertSame(
            [['maxMessages' => 1, 'timeoutMillis' => 250]],
            $this->subscription->pulls
        );
    }

    public function testATransportDeadlineReadsAsNothingArrived(): void
    {
        // The REST transport reports a passed deadline as a cURL timeout
        $this->subscription->failure = new ConnectException(
            'timed out',
            new Request('POST', '/'),
            null,
            ['errno' => PubSubApp::CURL_OPERATION_TIMED_OUT]
        );

        self::assertNull(PubSubAppFixture::receive());
    }

    public function testAConnectionFailureTravelsOn(): void
    {
        // A refused connection, a failed name lookup and a TLS failure all
        // arrive as a ConnectException too. The loop does not back off when a
        // receive gives nothing, so swallowing these would spin the worker.
        $this->subscription->failure = new ConnectException(
            'connection refused',
            new Request('POST', '/'),
            null,
            ['errno' => 7]
        );

        $this->expectException(ConnectException::class);

        PubSubAppFixture::receive();
    }

    public function testATransportFailureWithNoErrorNumberTravelsOn(): void
    {
        $this->subscription->failure = new ConnectException('unknown', new Request('POST', '/'));

        $this->expectException(ConnectException::class);

        PubSubAppFixture::receive();
    }

    public function testAConvertedDeadlineReadsAsNothingArrived(): void
    {
        // The SDK's request handler converts the transport's own throwable
        // into this one, so this is the type the entry can ever see
        $this->subscription->failure = new DeadlineExceededException('deadline exceeded');

        self::assertNull(PubSubAppFixture::receive());
    }

    public function testAnyOtherServiceFailureTravelsOn(): void
    {
        // A real failure must not be mistaken for an empty subscription
        $this->subscription->failure = new ServiceException('permission denied');

        $this->expectException(ServiceException::class);

        PubSubAppFixture::receive();
    }

    public function testAReceivedDeliveryIsReadBackAsAJob(): void
    {
        $this->seed(new JobFactory()->create(self::NAME, ['user_id' => 42]));

        $job = PubSubAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(self::NAME, $job->getName());
        self::assertSame(['user_id' => 42], $job->getPayload()->getAll());
    }

    #[DataProvider('terminalProvider')]
    public function testATerminalOutcomeAcknowledgesTheDelivery(JobResult $result): void
    {
        $this->received();

        PubSubAppFixture::settle(new JobFactory()->create(self::NAME), $result, new InMemoryClient());

        self::assertCount(1, $this->subscription->acknowledged);
        self::assertSame([], $this->subscription->deadlines);
    }

    public function testARetryHoldsTheDeliveryForItsRamp(): void
    {
        $this->received();

        // The default ramp, so the delivery waits rather than coming straight
        // back and burning the next attempt at once
        PubSubAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::RETRY, new InMemoryClient());

        self::assertCount(1, $this->subscription->deadlines);
        self::assertSame(1, $this->subscription->deadlines[0][1]);
        self::assertSame([], $this->subscription->acknowledged);
    }

    public function testARetryWithNoRampComesBackAtOnce(): void
    {
        $this->received();

        // Zero is Pub/Sub's nack: available again, and the attempt count goes up
        PubSubAppFixture::settle(
            new Job(name: self::NAME, retryDelayMs: 0),
            JobResult::RETRY,
            new InMemoryClient()
        );

        self::assertSame(0, $this->subscription->deadlines[0][1]);
    }

    public function testASubSecondRampHoldsForOneSecond(): void
    {
        $this->received();

        PubSubAppFixture::settle(
            new Job(name: self::NAME, retryDelayMs: 500),
            JobResult::RETRY,
            new InMemoryClient()
        );

        self::assertSame(1, $this->subscription->deadlines[0][1]);
    }

    public function testARampLongerThanPubSubAllowsIsClamped(): void
    {
        $this->received();

        PubSubAppFixture::settle(
            new Job(name: self::NAME, retryDelayMs: 9_000_000),
            JobResult::RETRY,
            new InMemoryClient()
        );

        self::assertSame(PubSubApp::MAX_ACK_DEADLINE, $this->subscription->deadlines[0][1]);
    }

    public function testTheDeliveryAttemptBecomesTheJobAttempts(): void
    {
        // A processor-owned adapter never rewrites the envelope, so the count
        // Pub/Sub reports is the only thing that advances the attempt
        $this->subscription->next = [
            new Message(
                ['data' => new JobFactory()->toJson(new JobFactory()->create(self::NAME)), 'messageId' => 'm-1'],
                ['ackId' => 'ack-id-1', 'deliveryAttempt' => 3]
            ),
        ];

        $job = PubSubAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(3, $job->getAttempts());
    }

    public function testAnAbsentDeliveryAttemptKeepsTheEnvelopeCount(): void
    {
        // Pub/Sub reports the count only on a subscription with a dead-letter
        // policy, so without one the envelope's own count stands
        $this->seed(new JobFactory()->create(self::NAME));

        $job = PubSubAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(1, $job->getAttempts());
    }

    public function testAZeroDeliveryAttemptKeepsTheEnvelopeCount(): void
    {
        $this->subscription->next = [
            new Message(
                ['data' => new JobFactory()->toJson(new JobFactory()->create(self::NAME)), 'messageId' => 'm-1'],
                ['ackId' => 'ack-id-1', 'deliveryAttempt' => 0]
            ),
        ];

        $job = PubSubAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(1, $job->getAttempts());
    }

    public function testPullingWithoutAConnectionFails(): void
    {
        PubSubAppFixture::reset();

        $this->expectException(QueueServerNotConnectedException::class);

        PubSubAppFixture::receive();
    }

    public function testAnUnreadableEnvelopeIsAcknowledgedRatherThanRedelivered(): void
    {
        // Nothing settles a body the factory cannot read, so the subscription
        // would hand the same message back on every deadline
        $this->subscription->next = [
            new Message(['data' => '{not json', 'messageId' => 'message-id-1'], ['ackId' => 'ack-id-1']),
        ];

        self::assertNull(PubSubAppFixture::receive());
        self::assertCount(1, $this->subscription->acknowledged);
    }

    public function testADeliveryWithNoBodyIsAcknowledged(): void
    {
        // Pub/Sub accepts a message with attributes and no data, and the factory
        // takes a string under strict types, so this would be a TypeError the
        // decode guard does not hold
        $this->subscription->next = [
            new Message(['messageId' => 'm-1'], ['ackId' => 'ack-id-1']),
        ];

        self::assertNull(PubSubAppFixture::receive());
        self::assertCount(1, $this->subscription->acknowledged);
    }

    public function testAnEnvelopeThatCarriesNoObjectIsAcknowledged(): void
    {
        $this->subscription->next = [
            new Message(['data' => '5', 'messageId' => 'message-id-1'], ['ackId' => 'ack-id-1']),
        ];

        self::assertNull(PubSubAppFixture::receive());
        self::assertCount(1, $this->subscription->acknowledged);
    }

    public function testAnUnreadableEnvelopeLeavesNothingInFlight(): void
    {
        $this->subscription->next = [
            new Message(['data' => '{not json', 'messageId' => 'message-id-1'], ['ackId' => 'ack-id-1']),
        ];

        PubSubAppFixture::receive();
        PubSubAppFixture::disconnect();

        // The acknowledgement already retired it, so a release would answer a
        // delivery that is already gone
        self::assertSame([], $this->subscription->deadlines);
    }

    public function testSettlingWithNothingInFlightDoesNothing(): void
    {
        PubSubAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertSame([], $this->subscription->acknowledged);
        self::assertSame([], $this->subscription->deadlines);
    }

    public function testADeliveryIsSettledOnlyOnce(): void
    {
        $this->received();

        PubSubAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());
        PubSubAppFixture::settle(new JobFactory()->create(self::NAME), JobResult::ACK, new InMemoryClient());

        self::assertCount(1, $this->subscription->acknowledged);
    }

    public function testDisconnectHandsAnInFlightDeliveryBack(): void
    {
        $this->received();

        // A worker shutting down mid-job must not make the subscription wait
        // out the whole acknowledgement deadline
        PubSubAppFixture::disconnect();

        self::assertCount(1, $this->subscription->deadlines);
        self::assertSame(0, $this->subscription->deadlines[0][1]);
    }

    public function testDisconnectSurvivesARefusedRelease(): void
    {
        // A job that outran its deadline lost the lease, so the release is
        // refused. `PullApp::loop()` calls disconnect from a `finally`, so a
        // throw here would replace whatever ended the loop
        $this->received();

        $this->subscription->deadlineFailure = new NotFoundException('the delivery is no longer held');

        PubSubAppFixture::disconnect();

        self::assertCount(1, $this->subscription->deadlines);

        // A subscription left set is one the next run would pull on
        $this->expectException(QueueServerNotConnectedException::class);

        PubSubAppFixture::receive();
    }

    public function testDisconnectSurvivesATransportFailure(): void
    {
        // A reset mid-request is not one of the five errnos Guzzle calls a
        // connection error, so it arrives as a bare transfer failure rather
        // than as anything the SDK converts
        $this->received();

        $this->subscription->deadlineFailure = new RequestException(
            'recv failure',
            new Request('POST', '/')
        );

        PubSubAppFixture::disconnect();

        self::assertCount(1, $this->subscription->deadlines);

        $this->expectException(QueueServerNotConnectedException::class);

        PubSubAppFixture::receive();
    }

    public function testDisconnectWithNothingInFlightHandsBackNothing(): void
    {
        PubSubAppFixture::disconnect();

        self::assertSame([], $this->subscription->deadlines);
    }

    public function testAFirstDeliveryAttemptReplacesTheEnvelopeCount(): void
    {
        // The envelope can carry the count of an earlier chain
        $this->subscription->next = [
            new Message(
                ['data' => new JobFactory()->toJson(new Job(name: self::NAME, attempts: 3)), 'messageId' => 'm-1'],
                ['ackId' => 'ack-id-1', 'deliveryAttempt' => 1]
            ),
        ];

        $job = PubSubAppFixture::receive();

        self::assertNotNull($job);
        self::assertSame(1, $job->getAttempts());
    }

    public function testARampOverAWholeSecondRoundsUp(): void
    {
        $this->received();

        PubSubAppFixture::settle(
            new Job(name: self::NAME, retryDelayMs: 1_200),
            JobResult::RETRY,
            new InMemoryClient()
        );

        self::assertSame(2, $this->subscription->deadlines[0][1]);
    }

    protected function seed(Job $job): void
    {
        $this->subscription->next = [
            new Message([
                'data'      => new JobFactory()->toJson($job),
                'messageId' => 'message-id-1',
            ], ['ackId' => 'ack-id-1']),
        ];
    }

    protected function received(): void
    {
        $this->seed(new JobFactory()->create(self::NAME));

        PubSubAppFixture::receive();
    }
}
