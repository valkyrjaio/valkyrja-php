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
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Format\Format;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Format class.
 */
final class FormatTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.format.format.construct');
    }

    public function testImplementsContract(): void
    {
        $format = new Format('1', '22');

        self::assertInstanceOf(FormatContract::class, $format);
    }

    public function testConstructor(): void
    {
        $setCode   = '1';
        $unsetCode = '22';

        $format  = new Format(...[
            'setCode'   => $setCode,
            'unsetCode' => $unsetCode,
        ]);

        self::assertSame($setCode, $format->getSetCode());
        self::assertSame($unsetCode, $format->getUnsetCode());
    }

    public function testGetSetCode(): void
    {
        $setCode = '1';
        $format  = new Format($setCode, '22');

        self::assertSame($setCode, $format->getSetCode());
    }

    public function testGetUnsetCode(): void
    {
        $unsetCode = '22';
        $format    = new Format('1', $unsetCode);

        self::assertSame($unsetCode, $format->getUnsetCode());
    }

    public function testWithSetCode(): void
    {
        $format     = new Format('1', '22');
        $newSetCode = '4';
        $newFormat  = $format->withSetCode($newSetCode);

        self::assertNotSame($format, $newFormat);
        self::assertSame('1', $format->getSetCode());
        self::assertSame($newSetCode, $newFormat->getSetCode());
        self::assertSame('22', $newFormat->getUnsetCode());
    }

    public function testWithUnsetCode(): void
    {
        $format       = new Format('1', '22');
        $newUnsetCode = '24';
        $newFormat    = $format->withUnsetCode($newUnsetCode);

        self::assertNotSame($format, $newFormat);
        self::assertSame('22', $format->getUnsetCode());
        self::assertSame($newUnsetCode, $newFormat->getUnsetCode());
        self::assertSame('1', $newFormat->getSetCode());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{setCode: string, unsetCode: string} $input */
            $format = new Format($input['setCode'], $input['unsetCode']);

            return ['setCode' => $format->getSetCode(), 'unsetCode' => $format->getUnsetCode()];
        });
    }
}
