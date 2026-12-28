<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Auth\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Auth\Factory\OneTimeCodeFactory;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidOneTimeCodeLengthException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_unique;
use function count;
use function str_split;

final class OneTimeCodeFactoryTest extends TestCase
{
    /**
     * @return array<string, array{int}>
     */
    public static function validLengths(): array
    {
        return [
            'one'     => [1],
            'default' => [8],
            'long'    => [40],
        ];
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidLengths(): array
    {
        return [
            'zero'     => [0],
            'negative' => [-1],
        ];
    }

    #[DataProvider('validLengths')]
    public function testGenerateMakesACodeOfTheLength(int $length): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9A-HJKMNP-TV-Z]{' . $length . '}$/',
            OneTimeCodeFactory::generate($length)
        );
    }

    public function testGenerateUsesEveryCharacter(): void
    {
        // The chance that 5000 random characters leave out one of the 32 is below 1 in 10^67
        self::assertCount(32, array_unique(str_split(OneTimeCodeFactory::generate(5000))));
    }

    public function testGenerateMakesANewCodeEachTime(): void
    {
        $codes = [];

        for ($i = 0; $i < 100; $i++) {
            $codes[] = OneTimeCodeFactory::generate(20);
        }

        self::assertSame(100, count(array_unique($codes)));
    }

    #[DataProvider('invalidLengths')]
    public function testGenerateThrowsForALengthBelowOne(int $length): void
    {
        $this->expectException(AuthInvalidOneTimeCodeLengthException::class);
        $this->expectExceptionMessage('The one-time code length must be at least 1');

        OneTimeCodeFactory::generate($length);
    }
}
