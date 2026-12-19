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
use Valkyrja\Cli\Interaction\Enum\BackgroundColor;
use Valkyrja\Cli\Interaction\Format\BackgroundColorFormat;
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Format\Format;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the BackgroundColorFormat class.
 */
final class BackgroundColorFormatTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.format.background-color-format.construct');
    }

    public function testImplementsContract(): void
    {
        $format = new BackgroundColorFormat(BackgroundColor::RED);

        self::assertInstanceOf(FormatContract::class, $format);
    }

    public function testExtendsFormat(): void
    {
        $format = new BackgroundColorFormat(BackgroundColor::RED);

        self::assertInstanceOf(Format::class, $format);
    }

    public function testGetSetCode(): void
    {
        $format = new BackgroundColorFormat(BackgroundColor::RED);

        self::assertSame((string) BackgroundColor::RED->value, $format->getSetCode());
    }

    public function testGetUnsetCode(): void
    {
        $format = new BackgroundColorFormat(BackgroundColor::RED);

        self::assertSame((string) BackgroundColor::RED->getDefault(), $format->getUnsetCode());
    }

    public function testDifferentColors(): void
    {
        $colors = [
            BackgroundColor::BLACK,
            BackgroundColor::RED,
            BackgroundColor::GREEN,
            BackgroundColor::YELLOW,
            BackgroundColor::BLUE,
            BackgroundColor::MAGENTA,
            BackgroundColor::CYAN,
            BackgroundColor::WHITE,
        ];

        /** @var BackgroundColor $color */
        foreach ($colors as $color) {
            $format = new BackgroundColorFormat($color);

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
            $format = new BackgroundColorFormat(InteractionVectorFixture::caseNamed(BackgroundColor::class, (string) $input));

            return ['setCode' => $format->getSetCode(), 'unsetCode' => $format->getUnsetCode()];
        });
    }
}
