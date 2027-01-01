<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Type\Uuid\Factory;

use Override;
use RuntimeException;
use Valkyrja\Type\Uuid\Enum\Version;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV5Exception;

use function hexdec;
use function sha1;
use function sprintf;
use function substr;

class UuidV5Factory extends UuidFactory
{
    /** @var string */
    public const string REGEX = self::REGEX_PART . '{8}-'
        . self::REGEX_PART . '{4}-'
        . '[5]'
        . self::REGEX_PART . '{3}-'
        . self::REGEX_VARIANT
        . self::REGEX_PART . '{3}-'
        . self::REGEX_PART . '{12}';

    /** @var Version */
    public const Version VERSION = Version::V5;

    /**
     * Generate a v5 UUID.
     *
     * @throws RuntimeException
     */
    public static function generate(string $namespace, string $name): string
    {
        // Calculate hash value
        $hash = sha1(static::convertToBits($namespace) . $name);

        return sprintf(
            '%08s-%04s-%04x-%04x-%12s',
            // 32 bits for "time_low"
            substr($hash, 0, 8),
            // 16 bits for "time_mid"
            substr($hash, 8, 4),
            // 16 bits for "time_hi_and_version",
            // four most significant bits holds version number 5
            (hexdec(substr($hash, 12, 4)) & 0x0FFF) | 0x5000,
            // 16 bits, 8 bits for "clk_seq_hi_res",
            // 8 bits for "clk_seq_low",
            // two most significant bits holds zero and one for variant DCE1.1
            (hexdec(substr($hash, 16, 4)) & 0x3FFF) | 0x8000,
            // 48 bits for "node"
            substr($hash, 20, 12)
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidUuidV5Exception("Invalid UUID V5 $uid provided.");
    }
}
