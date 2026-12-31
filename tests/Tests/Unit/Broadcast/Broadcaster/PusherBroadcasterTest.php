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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Pusher\ApiErrorException;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\PusherBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Tests\Fixtures\Broadcast\Broadcaster\PusherVectorFixture;
use Valkyrja\Tests\Fixtures\Broadcast\BroadcastVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PusherBroadcasterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.broadcaster.pusher-broadcaster.send');
    }

    public function testInstanceOfContract(): void
    {
        $pusher = self::createStub(Pusher::class);

        $broadcaster = new PusherBroadcaster($pusher);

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
        $pusher = $this->createMock(Pusher::class);

        $pusher
            ->expects($this->once())
            ->method('trigger')
            ->with('test-channel', 'test-event', $payload, [], true);

        $broadcaster = new PusherBroadcaster($pusher);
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
        $pusher = $this->createMock(Pusher::class);

        $pusher->expects($this->never())->method('trigger');

        $this->expectException(JsonException::class);

        $broadcaster = new PusherBroadcaster($pusher);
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
        $pusher = $this->createMock(Pusher::class);

        $broadcastMessage = new Message(
            channel: 'test-channel',
            event: 'test-event',
            message: 'Test message'
        );

        $pusher
            ->expects($this->once())
            ->method('trigger')
            ->willThrowException(new PusherException('Failed to broadcast'));

        $this->expectException(PusherException::class);
        $this->expectExceptionMessage('Failed to broadcast');

        $broadcaster = new PusherBroadcaster($pusher);
        $broadcaster->send($broadcastMessage);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{client: 'failing'|'recording', message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}} $input */
            $pusher  = new PusherVectorFixture($input['client']);
            $message = BroadcastVectorFixture::message($input['message']);

            new PusherBroadcaster($pusher)->send($message);

            return $pusher->project($message);
        });
    }
}
