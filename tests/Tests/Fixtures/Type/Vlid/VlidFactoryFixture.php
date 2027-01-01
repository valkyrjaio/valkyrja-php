<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Type\Vlid;

use DateTimeInterface;
use Valkyrja\Type\Vlid\Factory\VlidFactory;

/**
 * Test wrapper for Vlid to expose protected methods and allow state manipulation.
 */
final class VlidFactoryFixture extends VlidFactory
{
    /**
     * Set the time static property.
     */
    public static function setTime(string $time): void
    {
        self::$time = $time;
    }

    /**
     * Get the time static property.
     */
    public static function getStoredTime(): string
    {
        return self::$time;
    }

    /**
     * Set the random bytes static property.
     *
     * @param array<int, int> $randomBytes
     */
    public static function setRandomBytes(array $randomBytes): void
    {
        self::$randomBytes = $randomBytes;
    }

    /**
     * Get the random bytes static property.
     *
     * @return array<int, int>
     */
    public static function getRandomBytes(): array
    {
        return self::$randomBytes;
    }

    /**
     * Expose getTimeFromDateTime for testing.
     */
    public static function testGetTimeFromDateTime(DateTimeInterface $dateTime): string
    {
        return self::getTimeFromDateTime($dateTime);
    }

    /**
     * Expose areAllRandomBytesMax for testing.
     */
    public static function testAreAllRandomBytesMax(): bool
    {
        return self::areAllRandomBytesMax();
    }

    /**
     * Reset static state for clean testing.
     */
    public static function reset(): void
    {
        self::$time               = '';
        self::$isTimeFromDateTime = false;
        self::$randomBytes        = [];
    }
}
