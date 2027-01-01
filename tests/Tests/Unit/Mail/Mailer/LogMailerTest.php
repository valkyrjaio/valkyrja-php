<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Mail\Mailer;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Log\Logger\PsrLogger;
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Message;
use Valkyrja\Mail\Data\Recipient;
use Valkyrja\Mail\Mailer\Contract\MailerContract;
use Valkyrja\Mail\Mailer\LogMailer;
use Valkyrja\Tests\Fixtures\Log\Logger\RecordingPsrLoggerFixture;
use Valkyrja\Tests\Fixtures\Mail\MailVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_slice;

/**
 * @phpstan-import-type MessageInput from MailVectorFixture
 */
final class LogMailerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('mail.mailer.log-mailer.send');
    }

    public function testInstanceOfContract(): void
    {
        $logger = self::createStub(LoggerContract::class);

        $mailer = new LogMailer($logger);

        self::assertInstanceOf(MailerContract::class, $mailer);
    }

    /**
     * @throws JsonException
     */
    public function testSendLogsMessageDetails(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        $fromEmail = 'sender@example.com';
        $fromName  = 'Sender Name';
        $subject   = 'Test Subject';
        $body      = 'Test body content';

        $message = new Message(
            from: new Recipient($fromEmail, $fromName),
            subject: $subject,
            body: $body
        );

        $loggedMessages = [];

        $logger
            ->expects($this->exactly(23))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        $mailer = new LogMailer($logger);
        $mailer->send($message);

        self::assertCount(23, $loggedMessages);
        self::assertStringContainsString('Send', $loggedMessages[0]);
        self::assertSame('From Name:', $loggedMessages[1]);
        self::assertSame($fromName, $loggedMessages[2]);
        self::assertSame('From Email:', $loggedMessages[3]);
        self::assertSame($fromEmail, $loggedMessages[4]);
        self::assertSame('Subject:', $loggedMessages[15]);
        self::assertSame($subject, $loggedMessages[16]);
        self::assertSame('Body:', $loggedMessages[17]);
        self::assertSame($body, $loggedMessages[18]);
    }

    /**
     * @throws JsonException
     */
    public function testSendLogsEmptyFromNameWhenSenderHasNoName(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        // A sender with no name exercises the hasName() === false ternary arm.
        $message = new Message(
            from: new Recipient('sender@example.com'),
            subject: 'Subject',
            body: 'Body'
        );

        $loggedMessages = [];

        $logger
            ->expects($this->exactly(23))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        $mailer = new LogMailer($logger);
        $mailer->send($message);

        self::assertSame('From Name:', $loggedMessages[1]);
        self::assertSame('', $loggedMessages[2]);
    }

    public function testSendLogsHtmlMessage(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        $message = new Message(
            from: new Recipient('sender@example.com', 'Sender'),
            subject: 'Subject',
            body: '<p>HTML body</p>'
        )
            ->withIsHtml(true)
            ->withPlainBody('Plain text body');

        $loggedMessages = [];

        $logger
            ->expects($this->exactly(23))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        $mailer = new LogMailer($logger);
        $mailer->send($message);

        // Check that isHtml is logged as "1" (true)
        self::assertContains('1', $loggedMessages);
        // Check that plain body is logged
        self::assertContains('Plain text body', $loggedMessages);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, probes: list<string>} $input */
            $logger = new RecordingPsrLoggerFixture();

            new LogMailer(new PsrLogger($logger))->send(MailVectorFixture::message($input['message']));

            return $logger->probe($input['probes']);
        });
    }

    public function testSendLogsEachRecipientAndEachAttachment(): void
    {
        $message = new Message(
            from: new Recipient('sender@example.com'),
            subject: 'Subject',
            body: 'Body'
        )
            ->withAddedRecipient(new Recipient('ada@example.com', 'Zoë'))
            ->withAddedRecipient(new Recipient('to@example.com'))
            ->withAddedReplyToRecipient(new Recipient('reply@example.com', 'Reply'))
            ->withAddedCopyRecipient(new Recipient('copy@example.com', 'Sales/Support'))
            ->withAddedBlindCopyRecipient(new Recipient('blind@example.com', 'Blind'))
            ->withAddedAttachment(new Attachment('/var/invoice.pdf', 'invoice.pdf'))
            ->withAddedAttachment(new Attachment('/var/receipt.pdf'));

        $logger         = $this->createMock(LoggerContract::class);
        $loggedMessages = [];

        $logger
            ->expects($this->exactly(23))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        new LogMailer($logger)->send($message);

        self::assertSame(
            [
                'Recipients:',
                '[{"email":"ada@example.com","name":"Zoë"},{"email":"to@example.com","name":""}]',
                'ReplyTo Recipients:',
                '[{"email":"reply@example.com","name":"Reply"}]',
                'Copy Recipients:',
                '[{"email":"copy@example.com","name":"Sales/Support"}]',
                'Blind Copy Recipients:',
                '[{"email":"blind@example.com","name":"Blind"}]',
                'Attachments:',
                '[{"path":"/var/invoice.pdf","name":"invoice.pdf"},{"path":"/var/receipt.pdf","name":""}]',
            ],
            array_slice($loggedMessages, 5, 10)
        );
    }

    public function testSendLogsTheWholeMessageWhenANameIsNotValidUtf8(): void
    {
        $message = new Message(
            from: new Recipient('sender@example.com'),
            subject: 'Subject',
            body: 'Body'
        )
            ->withAddedRecipient(new Recipient('to@example.com', "Zo\xEB"))
            ->withAddedAttachment(new Attachment("/var/Zo\xEB.pdf"));

        $logger         = $this->createMock(LoggerContract::class);
        $loggedMessages = [];

        $logger
            ->expects($this->exactly(23))
            ->method('info')
            ->willReturnCallback(static function (string $logMessage) use (&$loggedMessages): void {
                $loggedMessages[] = $logMessage;
            });

        new LogMailer($logger)->send($message);

        self::assertSame("[{\"email\":\"to@example.com\",\"name\":\"Zo\u{FFFD}\"}]", $loggedMessages[6]);
        self::assertSame("[{\"path\":\"/var/Zo\u{FFFD}.pdf\",\"name\":\"\"}]", $loggedMessages[14]);
        self::assertSame('Body', $loggedMessages[18]);
    }
}
