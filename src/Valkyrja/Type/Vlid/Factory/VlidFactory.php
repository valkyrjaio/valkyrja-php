<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Type\Vlid\Factory;

use DateTimeInterface;
use InvalidArgumentException;
use Override;
use Random\RandomException;
use Valkyrja\Type\Throwable\Exception\Abstract\TypeRuntimeException;
use Valkyrja\Type\Ulid\Factory\UlidFactory;
use Valkyrja\Type\Vlid\Enum\Version;
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidException;

use function sprintf;
use function substr;

/**
 * Valkyrja Universally Unique Lexicographically Sortable Identifier (VLID)
 * A more precise version of a ULID where time must be down to the microsecond, and can sacrifice on randomness a
 * little while remaining 128 bit.
 */
class VlidFactory extends UlidFactory
{
    /** @var string */
    public const string REGEX = '[0-7]'
        . '[' . self::VALID_CHARACTERS . ']{12}'
        . '(?:'
        . '1[' . self::VALID_CHARACTERS . ']{12}'
        . '|2[' . self::VALID_CHARACTERS . ']{16}'
        . '|3[' . self::VALID_CHARACTERS . ']{8}'
        . '|4[' . self::VALID_CHARACTERS . ']{4}'
        . ')';

    /** @var Version */
    public const Version VERSION = Version::V1;

    /**
     * The last timestamp that the time of a VLID can hold.
     *
     * @var int
     */
    protected const int MAX_TIMESTAMP = 92233720367;

    /** @var string */
    protected const string FORMAT = '%013s%01s%04s%04s%04s';

    /** @var int */
    protected const int MAX_RANDOM_BYTES = 3;

    /** @var string */
    protected static string $time = '';

    /** @var bool */
    protected static bool $isTimeFromDateTime = false;

    /** @var array<int, int> */
    protected static array $randomBytes = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public static function generate(DateTimeInterface|null $dateTime = null, bool $lowerCase = false): string
    {
        // A current time never continues from the time of a given date, which can be in the future
        if ($dateTime === null && static::$isTimeFromDateTime) {
            static::$time = '';
        }

        $vlid = parent::generate($dateTime, $lowerCase);

        // A rejected date does not replace the time, so it does not reach this line
        static::$isTimeFromDateTime = $dateTime !== null;

        return $vlid;
    }

    /**
     * Generate a VLID v1.
     *
     * @param DateTimeInterface|null $dateTime  [optional] The date time to use when generating the ULID
     * @param bool                   $lowerCase [optional] Whether to return as lower case
     *
     * @throws InvalidArgumentException
     * @throws RandomException
     * @throws TypeRuntimeException
     */
    final public static function v1(DateTimeInterface|null $dateTime = null, bool $lowerCase = false): string
    {
        return VlidV1Factory::generate($dateTime, $lowerCase);
    }

    /**
     * Generate a VLID v2.
     *
     * @param DateTimeInterface|null $dateTime  [optional] The date time to use when generating the ULID
     * @param bool                   $lowerCase [optional] Whether to return as lower case
     *
     * @throws InvalidArgumentException
     * @throws RandomException
     * @throws TypeRuntimeException
     */
    final public static function v2(DateTimeInterface|null $dateTime = null, bool $lowerCase = false): string
    {
        return VlidV2Factory::generate($dateTime, $lowerCase);
    }

    /**
     * Generate a VLID v3.
     *
     * @param DateTimeInterface|null $dateTime  [optional] The date time to use when generating the ULID
     * @param bool                   $lowerCase [optional] Whether to return as lower case
     *
     * @throws InvalidArgumentException
     * @throws RandomException
     * @throws TypeRuntimeException
     */
    final public static function v3(DateTimeInterface|null $dateTime = null, bool $lowerCase = false): string
    {
        return VlidV3Factory::generate($dateTime, $lowerCase);
    }

    /**
     * Generate a VLID v4.
     *
     * @param DateTimeInterface|null $dateTime  [optional] The date time to use when generating the ULID
     * @param bool                   $lowerCase [optional] Whether to return as lower case
     *
     * @throws InvalidArgumentException
     * @throws RandomException
     * @throws TypeRuntimeException
     */
    final public static function v4(DateTimeInterface|null $dateTime = null, bool $lowerCase = false): string
    {
        return VlidV4Factory::generate($dateTime, $lowerCase);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function getTimeFromMicroTime(string $time): string
    {
        return substr($time, 11) . substr($time, 2, 8);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function getTimeFromDateTime(DateTimeInterface $dateTime): string
    {
        if ($dateTime->getTimestamp() > static::MAX_TIMESTAMP) {
            throw new InvalidArgumentException('The date must not be after October 7 of the year 4892.');
        }

        // microtime() has eight decimals, and a date has six
        return $dateTime->format('Uu') . '00';
    }

    /**
     * Format a time with random bytes.
     *
     * @param string $time The time
     */
    #[Override]
    protected static function formatTimeWithRandomBytes(string $time): string
    {
        return sprintf(static::FORMAT, $time, static::VERSION->value, ...static::getConvertedRandomBytesForFormat());
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function areAllRandomBytesMax(): bool
    {
        return static::$randomBytes === [1 => self::MAX_PART, self::MAX_PART, self::MAX_PART];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function unsetRandomByteParts(array &$randomBytes): void
    {
        unset($randomBytes[4], $randomBytes[5]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidVlidException("Invalid VLID $uid provided.");
    }
}
