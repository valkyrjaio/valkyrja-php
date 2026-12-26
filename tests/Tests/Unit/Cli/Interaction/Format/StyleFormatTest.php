<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Format;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\Style;
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Format\Format;
use Valkyrja\Cli\Interaction\Format\StyleFormat;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the StyleFormat class.
 */
final class StyleFormatTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.format.style-format.construct');
    }

    public function testImplementsContract(): void
    {
        $format = new StyleFormat(Style::BOLD);

        self::assertInstanceOf(FormatContract::class, $format);
    }

    public function testExtendsFormat(): void
    {
        $format = new StyleFormat(Style::BOLD);

        self::assertInstanceOf(Format::class, $format);
    }

    public function testGetSetCode(): void
    {
        $format = new StyleFormat(Style::BOLD);

        self::assertSame((string) Style::BOLD->value, $format->getSetCode());
    }

    public function testGetUnsetCode(): void
    {
        $format = new StyleFormat(Style::BOLD);

        self::assertSame((string) Style::BOLD->getDefault(), $format->getUnsetCode());
    }

    public function testAllStyles(): void
    {
        $styles = [
            Style::BOLD,
            Style::UNDERSCORE,
            Style::BLINK,
            Style::INVERSE,
            Style::CONCEAL,
        ];

        /** @var Style $style */
        foreach ($styles as $style) {
            $format = new StyleFormat($style);

            self::assertSame((string) $style->value, $format->getSetCode());
            self::assertSame((string) $style->getDefault(), $format->getUnsetCode());
        }
    }

    public function testBoldStyle(): void
    {
        $format = new StyleFormat(Style::BOLD);

        self::assertSame('1', $format->getSetCode());
        self::assertSame((string) Style::BOLD->getDefault(), $format->getUnsetCode());
    }

    public function testUnderscoreStyle(): void
    {
        $format = new StyleFormat(Style::UNDERSCORE);

        self::assertSame('4', $format->getSetCode());
        self::assertSame((string) Style::UNDERSCORE->getDefault(), $format->getUnsetCode());
    }

    public function testBlinkStyle(): void
    {
        $format = new StyleFormat(Style::BLINK);

        self::assertSame('5', $format->getSetCode());
        self::assertSame((string) Style::BLINK->getDefault(), $format->getUnsetCode());
    }

    public function testInverseStyle(): void
    {
        $format = new StyleFormat(Style::INVERSE);

        self::assertSame('7', $format->getSetCode());
        self::assertSame((string) Style::INVERSE->getDefault(), $format->getUnsetCode());
    }

    public function testConcealStyle(): void
    {
        $format = new StyleFormat(Style::CONCEAL);

        self::assertSame('8', $format->getSetCode());
        self::assertSame((string) Style::CONCEAL->getDefault(), $format->getUnsetCode());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $format = new StyleFormat(InteractionVectorFixture::caseNamed(Style::class, (string) $input));

            return ['setCode' => $format->getSetCode(), 'unsetCode' => $format->getUnsetCode()];
        });
    }
}
