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
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ExitCodeTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.enum.exit-code.value');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): int => InteractionVectorFixture::caseNamed(ExitCode::class, (string) $input)->value);
    }

    public function testCaseValuesMatchSysexits(): void
    {
        self::assertSame(0, ExitCode::SUCCESS->value);
        self::assertSame(1, ExitCode::ERROR->value);
        self::assertSame(64, ExitCode::USAGE_ERROR->value);
        self::assertSame(65, ExitCode::DATA_ERROR->value);
        self::assertSame(66, ExitCode::NO_INPUT->value);
        self::assertSame(67, ExitCode::NO_USER->value);
        self::assertSame(69, ExitCode::UNAVAILABLE->value);
        self::assertSame(70, ExitCode::SOFTWARE_ERROR->value);
        self::assertSame(71, ExitCode::OS_ERROR->value);
        self::assertSame(72, ExitCode::OS_FILE_ERROR->value);
        self::assertSame(73, ExitCode::CANT_CREATE->value);
        self::assertSame(74, ExitCode::IO_ERROR->value);
        self::assertSame(75, ExitCode::TEMP_FAIL->value);
        self::assertSame(76, ExitCode::PROTOCOL_ERROR->value);
        self::assertSame(77, ExitCode::NO_PERMISSION->value);
        self::assertSame(78, ExitCode::CONFIG_ERROR->value);
        self::assertSame(255, ExitCode::AUTO_EXIT->value);
    }
}
