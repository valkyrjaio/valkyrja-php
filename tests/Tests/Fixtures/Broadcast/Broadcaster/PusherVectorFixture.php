<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Broadcast\Broadcaster;

use Override;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Data\Contract\MessageContract;

use function array_any;
use function array_filter;
use function count;
use function is_string;
use function json_encode;
use function str_contains;

use const JSON_THROW_ON_ERROR;

/**
 * A Pusher client that keeps each trigger call, or that fails on each one.
 */
final class PusherVectorFixture extends Pusher
{
    /** @var list<array{channel: mixed, event: string, payload: string}> */
    private array $triggers = [];

    /**
     * @param 'failing'|'recording' $client The client that a vector input names
     */
    public function __construct(
        private readonly string $client
    ) {
        parent::__construct('test-key', 'test-secret', 'test-id');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function trigger($channels, string $event, $data, array $params = [], bool $already_encoded = false): object
    {
        if ($this->client === 'failing') {
            throw new PusherException('The client failed');
        }

        $this->triggers[] = [
            'channel' => $channels,
            'event'   => $event,
            'payload' => is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR),
        ];

        return (object) [];
    }

    /**
     * Project the recorded calls after a message was sent.
     *
     * @return array{triggers: int, channel: mixed, event: string|null, payloadHoldsMessageText: bool, payloadHoldsDataText: bool}
     */
    public function project(MessageContract $message): array
    {
        $payload = $this->triggers[0]['payload'] ?? '';

        return [
            'triggers'                => count($this->triggers),
            'channel'                 => $this->triggers[0]['channel'] ?? null,
            'event'                   => $this->triggers[0]['event'] ?? null,
            'payloadHoldsMessageText' => str_contains($payload, $message->getMessage()),
            'payloadHoldsDataText'    => array_any(
                array_filter($message->getData(), is_string(...)),
                static fn (string $value): bool => str_contains($payload, $value)
            ),
        ];
    }
}
