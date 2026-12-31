<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Broadcast\Broadcaster;

use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\MockObject;
use Pusher\ApiErrorException;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\PusherBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PusherBroadcasterTest extends TestCase
{
    protected MockObject&Pusher $pusher;

    protected function setUp(): void
    {
        $this->pusher = $this->createMock(Pusher::class);
    }

    public function testInstanceOfContract(): void
    {
        $this->pusher->expects($this->never())->method('trigger');
        $broadcaster = new PusherBroadcaster($this->pusher);

        self::assertInstanceOf(BroadcasterContract::class, $broadcaster);
    }

    /**
     * @param array<array-key, mixed> $data The data
     *
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     */
    #[TestWith([[], '{"message":"Test message","data":{}}'])]
    #[TestWith([['key' => 'value'], '{"message":"Test message","data":{"key":"value"}}'])]
    #[TestWith([['key' => [1, 2]], '{"message":"Test message","data":{"key":[1,2]}}'])]
    #[TestWith([['a', 'b'], '{"message":"Test message","data":{"0":"a","1":"b"}}'])]
    public function testSendHoldsTheMessageAndTheData(array $data, string $payload): void
    {
        $this->pusher
            ->expects($this->once())
            ->method('trigger')
            ->with('test-channel', 'test-event', $payload, [], true);

        $broadcaster = new PusherBroadcaster($this->pusher);
        $broadcaster->send(
            new Message(
                channel: 'test-channel',
                event: 'test-event',
                message: 'Test message',
                data: $data
            )
        );
    }

    /**
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     */
    public function testSendThrowsForDataThatJsonCannotHold(): void
    {
        $this->pusher->expects($this->never())->method('trigger');

        $this->expectException(JsonException::class);

        $broadcaster = new PusherBroadcaster($this->pusher);
        $broadcaster->send(
            new Message(
                channel: 'test-channel',
                event: 'test-event',
                message: 'Test message',
                data: ['key' => "\xB1"]
            )
        );
    }

    /**
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     */
    public function testSendThrowsException(): void
    {
        $broadcastMessage = new Message(
            channel: 'test-channel',
            event: 'test-event',
            message: 'Test message'
        );

        $this->pusher
            ->expects($this->once())
            ->method('trigger')
            ->willThrowException(new PusherException('Failed to broadcast'));

        $this->expectException(PusherException::class);
        $this->expectExceptionMessage('Failed to broadcast');

        $broadcaster = new PusherBroadcaster($this->pusher);
        $broadcaster->send($broadcastMessage);
    }
}
