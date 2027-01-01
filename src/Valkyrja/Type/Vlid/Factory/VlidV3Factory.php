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

use Override;
use Valkyrja\Type\Vlid\Enum\Version;
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidV3Exception;

/**
 * Valkyrja Universally Unique Lexicographically Sortable Identifier (VLID)
 * A more precise version of a ULID where time must be down to the microsecond, and  80 bits of randomness is required.
 * A shortened version of a VLID where less random bytes is acceptable.
 */
class VlidV3Factory extends VlidFactory
{
    /** @var string */
    public const string REGEX = '[0-7]'
        . '[' . self::VALID_CHARACTERS . ']{12}'
        . '[3]'
        . '[' . self::VALID_CHARACTERS . ']{8}';

    /** @var Version */
    public const Version VERSION = Version::V3;

    /** @var string */
    protected const string FORMAT = '%013s%01s%04s%04s';

    /** @var int */
    protected const int MAX_RANDOM_BYTES = 2;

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
    protected static function areAllRandomBytesMax(): bool
    {
        return static::$randomBytes === [1 => self::MAX_PART, self::MAX_PART];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function unsetRandomByteParts(array &$randomBytes): void
    {
        unset($randomBytes[3], $randomBytes[4], $randomBytes[5]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidVlidV3Exception("Invalid VLID V3 $uid provided.");
    }
}
