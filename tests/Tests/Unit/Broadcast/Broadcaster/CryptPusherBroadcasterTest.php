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
use Pusher\ApiErrorException;
use Pusher\Pusher;
use Pusher\PusherException;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\CryptPusherBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Crypt\Manager\Contract\CryptContract;
use Valkyrja\Crypt\Manager\SodiumCrypt;
use Valkyrja\Crypt\Throwable\Exception\CryptEncryptionFailureException;
use Valkyrja\Tests\Fixtures\Broadcast\Broadcaster\PusherVectorFixture;
use Valkyrja\Tests\Fixtures\Broadcast\BroadcastVectorFixture;
use Valkyrja\Tests\Fixtures\Crypt\Manager\ThrowingCryptFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function bin2hex;
use function random_bytes;

final class CryptPusherBroadcasterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.broadcaster.crypt-pusher-broadcaster.send');
    }

    public function testInstanceOfContract(): void
    {
        $pusher = self::createStub(Pusher::class);
        $crypt  = self::createStub(CryptContract::class);

        $broadcaster = new CryptPusherBroadcaster($pusher, $crypt);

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
        $pusher = $this->createMock(Pusher::class);
        $crypt  = $this->createMock(CryptContract::class);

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

        $crypt
            ->expects($this->once())
            ->method('encrypt')
            ->with('{"message":"Test message","data":{"key":"value"}}')
            ->willReturn($encryptedMessage);

        $pusher
            ->expects($this->once())
            ->method('trigger')
            ->with($channel, $event, '"encrypted-message"', [], true);

        $broadcaster = new CryptPusherBroadcaster($pusher, $crypt);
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
        $pusher = $this->createMock(Pusher::class);
        $crypt  = $this->createMock(CryptContract::class);

        $broadcastMessage = new Message(
            channel: 'test-channel',
            event: 'test-event',
            message: 'Test message'
        );

        $crypt
            ->expects($this->once())
            ->method('encrypt')
            ->willThrowException(new CryptEncryptionFailureException('Encryption failed'));

        $pusher
            ->expects($this->never())
            ->method('trigger');

        $this->expectException(CryptEncryptionFailureException::class);
        $this->expectExceptionMessage('Encryption failed');

        $broadcaster = new CryptPusherBroadcaster($pusher, $crypt);
        $broadcaster->send($broadcastMessage);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{client: 'recording', crypt: 'failing'|'working', message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}} $input */
            $pusher  = new PusherVectorFixture($input['client']);
            $message = BroadcastVectorFixture::message($input['message']);
            $crypt   = match ($input['crypt']) {
                'failing' => new ThrowingCryptFixture(),
                'working' => new SodiumCrypt(bin2hex(random_bytes(32))),
            };

            new CryptPusherBroadcaster($pusher, $crypt)->send($message);

            return $pusher->project($message);
        });
    }
}
