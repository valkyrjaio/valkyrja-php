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
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidV1Exception;

/**
 * Valkyrja Universally Unique Lexicographically Sortable Identifier (VLID)
 * A more precise version of a ULID where time must be down to the microsecond, and can sacrifice on randomness a
 * little while remaining 128 bit.
 */
class VlidV1Factory extends VlidFactory
{
    /** @var string */
    public const string REGEX = '[0-7]'
        . '[' . self::VALID_CHARACTERS . ']{12}'
        . '[1]'
        . '[' . self::VALID_CHARACTERS . ']{12}';

    /** @var Version */
    public const Version VERSION = Version::V1;

    /** @var string */
    protected const string FORMAT = '%013s%01s%04s%04s%04s';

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
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidVlidV1Exception("Invalid VLID V1 $uid provided.");
    }
}
