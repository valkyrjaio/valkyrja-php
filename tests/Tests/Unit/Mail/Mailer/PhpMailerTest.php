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

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer as PHPMailerClient;
use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Message;
use Valkyrja\Mail\Data\Recipient;
use Valkyrja\Mail\Mailer\Contract\MailerContract;
use Valkyrja\Mail\Mailer\PhpMailer;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PhpMailerTest extends TestCase
{
    protected MockObject&PHPMailerClient $phpMailerClient;

    protected function setUp(): void
    {
        $this->phpMailerClient = $this->createMock(PHPMailerClient::class);
    }

    public function testInstanceOfContract(): void
    {
        $this->phpMailerClient->expects($this->never())->method('setFrom');
        $this->phpMailerClient->expects($this->never())->method('send');
        $mailer = new PhpMailer($this->phpMailerClient);

        self::assertInstanceOf(MailerContract::class, $mailer);
    }

    /**
     * @throws Exception
     */
    public function testSendSuccess(): void
    {
        $fromEmail      = 'sender@example.com';
        $fromName       = 'Sender Name';
        $subject        = 'Test Subject';
        $body           = 'Test body content';
        $toEmail        = 'to@example.com';
        $toName         = 'To Name';
        $plainBody      = 'Plain body content';
        $attachmentPath = 'attachmentPath';
        $attachmentName = 'attachmentName';

        $message = new Message(
            from: new Recipient($fromEmail, $fromName),
            subject: $subject,
            body: $body
        )
            ->withAddedRecipient(new Recipient($toEmail, $toName))
            ->withPlainBody($plainBody)
            ->withAddedAttachment(new Attachment($attachmentPath, $attachmentName))
            ->withIsHtml(true);

        $this->phpMailerClient
            ->expects($this->once())
            ->method('setFrom')
            ->with($fromEmail, $fromName);

        $this->phpMailerClient
            ->expects($this->once())
            ->method('addAddress')
            ->with($toEmail, $toName);

        $this->phpMailerClient
            ->expects($this->once())
            ->method('addAttachment')
            ->with($attachmentPath, $attachmentName);

        $this->phpMailerClient
            ->expects($this->once())
            ->method('isHTML')
            ->with(true);

        $this->phpMailerClient
            ->expects($this->once())
            ->method('send')
            ->willReturn(true);

        $mailer = new PhpMailer($this->phpMailerClient);
        $mailer->send($message);

        self::assertSame($subject, $this->phpMailerClient->Subject);
        self::assertSame($body, $this->phpMailerClient->Body);
        self::assertSame($plainBody, $this->phpMailerClient->AltBody);
    }

    public function testSendThrowsException(): void
    {
        $message = new Message(
            from: new Recipient('sender@example.com', 'Sender'),
            subject: 'Subject',
            body: 'Body'
        );

        $this->phpMailerClient
            ->method('setFrom');

        $this->phpMailerClient
            ->expects($this->once())
            ->method('send')
            ->willThrowException(new Exception('Failed to send email'));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Failed to send email');

        $mailer = new PhpMailer($this->phpMailerClient);
        $mailer->send($message);
    }

    /**
     * @throws Exception
     */
    public function testSendGivesEachKindOfRecipientToTheClient(): void
    {
        $message = new Message(from: new Recipient('sender@example.com'), subject: 'Subject', body: 'Body')
            ->withAddedRecipient(new Recipient('to@example.com', 'To'))
            ->withAddedReplyToRecipient(new Recipient('reply@example.com', 'Reply'))
            ->withAddedCopyRecipient(new Recipient('copy@example.com', 'Copy'))
            ->withAddedBlindCopyRecipient(new Recipient('blind@example.com', 'Blind'));

        $this->phpMailerClient->expects($this->once())->method('addAddress')->with('to@example.com', 'To');
        $this->phpMailerClient->expects($this->once())->method('addReplyTo')->with('reply@example.com', 'Reply');
        $this->phpMailerClient->expects($this->once())->method('addCC')->with('copy@example.com', 'Copy');
        $this->phpMailerClient->expects($this->once())->method('addBCC')->with('blind@example.com', 'Blind');

        new PhpMailer($this->phpMailerClient)->send($message);
    }
}
