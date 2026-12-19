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
use Valkyrja\Cli\Interaction\Enum\TextColor;
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Format\Format;
use Valkyrja\Cli\Interaction\Format\TextColorFormat;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the TextColorFormat class.
 */
final class TextColorFormatTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.format.text-color-format.construct');
    }

    public function testImplementsContract(): void
    {
        $format = new TextColorFormat(TextColor::RED);

        self::assertInstanceOf(FormatContract::class, $format);
    }

    public function testExtendsFormat(): void
    {
        $format = new TextColorFormat(TextColor::RED);

        self::assertInstanceOf(Format::class, $format);
    }

    public function testGetSetCode(): void
    {
        $format = new TextColorFormat(TextColor::RED);

        self::assertSame((string) TextColor::RED->value, $format->getSetCode());
    }

    public function testGetUnsetCode(): void
    {
        $format = new TextColorFormat(TextColor::RED);

        self::assertSame((string) TextColor::RED->getDefault(), $format->getUnsetCode());
    }

    public function testDifferentColors(): void
    {
        $colors = [
            TextColor::BLACK,
            TextColor::RED,
            TextColor::GREEN,
            TextColor::YELLOW,
            TextColor::BLUE,
            TextColor::MAGENTA,
            TextColor::CYAN,
            TextColor::WHITE,
        ];

        /** @var TextColor $color */
        foreach ($colors as $color) {
            $format = new TextColorFormat($color);

            self::assertSame((string) $color->value, $format->getSetCode());
            self::assertSame((string) $color->getDefault(), $format->getUnsetCode());
        }
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $format = new TextColorFormat(InteractionVectorFixture::caseNamed(TextColor::class, (string) $input));

            return ['setCode' => $format->getSetCode(), 'unsetCode' => $format->getUnsetCode()];
        });
    }
}
