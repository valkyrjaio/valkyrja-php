<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Formatter\HighlightedTextFormatter;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Messages;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Messages class.
 */
final class MessagesTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetTextVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.messages.get-text');
    }

    public function testEmptyTextReturnsEmptyString(): void
    {
        $message = new Messages();

        self::assertSame('', $message->getText());
    }

    public function testEmptyFormattedTextReturnsEmptyString(): void
    {
        $message = new Messages();

        self::assertSame('', $message->getFormattedText());
    }

    public function testText(): void
    {
        $message1 = new Message('The ');
        $message2 = new Message('yellow ');
        $message3 = new Message('fox', new HighlightedTextFormatter());
        $message4 = new Message(' jumped');

        $messages = new Messages(
            $message1,
            $message2,
            $message3,
            $message4,
        );

        self::assertSame(
            $message1->getText()
            . $message2->getText()
            . $message3->getText()
            . $message4->getText(),
            $messages->getText()
        );

        self::assertSame(
            $message1->getFormattedText()
            . $message2->getFormattedText()
            . $message3->getFormattedText()
            . $message4->getFormattedText(),
            $messages->getFormattedText()
        );
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetTextVectors')]
    public function testGetTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array{messages: list<string|array<string, mixed>>} $input */
            return new Messages(...InteractionVectorFixture::messages($input['messages']))->getText();
        });
    }

    public function testMessagesHaveNoFormatterOfTheirOwn(): void
    {
        self::assertFalse(new Messages(new Message('text', new HighlightedTextFormatter()))->hasFormatter());
    }
}
