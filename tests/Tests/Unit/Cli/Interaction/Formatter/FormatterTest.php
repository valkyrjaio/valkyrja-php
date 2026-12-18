<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Formatter;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\BackgroundColor;
use Valkyrja\Cli\Interaction\Enum\Style;
use Valkyrja\Cli\Interaction\Enum\TextColor;
use Valkyrja\Cli\Interaction\Format\BackgroundColorFormat;
use Valkyrja\Cli\Interaction\Format\StyleFormat;
use Valkyrja\Cli\Interaction\Format\TextColorFormat;
use Valkyrja\Cli\Interaction\Formatter\Formatter;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Formatter class.
 */
final class FormatterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFormatTextVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.formatter.formatter.format-text');
    }

    public function testDefaults(): void
    {
        $text = 'text';

        $formatter = new Formatter();

        self::assertEmpty($formatter->getFormats());

        self::assertSame($text, $formatter->formatText($text));
    }

    public function testStyle(): void
    {
        $text     = 'text';
        $style    = Style::BOLD->value;
        $styleEnd = Style::BOLD->getDefault();

        $formatter = new Formatter(new StyleFormat(Style::BOLD));

        self::assertSame("\033[{$style}m$text\033[{$styleEnd}m", $formatter->formatText($text));

        $formatter2 = $formatter->withFormats(new StyleFormat(Style::UNDERSCORE));
        $style2     = Style::UNDERSCORE->value;
        $style2End  = Style::UNDERSCORE->getDefault();

        self::assertNotSame($formatter, $formatter2);
        self::assertSame("\033[{$style2}m$text\033[{$style2End}m", $formatter2->formatText($text));
    }

    public function testTextColor(): void
    {
        $text     = 'text';
        $color    = TextColor::YELLOW->value;
        $colorEnd = TextColor::YELLOW->getDefault();

        $formatter = new Formatter(new TextColorFormat(TextColor::YELLOW));

        self::assertSame("\033[{$color}m$text\033[{$colorEnd}m", $formatter->formatText($text));

        $color2    = TextColor::GREEN->value;
        $color2End = TextColor::GREEN->getDefault();

        $formatter2 = $formatter->withFormats(new TextColorFormat(TextColor::GREEN));

        self::assertNotSame($formatter, $formatter2);
        self::assertSame("\033[{$color2}m$text\033[{$color2End}m", $formatter2->formatText($text));
    }

    public function testBackgroundColor(): void
    {
        $text     = 'text';
        $color    = BackgroundColor::YELLOW->value;
        $colorEnd = BackgroundColor::YELLOW->getDefault();

        $formatter = new Formatter(new BackgroundColorFormat(BackgroundColor::YELLOW));

        self::assertSame("\033[{$color}m$text\033[{$colorEnd}m", $formatter->formatText($text));

        $color2    = BackgroundColor::BLACK->value;
        $color2End = BackgroundColor::BLACK->getDefault();

        $formatter2 = $formatter->withFormats(new BackgroundColorFormat(BackgroundColor::BLACK));

        self::assertNotSame($formatter, $formatter2);
        self::assertSame("\033[{$color2}m$text\033[{$color2End}m", $formatter2->formatText($text));
    }

    public function testAll(): void
    {
        $text = 'text';

        $style    = Style::BOLD->value;
        $styleEnd = Style::BOLD->getDefault();

        $color    = TextColor::YELLOW->value;
        $colorEnd = TextColor::YELLOW->getDefault();

        $backgroundColor    = BackgroundColor::YELLOW->value;
        $backgroundColorEnd = BackgroundColor::YELLOW->getDefault();

        $formatter = new Formatter(
            new TextColorFormat(TextColor::YELLOW),
            new BackgroundColorFormat(BackgroundColor::YELLOW),
            new StyleFormat(Style::BOLD)
        );

        self::assertSame("\033[$color;$backgroundColor;{$style}m$text\033[$colorEnd;$backgroundColorEnd;{$styleEnd}m", $formatter->formatText($text));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFormatTextVectors')]
    public function testFormatTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array{formats: list<array<string, mixed>>, text: string} $input */
            return InteractionVectorFixture::formatter($input['formats'])->formatText($input['text']);
        });
    }
}
