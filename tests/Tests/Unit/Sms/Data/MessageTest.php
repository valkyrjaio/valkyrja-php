<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Sms\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Sms\Data\Contract\MessageContract;
use Valkyrja\Sms\Data\Message;
use Valkyrja\Tests\Fixtures\Sms\SmsVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class MessageTest extends TestCase
{
    use VectorTrait;

    /** @var non-empty-string */
    protected const string TO = '+15551234567';
    /** @var non-empty-string */
    protected const string FROM = '+15559876543';
    /** @var non-empty-string */
    protected const string TEXT = 'Hello, this is a test message';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.message.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithFromVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.message.with-from');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithIsUnicodeVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.message.with-is-unicode');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithTextVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.message.with-text');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithToVectors(): array
    {
        return VectorLoaderFixture::provide('sms.data.message.with-to');
    }

    public function testDefaults(): void
    {
        $to   = self::TO;
        $from = self::FROM;
        $text = self::TEXT;

        $message = new Message(
            to: $to,
            from: $from,
            text: $text
        );

        self::assertInstanceOf(MessageContract::class, $message);
        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());
    }

    public function testDefaultsWithUnicodeFalse(): void
    {
        $to   = self::TO;
        $from = self::FROM;
        $text = self::TEXT;

        $message = new Message(
            to: $to,
            from: $from,
            text: $text,
            isUnicode: false
        );

        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertFalse($message->isUnicode());
    }

    public function testTo(): void
    {
        $to   = self::TO;
        $to2  = '+15550001111';
        $from = self::FROM;
        $text = self::TEXT;

        $message  = new Message(
            to: $to,
            from: $from,
            text: $text
        );
        $message2 = $message->withTo($to2);

        self::assertNotSame($message, $message2);

        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());

        self::assertSame($to2, $message2->getTo());
        self::assertSame($from, $message2->getFrom());
        self::assertSame($text, $message2->getText());
        self::assertTrue($message2->isUnicode());
    }

    public function testFrom(): void
    {
        $to    = self::TO;
        $from  = self::FROM;
        $from2 = '+15552223333';
        $text  = self::TEXT;

        $message  = new Message(
            to: $to,
            from: $from,
            text: $text
        );
        $message2 = $message->withFrom($from2);

        self::assertNotSame($message, $message2);

        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());

        self::assertSame($to, $message2->getTo());
        self::assertSame($from2, $message2->getFrom());
        self::assertSame($text, $message2->getText());
        self::assertTrue($message2->isUnicode());
    }

    public function testText(): void
    {
        $to    = self::TO;
        $from  = self::FROM;
        $text  = self::TEXT;
        $text2 = 'This is a different message';

        $message  = new Message(
            to: $to,
            from: $from,
            text: $text
        );
        $message2 = $message->withText($text2);

        self::assertNotSame($message, $message2);

        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());

        self::assertSame($to, $message2->getTo());
        self::assertSame($from, $message2->getFrom());
        self::assertSame($text2, $message2->getText());
        self::assertTrue($message2->isUnicode());
    }

    public function testIsUnicode(): void
    {
        $to   = self::TO;
        $from = self::FROM;
        $text = self::TEXT;

        $message  = new Message(
            to: $to,
            from: $from,
            text: $text,
            isUnicode: true
        );
        $message2 = $message->withIsUnicode(false);
        $message3 = $message2->withIsUnicode(true);

        self::assertNotSame($message, $message2);
        self::assertNotSame($message2, $message3);

        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());

        self::assertSame($to, $message2->getTo());
        self::assertSame($from, $message2->getFrom());
        self::assertSame($text, $message2->getText());
        self::assertFalse($message2->isUnicode());

        self::assertSame($to, $message3->getTo());
        self::assertSame($from, $message3->getFrom());
        self::assertSame($text, $message3->getText());
        self::assertTrue($message3->isUnicode());
    }

    public function testWithIsUnicodeDefaultsToTrue(): void
    {
        $message = new Message(
            to: self::TO,
            from: self::FROM,
            text: self::TEXT,
            isUnicode: false
        );

        self::assertFalse($message->isUnicode());

        $message2 = $message->withIsUnicode();

        self::assertTrue($message2->isUnicode());
    }

    public function testChainedWith(): void
    {
        $to    = self::TO;
        $from  = self::FROM;
        $text  = self::TEXT;
        $to2   = '+15550001111';
        $from2 = '+15552223333';
        $text2 = 'Different message';

        $message = new Message(
            to: $to,
            from: $from,
            text: $text
        );

        $message2 = $message
            ->withTo($to2)
            ->withFrom($from2)
            ->withText($text2)
            ->withIsUnicode(false);

        self::assertNotSame($message, $message2);

        // Original unchanged
        self::assertSame($to, $message->getTo());
        self::assertSame($from, $message->getFrom());
        self::assertSame($text, $message->getText());
        self::assertTrue($message->isUnicode());

        // New has all changes
        self::assertSame($to2, $message2->getTo());
        self::assertSame($from2, $message2->getFrom());
        self::assertSame($text2, $message2->getText());
        self::assertFalse($message2->isUnicode());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{to: string, from: string, text: string, isUnicode: bool} $input */
            return SmsVectorFixture::messageData(SmsVectorFixture::message($input));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithFromVectors')]
    public function testWithFromVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}, args: array{string}} $input */
            return SmsVectorFixture::withData(
                SmsVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withFrom(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithIsUnicodeVectors')]
    public function testWithIsUnicodeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}, args: array{bool}} $input */
            return SmsVectorFixture::withData(
                SmsVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withIsUnicode(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithTextVectors')]
    public function testWithTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}, args: array{string}} $input */
            return SmsVectorFixture::withData(
                SmsVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withText(...$input['args'])
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithToVectors')]
    public function testWithToVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{message: array{to: string, from: string, text: string, isUnicode: bool}, args: array{string}} $input */
            return SmsVectorFixture::withData(
                SmsVectorFixture::message($input['message']),
                static fn (MessageContract $message): MessageContract => $message->withTo(...$input['args'])
            );
        });
    }
}
