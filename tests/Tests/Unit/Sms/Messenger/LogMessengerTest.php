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
use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Sms\Data\Message;
use Valkyrja\Sms\Messenger\Contract\MessengerContract;
use Valkyrja\Sms\Messenger\LogMessenger;
use Valkyrja\Tests\Fixtures\Log\Logger\RecordingPsrLoggerFixture;
use Valkyrja\Tests\Fixtures\Sms\SmsVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class LogMessengerTest extends TestCase
{
    use VectorTrait;

    protected MockObject&LoggerContract $logger;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('sms.messenger.log-messenger.send');
    }

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerContract::class);
    }

    public function testInstanceOfContract(): void
    {
        $this->logger->expects($this->never())->method('info');
        $messenger = new LogMessenger($this->logger);

        self::assertInstanceOf(MessengerContract::class, $messenger);
    }

    public function testSendLogsMessageDetails(): void
    {
        $to   = '+15551234567';
        $from = '+15559876543';
        $text = 'Test message content';

        $message = new Message(
            to: $to,
            from: $from,
            text: $text
        );

        $this->logger
            ->expects($this->exactly(7))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use ($from, $to, $text): void {
                static $callIndex = 0;

                $expectedMessages = [
                    LogMessenger::class . ' Send',
                    'From:',
                    $from,
                    'To:',
                    $to,
                    'Text:',
                    $text,
                ];

                self::assertSame($expectedMessages[$callIndex], $logMessage);
                $callIndex++;
            });

        $messenger = new LogMessenger($this->logger);
        $messenger->send($message);
    }

    public function testSendLogsCorrectOrder(): void
    {
        $message = new Message(
            to: '+15551111111',
            from: '+15552222222',
            text: 'Hello World'
        );

        $loggedMessages = [];

        $this->logger
            ->expects($this->exactly(7))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        $messenger = new LogMessenger($this->logger);
        $messenger->send($message);

        self::assertCount(7, $loggedMessages);
        self::assertStringContainsString('Send', $loggedMessages[0]);
        self::assertSame('From:', $loggedMessages[1]);
        self::assertSame('+15552222222', $loggedMessages[2]);
        self::assertSame('To:', $loggedMessages[3]);
        self::assertSame('+15551111111', $loggedMessages[4]);
        self::assertSame('Text:', $loggedMessages[5]);
        self::assertSame('Hello World', $loggedMessages[6]);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        $this->logger->expects($this->never())->method('info');

        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}, probes: list<string>} $input */
            $logger = new RecordingPsrLoggerFixture();

            new LogMessenger(new PsrLogger($logger))->send(SmsVectorFixture::message($input['message']));

            return $logger->probe($input['probes']);
        });
    }
}
