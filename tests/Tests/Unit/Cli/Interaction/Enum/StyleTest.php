<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\Style;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class StyleTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{Style, int}>
     */
    public static function provideDefaults(): array
    {
        return [
            'bold'       => [Style::BOLD, 22],
            'underscore' => [Style::UNDERSCORE, 24],
            'blink'      => [Style::BLINK, 25],
            'inverse'    => [Style::INVERSE, 27],
            'conceal'    => [Style::CONCEAL, 28],
        ];
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDefaultVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.enum.style.get-default');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.enum.style.value');
    }

    public function testCaseValues(): void
    {
        self::assertSame(1, Style::BOLD->value);
        self::assertSame(4, Style::UNDERSCORE->value);
        self::assertSame(5, Style::BLINK->value);
        self::assertSame(7, Style::INVERSE->value);
        self::assertSame(8, Style::CONCEAL->value);
    }

    public function testCasesCount(): void
    {
        self::assertCount(5, Style::cases());
    }

    #[DataProvider('provideDefaults')]
    public function testGetDefaultMatchesEachCase(Style $style, int $expected): void
    {
        self::assertSame($expected, $style->getDefault());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetDefaultVectors')]
    public function testGetDefaultVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): int => InteractionVectorFixture::caseNamed(Style::class, (string) $input)->getDefault());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): int => InteractionVectorFixture::caseNamed(Style::class, (string) $input)->value);
    }
}
