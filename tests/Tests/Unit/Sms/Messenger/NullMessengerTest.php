<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Sms\Messenger;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Sms\Data\Message;
use Valkyrja\Sms\Messenger\Contract\MessengerContract;
use Valkyrja\Sms\Messenger\NullMessenger;
use Valkyrja\Tests\Fixtures\Sms\SmsVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class NullMessengerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('sms.messenger.null-messenger.send');
    }

    public function testInstanceOfContract(): void
    {
        $messenger = new NullMessenger();

        self::assertInstanceOf(MessengerContract::class, $messenger);
    }

    public function testSendDoesNothing(): void
    {
        $messenger = new NullMessenger();
        $message   = new Message(
            to: '+15551234567',
            from: '+15559876543',
            text: 'Test message'
        );

        // Should not throw any exception
        $messenger->send($message);

        self::assertTrue(true);
    }

    public function testSendMultipleMessages(): void
    {
        $messenger = new NullMessenger();

        $message1 = new Message(to: '+15551111111', from: '+15550000000', text: 'Message 1');
        $message2 = new Message(to: '+15552222222', from: '+15550000000', text: 'Message 2');
        $message3 = new Message(to: '+15553333333', from: '+15550000000', text: 'Message 3');

        // All should execute without error
        $messenger->send($message1);
        $messenger->send($message2);
        $messenger->send($message3);

        self::assertTrue(true);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): null {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}} $input */
            new NullMessenger()->send(SmsVectorFixture::message($input['message']));

            return null;
        });
    }
}
