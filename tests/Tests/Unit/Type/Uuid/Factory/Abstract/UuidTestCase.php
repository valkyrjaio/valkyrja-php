<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Uuid\Factory\Abstract;

use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Uuid\Enum\Version;

use function bin2hex;
use function hex2bin;
use function hexdec;
use function microtime;
use function str_repeat;
use function str_replace;
use function substr;

abstract class UuidTestCase extends TestCase
{
    /**
     * Assert which bits of a generated UUID change, and the value of each bit that never does.
     *
     * @param callable(int): string $generate Generate a UUID for a number
     * @param string                $changes  The bits that change, in the format of a UUID
     * @param string                $fixed    The value of every other bit, in the format of a UUID
     */
    protected static function assertGeneratedBits(callable $generate, string $changes, string $fixed): void
    {
        $first   = self::toBytes($generate(0));
        $mask    = self::toBytes($changes);
        $changed = str_repeat("\0", 16);
        $copies  = [];

        // A random bit stays the same in all of them about once in 10^60 runs
        for ($i = 1; $i <= 200; $i++) {
            $bytes = self::toBytes($generate($i));
            $changed |= $first ^ $bytes;

            for ($offset = 1; $offset < 16; $offset++) {
                // The bits that differ between each byte and the byte at the offset after it
                $copies[$offset] = ($copies[$offset] ?? '') | (substr($bytes, $offset) ^ substr($bytes, 0, -$offset));
            }
        }

        foreach ($copies as $offset => $differences) {
            $shared = substr($mask, $offset) & substr($mask, 0, -$offset);

            self::assertSame(bin2hex($shared), bin2hex($differences & $shared), "No byte copies the byte $offset before it");
        }

        self::assertSame(bin2hex($mask), bin2hex($changed));
        self::assertSame(bin2hex(self::toBytes($fixed)), bin2hex($first & ~$changed));
    }

    /**
     * Assert that a generated UUID holds the time of its generation.
     *
     * @param callable(): string       $generate Generate a UUID
     * @param callable(string): string $time     Get the 15 hexadecimal digits of the time from a UUID
     */
    protected static function assertGeneratedTime(callable $generate, callable $time): void
    {
        // A wrong order of the last digits can fall into the time frame by chance, but not every time
        for ($i = 0; $i < 20; $i++) {
            $before = microtime(true);
            $uuid   = $generate();
            $after  = microtime(true);

            // The time counts steps of 100 nanoseconds since 1582-10-15
            $seconds = ((int) hexdec($time($uuid)) - 0x01B21DD213814000) / 10_000_000;

            // A float holds a time of this size with an error of a few microseconds
            self::assertGreaterThanOrEqual($before - 0.00001, $seconds);
            self::assertLessThanOrEqual($after + 0.00001, $seconds);
        }
    }

    /**
     * Get the 16 bytes of a UUID.
     */
    private static function toBytes(string $uuid): string
    {
        return (string) hex2bin(str_replace('-', '', $uuid));
    }

    protected function ensureVersionInGeneratedString(Version $version, string $generated): void
    {
        self::assertSame((string) $version->value, $generated[14]);
    }
}
