<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Mail\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Contract\MessageContract;
use Valkyrja\Mail\Data\Message;
use Valkyrja\Mail\Data\Recipient;
use Valkyrja\Tests\Fixtures\Mail\MailVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * @phpstan-import-type RecipientInput from MailVectorFixture
 * @phpstan-import-type AttachmentInput from MailVectorFixture
 * @phpstan-import-type MessageInput from MailVectorFixture
 */
final class MessageTest extends TestCase
{
    use VectorTrait;

    /** @var non-empty-string */
    protected const string FROM_EMAIL = 'sender@example.com';
    /** @var non-empty-string */
    protected const string FROM_NAME = 'Sender Name';
    /** @var non-empty-string */
    protected const string SUBJECT = 'Test Subject';
    /** @var non-empty-string */
    protected const string BODY = 'Test body content';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedAttachmentVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-added-attachment');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedBlindCopyRecipientVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-added-blind-copy-recipient');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedCopyRecipientVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-added-copy-recipient');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedRecipientVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-added-recipient');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedReplyToRecipientVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-added-reply-to-recipient');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithFromVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-from');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithBodyVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-body');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithIsHtmlVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-is-html');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPlainBodyVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-plain-body');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithSubjectVectors(): array
    {
        return VectorLoaderFixture::provide('mail.data.message.with-subject');
    }

    public function testDefaults(): void
    {
        $fromEmail = self::FROM_EMAIL;
        $fromName  = self::FROM_NAME;
        $subject   = self::SUBJECT;
        $body      = self::BODY;

        $message = new Message(
            from: new Recipient($fromEmail, $fromName),
            subject: $subject,
            body: $body
        );

        self::assertInstanceOf(MessageContract::class, $message);
        self::assertSame($fromEmail, $message->getFrom()->getEmail());
        self::assertSame($fromName, $message->getFrom()->getName());
        self::assertSame($subject, $message->getSubject());
        self::assertSame($body, $message->getBody());
        self::assertEmpty($message->getRecipients());
        self::assertEmpty($message->getReplyToRecipients());
        self::assertEmpty($message->getCopyRecipients());
        self::assertEmpty($message->getBlindCopyRecipients());
        self::assertEmpty($message->getAttachments());
        self::assertFalse($message->isHtml());
        self::assertSame('', $message->getPlainBody());
    }

    public function testFrom(): void
    {
        $fromEmail  = self::FROM_EMAIL;
        $fromName   = self::FROM_NAME;
        $fromEmail2 = 'new-sender@example.com';
        $fromName2  = 'New Sender';
        $subject    = self::SUBJECT;
        $body       = self::BODY;

        $message  = new Message(
            from: new Recipient($fromEmail, $fromName),
            subject: $subject,
            body: $body
        );
        $message2 = $message->withFrom(new Recipient($fromEmail2, $fromName2));

        self::assertNotSame($message, $message2);

        self::assertSame($fromEmail, $message->getFrom()->getEmail());
        self::assertSame($fromName, $message->getFrom()->getName());
        self::assertSame($subject, $message->getSubject());
        self::assertSame($body, $message->getBody());

        self::assertSame($fromEmail2, $message2->getFrom()->getEmail());
        self::assertSame($fromName2, $message2->getFrom()->getName());
        self::assertSame($subject, $message2->getSubject());
        self::assertSame($body, $message2->getBody());
    }

    public function testFromWithDefaultName(): void
    {
        $message = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );

        $message2 = $message->withFrom(new Recipient('new@example.com'));

        self::assertSame('new@example.com', $message2->getFrom()->getEmail());
        self::assertFalse($message2->getFrom()->hasName());
        self::assertSame('', $message2->getFrom()->getName());
    }

    public function testSubject(): void
    {
        $subject  = self::SUBJECT;
        $subject2 = 'New Subject';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: $subject,
            body: self::BODY
        );
        $message2 = $message->withSubject($subject2);

        self::assertNotSame($message, $message2);

        self::assertSame($subject, $message->getSubject());
        self::assertSame($subject2, $message2->getSubject());
    }

    public function testBody(): void
    {
        $body  = self::BODY;
        $body2 = 'New body content';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: $body
        );
        $message2 = $message->withBody($body2);

        self::assertNotSame($message, $message2);

        self::assertSame($body, $message->getBody());
        self::assertSame($body2, $message2->getBody());
    }

    public function testIsHtml(): void
    {
        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withIsHtml(true);
        $message3 = $message2->withIsHtml(false);

        self::assertNotSame($message, $message2);
        self::assertNotSame($message2, $message3);

        self::assertFalse($message->isHtml());
        self::assertTrue($message2->isHtml());
        self::assertFalse($message3->isHtml());
    }

    public function testWithIsHtmlDefaultsToTrue(): void
    {
        $message = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );

        self::assertFalse($message->isHtml());

        $message2 = $message->withIsHtml();

        self::assertTrue($message2->isHtml());
    }

    public function testPlainBody(): void
    {
        $plainBody = 'Plain text version';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withPlainBody($plainBody);
        $message3 = $message2->withPlainBody('');

        self::assertNotSame($message, $message2);
        self::assertNotSame($message2, $message3);

        self::assertSame('', $message->getPlainBody());
        self::assertSame($plainBody, $message2->getPlainBody());
        self::assertSame('', $message3->getPlainBody());

        self::assertFalse($message->hasPlainBody());
        self::assertTrue($message2->hasPlainBody());
        self::assertFalse($message3->hasPlainBody());
    }

    public function testRecipients(): void
    {
        $email1 = 'recipient1@example.com';
        $name1  = 'Recipient One';
        $email2 = 'recipient2@example.com';
        $name2  = 'Recipient Two';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withAddedRecipient(new Recipient($email1, $name1));
        $message3 = $message2->withAddedRecipient(new Recipient($email2, $name2));

        self::assertNotSame($message, $message2);
        self::assertNotSame($message2, $message3);

        self::assertEmpty($message->getRecipients());

        self::assertCount(1, $message2->getRecipients());
        self::assertSame($email1, $message2->getRecipients()[0]->getEmail());
        self::assertSame($name1, $message2->getRecipients()[0]->getName());

        self::assertCount(2, $message3->getRecipients());
        self::assertSame($email1, $message3->getRecipients()[0]->getEmail());
        self::assertSame($name1, $message3->getRecipients()[0]->getName());
        self::assertSame($email2, $message3->getRecipients()[1]->getEmail());
        self::assertSame($name2, $message3->getRecipients()[1]->getName());
    }

    public function testRecipientWithDefaultName(): void
    {
        $message = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );

        $message2 = $message->withAddedRecipient(new Recipient('test@example.com'));

        self::assertSame('test@example.com', $message2->getRecipients()[0]->getEmail());
        self::assertSame('', $message2->getRecipients()[0]->getName());
    }

    public function testReplyToRecipients(): void
    {
        $email = 'replyto@example.com';
        $name  = 'Reply To';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withAddedReplyToRecipient(new Recipient($email, $name));

        self::assertNotSame($message, $message2);

        self::assertEmpty($message->getReplyToRecipients());
        self::assertCount(1, $message2->getReplyToRecipients());
        self::assertSame($email, $message2->getReplyToRecipients()[0]->getEmail());
        self::assertSame($name, $message2->getReplyToRecipients()[0]->getName());
    }

    public function testCopyRecipients(): void
    {
        $email = 'cc@example.com';
        $name  = 'CC Recipient';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withAddedCopyRecipient(new Recipient($email, $name));

        self::assertNotSame($message, $message2);

        self::assertEmpty($message->getCopyRecipients());
        self::assertCount(1, $message2->getCopyRecipients());
        self::assertSame($email, $message2->getCopyRecipients()[0]->getEmail());
        self::assertSame($name, $message2->getCopyRecipients()[0]->getName());
    }

    public function testBlindCopyRecipients(): void
    {
        $email = 'bcc@example.com';
        $name  = 'BCC Recipient';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withAddedBlindCopyRecipient(new Recipient($email, $name));

        self::assertNotSame($message, $message2);

        self::assertEmpty($message->getBlindCopyRecipients());
        self::assertCount(1, $message2->getBlindCopyRecipients());
        self::assertSame($email, $message2->getBlindCopyRecipients()[0]->getEmail());
        self::assertSame($name, $message2->getBlindCopyRecipients()[0]->getName());
    }

    public function testAttachments(): void
    {
        $path = '/path/to/file.pdf';
        $name = 'document.pdf';

        $message  = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );
        $message2 = $message->withAddedAttachment(new Attachment($path, $name));

        self::assertNotSame($message, $message2);

        self::assertEmpty($message->getAttachments());
        self::assertCount(1, $message2->getAttachments());
        self::assertSame($path, $message2->getAttachments()[0]->getPath());
        self::assertSame($name, $message2->getAttachments()[0]->getName());
    }

    public function testAttachmentWithDefaultName(): void
    {
        $message = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );

        $message2 = $message->withAddedAttachment(new Attachment('/path/to/file.pdf'));

        self::assertSame('/path/to/file.pdf', $message2->getAttachments()[0]->getPath());
        self::assertFalse($message2->getAttachments()[0]->hasName());
        self::assertSame('', $message2->getAttachments()[0]->getName());
    }

    public function testChainedWith(): void
    {
        $message = new Message(
            from: new Recipient(self::FROM_EMAIL, self::FROM_NAME),
            subject: self::SUBJECT,
            body: self::BODY
        );

        $message2 = $message
            ->withFrom(new Recipient('new@example.com', 'New Name'))
            ->withSubject('New Subject')
            ->withBody('New Body')
            ->withIsHtml(true)
            ->withPlainBody('Plain text')
            ->withAddedRecipient(new Recipient('to@example.com', 'To'))
            ->withAddedReplyToRecipient(new Recipient('reply@example.com', 'Reply'))
            ->withAddedCopyRecipient(new Recipient('cc@example.com', 'CC'))
            ->withAddedBlindCopyRecipient(new Recipient('bcc@example.com', 'BCC'))
            ->withAddedAttachment(new Attachment('/path/to/file.pdf', 'file.pdf'));

        self::assertNotSame($message, $message2);

        // Original unchanged
        self::assertSame(self::FROM_EMAIL, $message->getFrom()->getEmail());
        self::assertSame(self::FROM_NAME, $message->getFrom()->getName());
        self::assertSame(self::SUBJECT, $message->getSubject());
        self::assertSame(self::BODY, $message->getBody());
        self::assertFalse($message->isHtml());
        self::assertSame('', $message->getPlainBody());
        self::assertEmpty($message->getRecipients());
        self::assertEmpty($message->getReplyToRecipients());
        self::assertEmpty($message->getCopyRecipients());
        self::assertEmpty($message->getBlindCopyRecipients());
        self::assertEmpty($message->getAttachments());

        // New has all changes
        self::assertSame('new@example.com', $message2->getFrom()->getEmail());
        self::assertSame('New Name', $message2->getFrom()->getName());
        self::assertSame('New Subject', $message2->getSubject());
        self::assertSame('New Body', $message2->getBody());
        self::assertTrue($message2->isHtml());
        self::assertSame('Plain text', $message2->getPlainBody());
        self::assertCount(1, $message2->getRecipients());
        self::assertCount(1, $message2->getReplyToRecipients());
        self::assertCount(1, $message2->getCopyRecipients());
        self::assertCount(1, $message2->getBlindCopyRecipients());
        self::assertCount(1, $message2->getAttachments());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var MessageInput $input */
            return MailVectorFixture::messageData(MailVectorFixture::message($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedAttachmentVectors')]
    public function testWithAddedAttachmentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{AttachmentInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withAddedAttachment(MailVectorFixture::attachment($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedBlindCopyRecipientVectors')]
    public function testWithAddedBlindCopyRecipientVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{RecipientInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withAddedBlindCopyRecipient(MailVectorFixture::recipient($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedCopyRecipientVectors')]
    public function testWithAddedCopyRecipientVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{RecipientInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withAddedCopyRecipient(MailVectorFixture::recipient($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedRecipientVectors')]
    public function testWithAddedRecipientVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{RecipientInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withAddedRecipient(MailVectorFixture::recipient($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedReplyToRecipientVectors')]
    public function testWithAddedReplyToRecipientVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{RecipientInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withAddedReplyToRecipient(MailVectorFixture::recipient($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithFromVectors')]
    public function testWithFromVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{RecipientInput}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withFrom(MailVectorFixture::recipient($input['args'][0])),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithBodyVectors')]
    public function testWithBodyVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withBody(...$input['args']),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithIsHtmlVectors')]
    public function testWithIsHtmlVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{0?: bool}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withIsHtml(...$input['args']),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithPlainBodyVectors')]
    public function testWithPlainBodyVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withPlainBody(...$input['args']),
                MailVectorFixture::messageData(...)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithSubjectVectors')]
    public function testWithSubjectVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: MessageInput, args: array{non-empty-string}} $input */
            return MailVectorFixture::withData(
                MailVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withSubject(...$input['args']),
                MailVectorFixture::messageData(...)
            );
        });
    }
}
