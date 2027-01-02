<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Queue\Application\Entry\Amqp;

use Override;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AbstractConnection;
use Valkyrja\Queue\Application\Entry\Amqp\AmqpApp;
use Valkyrja\Queue\Client\Data\Contract\QueueAmqpClientConfigContract;

/**
 * An AMQP queue entry that consumes an injected channel and never sleeps.
 *
 * The poll yield is an irreducible wall-clock call, so it is driven through an
 * overridable seam rather than making the suite wait it out.
 */
final class AmqpAppFixture extends AmqpApp
{
    /** @var list<int<1, max>> The seconds each pause was asked to yield for */
    public static array $pauses = [];

    private static AMQPChannel|null $injected = null;

    /**
     * Point the entry at a channel, as though connect() had opened it.
     *
     * @param non-empty-string $queue   The queue jobs are consumed from
     * @param int<0, max>      $timeout The seconds to wait for a delivery
     */
    public static function inject(AMQPChannel $channel, string $queue = 'queues.default', int $timeout = 0): void
    {
        self::$injected  = $channel;
        self::$channel   = $channel;
        self::$queue     = $queue;
        self::$timeout   = $timeout;
        self::$pauses    = [];
    }

    /**
     * Pretend connect() opened this connection itself.
     */
    public static function opened(AbstractConnection $connection): void
    {
        self::$connection = $connection;
    }

    /**
     * Drop the channel and the overrides, so no test leaks into the next.
     */
    public static function reset(): void
    {
        self::$injected   = null;
        self::$channel    = null;
        self::$connection = null;
        self::$current    = null;
        self::$queue      = 'queues.default';
        self::$timeout    = 1;
        self::$pauses     = [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function getChannel(QueueAmqpClientConfigContract $config): AMQPChannel
    {
        return self::$injected ?? parent::getChannel($config);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function pause(int $seconds): void
    {
        self::$pauses[] = $seconds;
    }
}
