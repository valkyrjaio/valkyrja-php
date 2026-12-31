<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Mail;

use Closure;
use Valkyrja\Mail\Data\Attachment;
use Valkyrja\Mail\Data\Contract\AttachmentContract;
use Valkyrja\Mail\Data\Contract\MessageContract;
use Valkyrja\Mail\Data\Contract\RecipientContract;
use Valkyrja\Mail\Data\Message;
use Valkyrja\Mail\Data\Recipient;

use function array_map;

/**
 * Builds and projects the recipients, the attachments and the messages of the Mail vectors.
 *
 * @phpstan-type RecipientInput array{email: non-empty-string, name?: non-empty-string}
 * @phpstan-type AttachmentInput array{path: non-empty-string, name?: non-empty-string}
 * @phpstan-type MessageInput array{from: RecipientInput, subject: non-empty-string, body: non-empty-string, recipients?: list<RecipientInput>, replyToRecipients?: list<RecipientInput>, copyRecipients?: list<RecipientInput>, blindCopyRecipients?: list<RecipientInput>, attachments?: list<AttachmentInput>, isHtml?: bool, plainBody?: non-empty-string}
 */
final class MailVectorFixture
{
    /**
     * Create the recipient that a vector input describes.
     *
     * @param RecipientInput $input The recipient input
     */
    public static function recipient(array $input): Recipient
    {
        return new Recipient(...$input);
    }

    /**
     * Create the attachment that a vector input describes.
     *
     * @param AttachmentInput $input The attachment input
     */
    public static function attachment(array $input): Attachment
    {
        return new Attachment(...$input);
    }

    /**
     * Create the message that a vector input describes.
     *
     * @param MessageInput $input The message input
     */
    public static function message(array $input): MessageContract
    {
        $message = new Message(self::recipient($input['from']), $input['subject'], $input['body']);

        foreach ($input['recipients'] ?? [] as $recipient) {
            $message = $message->withAddedRecipient(self::recipient($recipient));
        }

        foreach ($input['replyToRecipients'] ?? [] as $recipient) {
            $message = $message->withAddedReplyToRecipient(self::recipient($recipient));
        }

        foreach ($input['copyRecipients'] ?? [] as $recipient) {
            $message = $message->withAddedCopyRecipient(self::recipient($recipient));
        }

        foreach ($input['blindCopyRecipients'] ?? [] as $recipient) {
            $message = $message->withAddedBlindCopyRecipient(self::recipient($recipient));
        }

        foreach ($input['attachments'] ?? [] as $attachment) {
            $message = $message->withAddedAttachment(self::attachment($attachment));
        }

        if (isset($input['isHtml'])) {
            $message = $message->withIsHtml($input['isHtml']);
        }

        if (isset($input['plainBody'])) {
            $message = $message->withPlainBody($input['plainBody']);
        }

        return $message;
    }

    /**
     * Project a recipient to the fields that the vectors compare.
     *
     * @return array{email: string, name: string|null, hasName: bool}
     */
    public static function recipientData(RecipientContract $recipient): array
    {
        return [
            'email'   => $recipient->getEmail(),
            'name'    => $recipient->hasName() ? $recipient->getName() : null,
            'hasName' => $recipient->hasName(),
        ];
    }

    /**
     * Project an attachment to the fields that the vectors compare.
     *
     * @return array{path: string, name: string|null, hasName: bool}
     */
    public static function attachmentData(AttachmentContract $attachment): array
    {
        return [
            'path'    => $attachment->getPath(),
            'name'    => $attachment->hasName() ? $attachment->getName() : null,
            'hasName' => $attachment->hasName(),
        ];
    }

    /**
     * Project a message to the fields that the vectors compare.
     *
     * @return array<string, mixed>
     */
    public static function messageData(MessageContract $message): array
    {
        return [
            'from'                => self::recipientData($message->getFrom()),
            'subject'             => $message->getSubject(),
            'body'                => $message->getBody(),
            'recipients'          => array_map(self::recipientData(...), $message->getRecipients()),
            'replyToRecipients'   => array_map(self::recipientData(...), $message->getReplyToRecipients()),
            'copyRecipients'      => array_map(self::recipientData(...), $message->getCopyRecipients()),
            'blindCopyRecipients' => array_map(self::recipientData(...), $message->getBlindCopyRecipients()),
            'attachments'         => array_map(self::attachmentData(...), $message->getAttachments()),
            'isHtml'              => $message->isHtml(),
            'plainBody'           => $message->hasPlainBody() ? $message->getPlainBody() : null,
            'hasPlainBody'        => $message->hasPlainBody(),
        ];
    }

    /**
     * Project the copy that a `with` method returns, and whether the original kept its values.
     *
     * @template T of object
     *
     * @param T                                $original The object to call the method on
     * @param Closure(T): T                    $with     Calls the `with` method on the object
     * @param Closure(T): array<string, mixed> $project  Projects the object
     *
     * @return array<string, mixed>
     */
    public static function withData(object $original, Closure $with, Closure $project): array
    {
        $before = $project($original);
        $copy   = $with($original);

        return [...$project($copy), 'originalUnchanged' => $project($original) === $before];
    }
}
