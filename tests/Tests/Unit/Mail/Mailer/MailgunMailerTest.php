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

use Mailgun\Api\Message as MailgunMessageApi;
use Mailgun\Mailgun;
use Mailgun\Message\BatchMessage;
use Mailgun\Message\Exceptions\MissingRequiredParameter;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Client\ClientExceptionInterface;
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Message;
use Valkyrja\Mail\Data\Recipient;
use Valkyrja\Mail\Mailer\Contract\MailerContract;
use Valkyrja\Mail\Mailer\MailgunMailer;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MailgunMailerTest extends TestCase
{
    protected MockObject&Mailgun $mailgunClient;

    protected MockObject&MailgunMessageApi $mailgunMessageApi;

    protected MockObject&BatchMessage $batchMessage;

    protected function setUp(): void
    {
        $this->mailgunClient     = $this->createMock(Mailgun::class);
        $this->mailgunMessageApi = $this->createMock(MailgunMessageApi::class);
        $this->batchMessage      = $this->createMock(BatchMessage::class);
    }

    public function testInstanceOfContract(): void
    {
        $this->mailgunMessageApi->expects($this->never())->method('getBatchMessage');
        $this->mailgunClient->expects($this->never())->method('messages');
        $this->batchMessage->expects($this->never())->method('setSubject');
        $mailer = new MailgunMailer($this->mailgunClient, 'example.com');

        self::assertInstanceOf(MailerContract::class, $mailer);
    }

    /**
     * @throws MissingRequiredParameter
     * @throws ClientExceptionInterface
     */
    public function testSendSuccess(): void
    {
        $domain         = 'example.com';
        $fromEmail      = 'sender@example.com';
        $fromName       = 'Sender Name';
        $subject        = 'Test Subject';
        $body           = 'Test body content';
        $toEmail        = 'to@example.com';
        $toName         = 'To Name';
        $plainBody      = 'Plain body content';
        $attachmentPath = 'attachmentPath';
        $attachmentName = 'attachmentName';
        $count          = 0;

        $message = new Message(
            from: new Recipient($fromEmail, $fromName),
            subject: $subject,
            body: $body
        )
            ->withAddedRecipient(new Recipient($toEmail, $toName))
            ->withAddedReplyToRecipient(new Recipient($toEmail, $toName))
            ->withPlainBody($plainBody)
            ->withAddedAttachment(new Attachment($attachmentPath, $attachmentName))
            ->withIsHtml(true);

        $this->mailgunClient
            ->expects($this->once())
            ->method('messages')
            ->willReturn($this->mailgunMessageApi);

        $this->mailgunMessageApi
            ->expects($this->once())
            ->method('getBatchMessage')
            ->with($domain)
            ->willReturn($this->batchMessage);

        $this->batchMessage
            ->expects($this->once())
            ->method('setSubject')
            ->with($subject);

        $this->batchMessage
            ->expects($this->exactly(2))
            ->method('setTextBody')
            ->with(
                self::callback(
                    static function (string $param) use ($body, $plainBody, &$count): bool {
                        if ($count === 0) {
                            $count++;

                            return $body === $param;
                        }

                        return $plainBody === $param;
                    }
                )
            );

        $this->batchMessage
            ->expects($this->once())
            ->method('setHtmlBody')
            ->with($body);

        $this->batchMessage
            ->expects($this->once())
            ->method('setFromAddress')
            ->with($fromEmail, ['full_name' => $fromName]);

        $this->batchMessage
            ->expects($this->once())
            ->method('addToRecipient')
            ->with($toEmail, ['full_name' => $toName]);

        $this->batchMessage
            ->expects($this->once())
            ->method('setReplyToAddress')
            ->with($toEmail, ['full_name' => $toName]);

        $this->batchMessage
            ->expects($this->once())
            ->method('addAttachment')
            ->with($attachmentPath, $attachmentName);

        $this->batchMessage
            ->expects($this->once())
            ->method('finalize');

        $mailer = new MailgunMailer($this->mailgunClient, $domain);
        $mailer->send($message);
    }

    /**
     * @throws ClientExceptionInterface
     */
    public function testSendThrowsException(): void
    {
        $message = new Message(
            from: new Recipient('sender@example.com', 'Sender'),
            subject: 'Subject',
            body: 'Body'
        );

        $this->mailgunClient
            ->expects($this->once())
            ->method('messages')
            ->willReturn($this->mailgunMessageApi);

        $this->mailgunMessageApi
            ->expects($this->once())
            ->method('getBatchMessage')
            ->willReturn($this->batchMessage);

        $this->batchMessage
            ->method('setSubject');

        $this->batchMessage
            ->method('setTextBody');

        $this->batchMessage
            ->expects($this->once())
            ->method('finalize')
            ->willThrowException(new MissingRequiredParameter('Missing required parameter'));

        $this->expectException(MissingRequiredParameter::class);
        $this->expectExceptionMessage('Missing required parameter');

        $mailer = new MailgunMailer($this->mailgunClient, 'example.com');
        $mailer->send($message);
    }

    /**
     * @throws MissingRequiredParameter
     * @throws ClientExceptionInterface
     */
    public function testSendGivesTheCopyRecipientsToTheClient(): void
    {
        $message = new Message(from: new Recipient('sender@example.com'), subject: 'Subject', body: 'Body')
            ->withAddedRecipient(new Recipient('to@example.com', 'To'))
            ->withAddedCopyRecipient(new Recipient('copy@example.com', 'Copy'))
            ->withAddedBlindCopyRecipient(new Recipient('blind@example.com', 'Blind'));

        $this->mailgunClient->expects($this->once())->method('messages')->willReturn($this->mailgunMessageApi);
        $this->mailgunMessageApi->expects($this->once())->method('getBatchMessage')->willReturn($this->batchMessage);
        $this->batchMessage->expects($this->once())->method('addCcRecipient')->with('copy@example.com', ['full_name' => 'Copy']);
        $this->batchMessage->expects($this->once())->method('addBccRecipient')->with('blind@example.com', ['full_name' => 'Blind']);

        new MailgunMailer($this->mailgunClient, 'example.com')->send($message);
    }
}
