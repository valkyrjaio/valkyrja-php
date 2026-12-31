<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Sms;

use Closure;
use Valkyrja\Sms\Data\Contract\MessageContract;
use Valkyrja\Sms\Data\Message;

/**
 * Builds and projects the messages of the Sms vectors.
 */
final class SmsVectorFixture
{
    /**
     * Create the message that a vector input describes.
     *
     * @param array{to: string, from: string, text: string, isUnicode: bool} $input The message input
     */
    public static function message(array $input): Message
    {
        return new Message(...$input);
    }

    /**
     * Project a message to the fields that the vectors compare.
     *
     * @return array{to: string, from: string, text: string, isUnicode: bool}
     */
    public static function messageData(MessageContract $message): array
    {
        return [
            'to'        => $message->getTo(),
            'from'      => $message->getFrom(),
            'text'      => $message->getText(),
            'isUnicode' => $message->isUnicode(),
        ];
    }

    /**
     * Project the copy that a `with` method returns, and whether the original kept its values.
     *
     * @param Closure(MessageContract): MessageContract $with Calls the `with` method on the message
     *
     * @return array{to: string, from: string, text: string, isUnicode: bool, originalUnchanged: bool}
     */
    public static function withData(MessageContract $message, Closure $with): array
    {
        $before = self::messageData($message);
        $copy   = $with($message);

        return [...self::messageData($copy), 'originalUnchanged' => self::messageData($message) === $before];
    }
}
