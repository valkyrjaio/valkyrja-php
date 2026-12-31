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

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Broadcast\Broadcaster\Contract\BroadcasterContract;
use Valkyrja\Broadcast\Broadcaster\LogBroadcaster;
use Valkyrja\Broadcast\Data\Message;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Tests\Fixtures\Broadcast\BroadcastVectorFixture;
use Valkyrja\Tests\Fixtures\Log\Logger\RecordingPsrLoggerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class LogBroadcasterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('broadcast.broadcaster.log-broadcaster.send');
    }

    public function testInstanceOfContract(): void
    {
        $logger = self::createStub(LoggerContract::class);

        $broadcaster = new LogBroadcaster($logger);

        self::assertInstanceOf(BroadcasterContract::class, $broadcaster);
    }

    /**
     * @throws JsonException
     */
    public function testSendLogsMessage(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        $channel = 'test-channel';
        $event   = 'test-event';
        $message = 'Test message';
        $data    = ['key' => 'value'];

        $broadcastMessage = new Message(
            channel: $channel,
            event: $event,
            message: $message,
            data: $data
        );

        // Expect 9 info log calls
        $logger
            ->expects($this->exactly(9))
            ->method('info');

        $broadcaster = new LogBroadcaster($logger);
        $broadcaster->send($broadcastMessage);
    }

    /**
     * @throws JsonException
     */
    public function testSendLogsMessageWithNullData(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        $channel = 'test-channel';
        $event   = 'test-event';
        $message = 'Test message';

        $broadcastMessage = new Message(
            channel: $channel,
            event: $event,
            message: $message
        );

        // Expect 9 info log calls even with null data
        $logger
            ->expects($this->exactly(9))
            ->method('info');

        $broadcaster = new LogBroadcaster($logger);
        $broadcaster->send($broadcastMessage);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{channel: non-empty-string, event: non-empty-string, message: non-empty-string, data: array<array-key, mixed>}, probes: list<string>} $input */
            $logger = new RecordingPsrLoggerFixture();

            new LogBroadcaster(new PsrLogger($logger))->send(BroadcastVectorFixture::message($input['message']));

            return $logger->probe($input['probes']);
        });
    }
}
