<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Mail\Mailer;

use JsonException;
use Override;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Mail\Data\Contract\AttachmentContract;
use Valkyrja\Mail\Data\Contract\MessageContract;
use Valkyrja\Mail\Data\Contract\RecipientContract;
use Valkyrja\Mail\Mailer\Contract\MailerContract;

use function array_map;
use function json_encode;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

class LogMailer implements MailerContract
{
    public function __construct(
        protected LoggerContract $logger
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function send(MessageContract $message): void
    {
        $this->logger->info(static::class . ' Send');
        $this->logger->info('From Name:');
        $this->logger->info($message->getFrom()->hasName() ? $message->getFrom()->getName() : '');
        $this->logger->info('From Email:');
        $this->logger->info($message->getFrom()->getEmail());
        $this->logger->info('Recipients:');
        $this->logger->info($this->getRecipientsText($message->getRecipients()));
        $this->logger->info('ReplyTo Recipients:');
        $this->logger->info($this->getRecipientsText($message->getReplyToRecipients()));
        $this->logger->info('Copy Recipients:');
        $this->logger->info($this->getRecipientsText($message->getCopyRecipients()));
        $this->logger->info('Blind Copy Recipients:');
        $this->logger->info($this->getRecipientsText($message->getBlindCopyRecipients()));
        $this->logger->info('Attachments:');
        $this->logger->info($this->getAttachmentsText($message->getAttachments()));
        $this->logger->info('Subject:');
        $this->logger->info($message->getSubject());
        $this->logger->info('Body:');
        $this->logger->info($message->getBody());
        $this->logger->info('Plain Body:');
        $this->logger->info($message->hasPlainBody() ? $message->getPlainBody() : '');
        $this->logger->info('Is HTML:');
        $this->logger->info((string) $message->isHtml());
    }

    /**
     * Get the text that holds the email and the name of each recipient.
     *
     * @param RecipientContract[] $recipients The recipients
     *
     * @throws JsonException
     */
    protected function getRecipientsText(array $recipients): string
    {
        return json_encode(
            array_map(
                static fn (RecipientContract $recipient): array => [
                    'email' => $recipient->getEmail(),
                    'name'  => $recipient->hasName() ? $recipient->getName() : '',
                ],
                $recipients
            ),
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Get the text that holds the path and the name of each attachment.
     *
     * @param AttachmentContract[] $attachments The attachments
     *
     * @throws JsonException
     */
    protected function getAttachmentsText(array $attachments): string
    {
        return json_encode(
            array_map(
                static fn (AttachmentContract $attachment): array => [
                    'path' => $attachment->getPath(),
                    'name' => $attachment->hasName() ? $attachment->getName() : '',
                ],
                $attachments
            ),
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }
}
