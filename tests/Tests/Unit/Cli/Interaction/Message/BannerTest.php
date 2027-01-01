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
use Valkyrja\Cli\Interaction\Message\Banner;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Banner class.
 */
final class BannerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetTextVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.message.banner.get-text');
    }

    public function testText(): void
    {
        $text      = 'text';
        $formatter = new HighlightedTextFormatter();

        $message = new Message(text: $text, formatter: $formatter);

        $banner = new Banner(message: $message);

        self::assertStringContainsString($text, $banner->getText());
        self::assertStringContainsString($formatter->formatText("    $text    "), $banner->getFormattedText());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetTextVectors')]
    public function testGetTextVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var array{text: string} $input */
            return new Banner(new Message($input['text']))->getText();
        });
    }

    public function testTheBlankLinesAreAsWideAsTheText(): void
    {
        $banner = new Banner(message: new Message(text: 'text'));
        $blank  = '            ';

        self::assertSame("\n$blank\n    text    \n$blank\n", $banner->getText());
    }
}
