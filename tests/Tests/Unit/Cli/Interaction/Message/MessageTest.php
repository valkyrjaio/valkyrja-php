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
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Formatter\Formatter;
use Valkyrja\Cli\Interaction\Formatter\HighlightedTextFormatter;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionNoFormatterException;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;

/**
 * Test the Message class.
 */
final class MessageTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetFormattedTextVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.message.get-formatted-text');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetFormatterVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.message.get-formatter');
    }

    public function testDefaults(): void
    {
        $text = 'text';

        $message = new Message(text: $text);

        self::assertSame($text, $message->getText());
        self::assertSame($text, $message->getFormattedText());
        self::assertFalse($message->hasFormatter());
    }

    public function testConstructor(): void
    {
        $text      = 'text';
        $formatter = new HighlightedTextFormatter();

        $message = new Message(...[
            'text'      => $text,
            'formatter' => $formatter,
        ]);

        self::assertSame($text, $message->getText());
        self::assertSame($formatter, $message->getFormatter());
    }

    public function testText(): void
    {
        $text    = 'text';
        $newText = 'text2';

        $message = new Message(text: $text);

        self::assertSame($text, $message->getText());
        self::assertSame($text, $message->getFormattedText());

        $message2 = $message->withText($newText);

        self::assertNotSame($message, $message2);
        self::assertSame($newText, $message2->getText());
        self::assertSame($newText, $message2->getFormattedText());
    }

    public function testFormatter(): void
    {
        $text = 'text';

        $formatter    = new Formatter();
        $newFormatter = new HighlightedTextFormatter();

        $message = new Message(text: $text, formatter: $formatter);

        self::assertSame($text, $message->getText());
        self::assertSame($formatter->formatText($text), $message->getFormattedText());
        self::assertSame($formatter, $message->getFormatter());

        $message2 = $message->withFormatter($newFormatter);

        self::assertNotSame($message, $message2);
        self::assertSame($text, $message2->getText());
        self::assertSame($newFormatter->formatText($text), $message2->getFormattedText());
        self::assertSame($newFormatter, $message2->getFormatter());

        $message3 = $message->withoutFormatter();

        self::assertNotSame($message, $message3);
        self::assertSame($text, $message3->getText());
        self::assertSame($text, $message3->getFormattedText());
        self::assertFalse($message3->hasFormatter());
    }

    public function testFormatterThrowsWhenNoneSet(): void
    {
        $this->expectException(CliInteractionNoFormatterException::class);
        $this->expectExceptionMessage('No formatter has been set');

        $text = 'text';

        $message = new Message(text: $text);

        $message->getFormatter();
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetFormattedTextVectors')]
    public function testGetFormattedTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array<string, mixed> $input */
            return InteractionVectorFixture::message($input)->getFormattedText();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetFormatterVectors')]
    public function testGetFormatterVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return array_map(
                static fn (FormatContract $format): array => ['setCode' => $format->getSetCode(), 'unsetCode' => $format->getUnsetCode()],
                InteractionVectorFixture::message($input)->getFormatter()->getFormats()
            );
        });
    }
}
