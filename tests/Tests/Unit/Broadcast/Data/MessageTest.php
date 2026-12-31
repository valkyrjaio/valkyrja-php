<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Broadcast\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Broadcast\Data\Contract\MessageContract;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Tests\Fixtures\Broadcast\BroadcastVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MessageTest extends TestCase
{
    use VectorTrait;

    protected string $channel = 'test-channel';
    protected string $event   = 'test-event';
    protected string $message = 'Test message';

    /** @var array<string, mixed> */
    protected array $data = ['key' => 'value'];

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.message.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithChannelVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.message.with-channel');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithDataVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.message.with-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithEventVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.message.with-event');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithMessageVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.data.message.with-message');
    }

    public function testDefaults(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message
        );

        self::assertInstanceOf(MessageContract::class, $message);
        self::assertSame($this->channel, $message->getChannel());
        self::assertSame($this->event, $message->getEvent());
        self::assertSame($this->message, $message->getMessage());
        self::assertEmpty($message->getData());
    }

    public function testWithData(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message,
            data: $this->data
        );

        self::assertSame($this->data, $message->getData());
    }

    public function testChannel(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message
        );

        $newChannel = 'new-channel';
        $newMessage = $message->withChannel($newChannel);

        self::assertNotSame($message, $newMessage);
        self::assertSame($this->channel, $message->getChannel());
        self::assertSame($newChannel, $newMessage->getChannel());
        self::assertSame($this->event, $newMessage->getEvent());
        self::assertSame($this->message, $newMessage->getMessage());
        self::assertEmpty($newMessage->getData());
    }

    public function testEvent(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message
        );

        $newEvent   = 'new-event';
        $newMessage = $message->withEvent($newEvent);

        self::assertNotSame($message, $newMessage);
        self::assertSame($this->event, $message->getEvent());
        self::assertSame($newEvent, $newMessage->getEvent());
        self::assertSame($this->channel, $newMessage->getChannel());
        self::assertSame($this->message, $newMessage->getMessage());
        self::assertEmpty($newMessage->getData());
    }

    public function testMessage(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message
        );

        $newMessageText = 'New message text';
        $newMessage     = $message->withMessage($newMessageText);

        self::assertNotSame($message, $newMessage);
        self::assertSame($this->message, $message->getMessage());
        self::assertSame($newMessageText, $newMessage->getMessage());
        self::assertSame($this->channel, $newMessage->getChannel());
        self::assertSame($this->event, $newMessage->getEvent());
        self::assertEmpty($newMessage->getData());
    }

    public function testData(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message
        );

        $newData    = ['newKey' => 'newValue'];
        $newMessage = $message->withData($newData);

        self::assertNotSame($message, $newMessage);
        self::assertEmpty($message->getData());
        self::assertSame($newData, $newMessage->getData());
        self::assertSame($this->channel, $newMessage->getChannel());
        self::assertSame($this->event, $newMessage->getEvent());
        self::assertSame($this->message, $newMessage->getMessage());
    }

    public function testDataSetToEmpty(): void
    {
        $message = new Message(
            channel: $this->channel,
            event: $this->event,
            message: $this->message,
            data: $this->data
        );

        $newMessage = $message->withData([]);

        self::assertNotSame($message, $newMessage);
        self::assertSame($this->data, $message->getData());
        self::assertEmpty($newMessage->getData());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>} $input */
            return BroadcastVectorFixture::messageData(BroadcastVectorFixture::message($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithChannelVectors')]
    public function testWithChannelVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}, args: array{non-empty-string}} $input */
            return BroadcastVectorFixture::withData(
                BroadcastVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withChannel(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithDataVectors')]
    public function testWithDataVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}, args: array{array<array-key, mixed>}} $input */
            return BroadcastVectorFixture::withData(
                BroadcastVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withData(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithEventVectors')]
    public function testWithEventVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}, args: array{non-empty-string}} $input */
            return BroadcastVectorFixture::withData(
                BroadcastVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withEvent(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithMessageVectors')]
    public function testWithMessageVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}, args: array{non-empty-string}} $input */
            return BroadcastVectorFixture::withData(
                BroadcastVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withMessage(...$input['args'])
            );
        });
    }
}
