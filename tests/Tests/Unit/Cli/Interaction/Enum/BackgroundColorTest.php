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
use Valkyrja\Cli\Interaction\Enum\BackgroundColor;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class BackgroundColorTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDefaultVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.enum.background-color.get-default');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.enum.background-color.value');
    }

    public function testCaseValues(): void
    {
        self::assertSame(40, BackgroundColor::BLACK->value);
        self::assertSame(47, BackgroundColor::WHITE->value);
        self::assertSame(100, BackgroundColor::DARK_GRAY->value);
        self::assertSame(107, BackgroundColor::LIGHT_WHITE->value);
    }

    public function testCasesCount(): void
    {
        self::assertCount(16, BackgroundColor::cases());
    }

    public function testGetDefaultReturnsResetCode(): void
    {
        self::assertSame(49, BackgroundColor::BLACK->getDefault());
        self::assertSame(49, BackgroundColor::LIGHT_WHITE->getDefault());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetDefaultVectors')]
    public function testGetDefaultVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): int => InteractionVectorFixture::caseNamed(BackgroundColor::class, (string) $input)->getDefault());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): int => InteractionVectorFixture::caseNamed(BackgroundColor::class, (string) $input)->value);
    }
}
