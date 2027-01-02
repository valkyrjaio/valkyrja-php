<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Application\Entry\Amqp;

use JsonException;
use Override;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AbstractConnection;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Queue\Application\Entry\Abstract\PullApp;
use Valkyrja\Queue\Client\Data\Contract\QueueAmqpClientConfigContract;
use Valkyrja\Queue\Client\Manager\Contract\ClientContract;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Queue\Message\Throwable\Exception\QueueMessageInvalidEnvelopeException;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;

use function is_array;
use function is_int;
use function max;
use function sleep;

class AmqpApp extends PullApp
{
    /**
     * The header a quorum queue uses to report how many times it redelivered.
     *
     * @var non-empty-string
     */
    public const string DELIVERY_COUNT_HEADER = 'x-delivery-count';

    /** @var int<0, max> The seconds to wait for a delivery; 0 to poll without blocking */
    protected static int $timeout = 1;

    protected static AMQPChannel|null $channel = null;

    /**
     * The connection this entry opened, if it opened one.
     *
     * A caller that supplies its own channel owns the connection under it, and
     * this entry closes only what it opened itself.
     */
    protected static AbstractConnection|null $connection = null;

    /** @var non-empty-string */
    protected static string $queue = 'queues.default';

    /**
     * The delivery currently in flight, if any.
     *
     * A pull worker handles one job at a time, so a single slot is enough, and
     * it is cleared on settlement so a second settle cannot double-ack.
     */
    protected static AMQPMessage|null $current = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function connect(ApplicationContract $app): void
    {
        $config = $app->getContainer()->getSingleton(QueueAmqpClientConfigContract::class);

        static::$current = null;
        static::$queue   = $config->queueAmqpClientQueue;
        static::$channel = static::getChannel($config);

        $channel = static::getOpenChannel();

        // Declaring is idempotent, so a consumer may start before any producer
        $channel->queue_declare(static::$queue, false, true, false, false);
        // The prefetch governs deliveries pushed to a registered consumer, and
        // this entry fetches one at a time instead, so the broker ignores it
        // here. It is set for the day the entry registers a consumer; what holds
        // one delivery today is the single in-flight slot below.
        $channel->basic_qos(0, 1, false);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function receive(): JobContract|null
    {
        $message = static::getOpenChannel()->basic_get(static::$queue);

        if (! $message instanceof AMQPMessage) {
            static::wait();

            return null;
        }

        $job = static::decode($message);

        if ($job === null) {
            return null;
        }

        static::$current = $message;

        return static::withNormalizedAttempts($job, $message);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function disconnect(): void
    {
        try {
            try {
                // Anything still in flight was not completed, so hand it back
                // rather than letting it wait out the broker's own timeout
                static::releaseCurrent();
            } finally {
                static::$channel?->close();

                // `close()` on a channel sends `channel.close` and leaves the
                // socket open, so a process that runs the loop twice would
                // hold a second broker connection. The connection is what
                // owns the socket, and this closes only the one this entry
                // opened: a caller that handed over a channel still needs the
                // connection under it.
                static::$connection?->close();
            }
        } finally {
            // The state is dropped whatever failed above, because a later run
            // must not settle on a channel this one abandoned
            static::$current    = null;
            static::$channel    = null;
            static::$connection = null;
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function settle(JobContract $job, JobResult $result, ClientContract $client): void
    {
        $message = static::$current;

        if (! $message instanceof AMQPMessage) {
            return;
        }

        static::$current = null;

        if ($result === JobResult::RETRY) {
            // Requeue: the broker redelivers and owns the attempt counting
            $message->nack(true);

            return;
        }

        if ($result->isDeadLettered()) {
            // Do not requeue: the broker routes it to its dead-letter exchange
            $message->nack(false);

            return;
        }

        $message->ack();
    }

    /**
     * Read an envelope off a delivery, or nothing when it cannot be read.
     *
     * A body that is not a readable envelope is rejected without requeue, so the
     * broker's dead-letter policy takes it. Handing it back would give the next
     * worker the same body, and one bad message would stop the queue for good.
     */
    protected static function decode(AMQPMessage $message): JobContract|null
    {
        try {
            return new JobFactory()->fromJson($message->getBody());
        } catch (JsonException|QueueMessageInvalidEnvelopeException) {
            $message->nack(false);

            return null;
        }
    }

    /**
     * Read the delivery count back off the broker and onto the job.
     *
     * A processor-owned adapter never rewrites the envelope, so the `attempts`
     * the producer published never advances on its own. The broker owns the
     * count, and the adapter normalizes it, which is what lets `max_attempts`
     * stop a failing chain.
     *
     * A quorum queue reports the count in `x-delivery-count`, which counts the
     * redeliveries and so is one less than the attempt number. A classic queue
     * reports only the `redelivered` flag, which says that this delivery is not
     * the first without saying which one it is.
     *
     * Warning: a classic queue therefore cannot count past the second attempt.
     * A quorum queue reports every attempt, so set the vhost's
     * `default_queue_type` to `quorum` when the ceiling has to hold: the declare
     * above sends no `x-queue-type`, so a queue the operator declared as quorum
     * answers `PRECONDITION_FAILED` instead. A dead-letter exchange alone does
     * not end a retry chain, because a retry answers with a nack that requeues,
     * and that is not what dead-letters a classic queue.
     */
    protected static function withNormalizedAttempts(JobContract $job, AMQPMessage $message): JobContract
    {
        $count = static::getDeliveryCount($message);

        if ($count === null) {
            return $message->isRedelivered()
                ? $job->withAttempts(max($job->getAttempts(), 2))
                : $job;
        }

        return $job->withAttempts($count + 1);
    }

    /**
     * Read the broker's redelivery count, when the broker keeps one.
     *
     * @return int<0, max>|null
     */
    protected static function getDeliveryCount(AMQPMessage $message): int|null
    {
        if (! $message->has('application_headers')) {
            return null;
        }

        /** @var scalar|object|array<array-key, mixed>|resource|null $headers */
        $headers = $message->get('application_headers');

        $native = $headers instanceof AMQPTable
            ? $headers->getNativeData()
            : $headers;

        if (! is_array($native)) {
            return null;
        }

        /** @var scalar|object|array<array-key, mixed>|resource|null $count */
        $count = $native[self::DELIVERY_COUNT_HEADER] ?? null;

        return is_int($count) && $count >= 0
            ? $count
            : null;
    }

    /**
     * Open the channel the loop consumes from.
     *
     * @codeCoverageIgnore A real AMQP broker is unavailable in a test.
     */
    protected static function getChannel(QueueAmqpClientConfigContract $config): AMQPChannel
    {
        static::$connection = new AMQPStreamConnection(
            $config->queueAmqpClientHost,
            $config->queueAmqpClientPort,
            $config->queueAmqpClientUser,
            $config->queueAmqpClientPassword,
            $config->queueAmqpClientVhost,
        );

        return static::$connection->channel();
    }

    /**
     * Get the channel that connect() opened.
     *
     * @throws QueueServerNotConnectedException
     */
    protected static function getOpenChannel(): AMQPChannel
    {
        return static::$channel
            ?? throw new QueueServerNotConnectedException('The AMQP queue has no channel to consume from.');
    }

    /**
     * Hand any in-flight delivery back to the broker.
     */
    protected static function releaseCurrent(): void
    {
        $message = static::$current;

        if ($message instanceof AMQPMessage) {
            static::$current = null;

            $message->nack(true);
        }
    }

    /**
     * Yield for the configured timeout when nothing was waiting.
     *
     * A polling consumer must yield, or the entry's loop bounds and graceful
     * shutdown would never get a chance to run.
     */
    protected static function wait(): void
    {
        if (static::$timeout > 0) {
            static::pause(static::$timeout);
        }
    }

    /**
     * Yield the process for the given seconds.
     *
     * An irreducible wall-clock call, isolated behind an overridable seam so a
     * test can drive the surrounding branch without waiting it out.
     *
     * @param int<1, max> $seconds The seconds to pause
     *
     * @codeCoverageIgnore
     */
    protected static function pause(int $seconds): void
    {
        sleep($seconds);
    }
}
