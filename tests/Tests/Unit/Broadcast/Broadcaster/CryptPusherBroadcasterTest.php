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
use PHPUnit\Framework\MockObject\MockObject;
use Pusher\ApiErrorException;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\CryptPusherBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Crypt\Manager\Contract\CryptContract;
use Valkyrja\Crypt\Throwable\Exception\CryptEncryptionFailureException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CryptPusherBroadcasterTest extends TestCase
{
    protected MockObject&Pusher $pusher;

    protected MockObject&CryptContract $crypt;

    protected function setUp(): void
    {
        $this->pusher = $this->createMock(Pusher::class);
        $this->crypt  = $this->createMock(CryptContract::class);
    }

    public function testInstanceOfContract(): void
    {
        $this->pusher->expects($this->never())->method('trigger');
        $this->crypt->expects($this->never())->method('encrypt');
        $broadcaster = new CryptPusherBroadcaster($this->pusher, $this->crypt);

        self::assertInstanceOf(BroadcasterContract::class, $broadcaster);
    }

    /**
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     */
    public function testSendSuccess(): void
    {
        $channel          = 'test-channel';
        $event            = 'test-event';
        $message          = 'Test message';
        $encryptedMessage = 'encrypted-message';

        $broadcastMessage = new Message(
            channel: $channel,
            event: $event,
            message: $message,
            data: ['key' => 'value']
        );

        $this->crypt
            ->expects($this->once())
            ->method('encrypt')
            ->with('{"message":"Test message","data":{"key":"value"}}')
            ->willReturn($encryptedMessage);

        $this->pusher
            ->expects($this->once())
            ->method('trigger')
            ->with($channel, $event, '"encrypted-message"', [], true);

        $broadcaster = new CryptPusherBroadcaster($this->pusher, $this->crypt);
        $broadcaster->send($broadcastMessage);
    }

    /**
     * @throws JsonException
     * @throws GuzzleException
     * @throws ApiErrorException
     * @throws PusherException
     * @throws CryptEncryptionFailureException
     */
    public function testSendThrowsExceptionOnCryptFailure(): void
    {
        $broadcastMessage = new Message(
            channel: 'test-channel',
            event: 'test-event',
            message: 'Test message'
        );

        $this->crypt
            ->expects($this->once())
            ->method('encrypt')
            ->willThrowException(new CryptEncryptionFailureException('Encryption failed'));

        $this->pusher
            ->expects($this->never())
            ->method('trigger');

        $this->expectException(CryptEncryptionFailureException::class);
        $this->expectExceptionMessage('Encryption failed');

        $broadcaster = new CryptPusherBroadcaster($this->pusher, $this->crypt);
        $broadcaster->send($broadcastMessage);
    }
}
