<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Broadcast\Broadcaster;

use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use Override;
use Pusher\ApiErrorException;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Data\Contract\MessageContract;

use function json_encode;

use const JSON_THROW_ON_ERROR;

class PusherBroadcaster implements BroadcasterContract
{
    public function __construct(
        protected Pusher $pusher
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     */
    #[Override]
    public function send(MessageContract $message): void
    {
        $this->pusher->trigger(
            $message->getChannel(),
            $message->getEvent(),
            $this->getPayload($message),
            already_encoded: true
        );
    }

    /**
     * Get the JSON text to send for a message.
     *
     * @param MessageContract $message The message
     *
     * @throws JsonException On json encode failure
     *
     * @return non-empty-string
     */
    protected function getPayload(MessageContract $message): string
    {
        return json_encode([
            'message' => $message->getMessage(),
            // An empty array encodes as a list, and a listener reads an object
            'data'    => (object) $message->getData(),
        ], JSON_THROW_ON_ERROR);
    }
}
