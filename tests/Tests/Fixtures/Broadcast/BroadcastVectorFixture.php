<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Broadcast;

use Closure;
use Valkyrja\Broadcast\Data\Contract\MessageContract;
use Valkyrja\Broadcast\Data\Message;

/**
 * Builds and projects the messages of the Broadcast vectors.
 *
 * @phpstan-type MessageInput array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}
 */
final class BroadcastVectorFixture
{
    /**
     * Create the message that a vector input describes.
     *
     * @param MessageInput $input The message input
     */
    public static function message(array $input): Message
    {
        return new Message(...$input);
    }

    /**
     * Project a message to the fields that the vectors compare.
     *
     * @return array{channel: string, event: string, message: string, data: array<array-key, mixed>}
     */
    public static function messageData(MessageContract $message): array
    {
        return [
            'channel' => $message->getChannel(),
            'event'   => $message->getEvent(),
            'message' => $message->getMessage(),
            'data'    => $message->getData(),
        ];
    }

    /**
     * Project the copy that a `with` method returns, and whether the original kept its values.
     *
     * @param Closure(MessageContract): MessageContract $with Calls the `with` method on the message
     *
     * @return array{channel: string, event: string, message: string, data: array<array-key, mixed>, originalUnchanged: bool}
     */
    public static function withData(MessageContract $message, Closure $with): array
    {
        $before = self::messageData($message);
        $copy   = $with($message);

        return [...self::messageData($copy), 'originalUnchanged' => self::messageData($message) === $before];
    }
}
