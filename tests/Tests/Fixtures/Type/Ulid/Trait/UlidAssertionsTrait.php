<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Type\Ulid\Trait;

use DateTimeImmutable;
use DateTimeInterface;

use function array_map;
use function intval;
use function str_split;
use function strtr;
use function substr;

/**
 * Assertions on the characters of a ULID or a VLID.
 */
trait UlidAssertionsTrait
{
    /**
     * Get the number that Crockford Base32 characters hold.
     */
    protected static function toNumber(string $characters): int
    {
        return intval(strtr($characters, 'ABCDEFGHJKMNPQRSTVWXYZ', 'abcdefghijklmnopqrstuv'), 32);
    }

    /**
     * Assert that every bit after the given position is random.
     *
     * @param callable(DateTimeInterface): string $generate Generate an id for a date
     * @param int                                 $position The position of the first random character
     */
    protected static function assertEachBitIsRandom(callable $generate, int $position): void
    {
        $getNumbers = static fn (int $time): array => array_map(
            self::toNumber(...),
            str_split(substr($generate(new DateTimeImmutable("@$time")), $position))
        );

        $first   = $getNumbers(0);
        $changed = array_map(static fn (int $number): int => 0, $first);

        // A new time draws new bits. One bit stays the same in all of them about once in 10^60 runs.
        for ($time = 1; $time <= 200; $time++) {
            foreach ($getNumbers($time) as $index => $number) {
                $changed[$index] |= $number ^ $first[$index];
            }
        }

        self::assertSame(array_map(static fn (int $number): int => 0b11111, $first), $changed);
    }

    /**
     * Assert that a factory whose random parts are at their maximum moves to the next step of time.
     *
     * @param callable(DateTimeInterface): string $generate Generate an id for a date
     * @param int                                 $length   The length of the time
     */
    protected static function assertTheTimeMovesOnAfterTheLastRandomValue(callable $generate, int $length): void
    {
        $date = new DateTimeImmutable('@1469918176.385');

        $first  = $generate($date);
        $second = $generate($date);

        self::assertSame(self::toNumber(substr($first, 0, $length)) + 1, self::toNumber(substr($second, 0, $length)));
    }
}
