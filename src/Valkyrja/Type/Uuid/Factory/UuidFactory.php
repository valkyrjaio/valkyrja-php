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
use Random\RandomException;
use RuntimeException;
use Valkyrja\Type\Uid\Factory\UidFactory;
use Valkyrja\Type\Uuid\Enum\Version;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidException;

use function chr;
use function hexdec;
use function str_replace;
use function strlen;

class UuidFactory extends UidFactory
{
    /** @var string */
    public const string REGEX = self::REGEX_PART . '{8}-'
        . self::REGEX_PART . '{4}-'
        . '[1-8]'
        . self::REGEX_PART . '{3}-'
        . self::REGEX_VARIANT
        . self::REGEX_PART . '{3}-'
        . self::REGEX_PART . '{12}';

    /** @var Version */
    public const Version VERSION = Version::V1;

    /** @var string */
    protected const string REGEX_PART = '[0-9A-Fa-f]';

    /**
     * RFC 9562 sets the variant bits to 10, so the first digit of the fourth group is 8, 9, a, or b.
     *
     * @var string
     */
    protected const string REGEX_VARIANT = '[89abAB]';

    /**
     * Generate v1 UUID.
     *
     * Version 1 UUIDs are time-based based. It can take an optional
     * node identifier based on mac address or a unique string id.
     *
     * @throws RandomException
     */
    final public static function v1(string|null $node = null): string
    {
        return UuidV1Factory::generate($node);
    }

    /**
     * Generate a v3 UUID.
     *
     * @throws RuntimeException
     */
    final public static function v3(string $namespace, string $name): string
    {
        return UuidV3Factory::generate($namespace, $name);
    }

    /**
     * Generate a v4 UUID.
     *
     * @throws RandomException
     */
    final public static function v4(): string
    {
        return UuidV4Factory::generate();
    }

    /**
     * Generate a v5 UUID.
     *
     * @throws RuntimeException
     */
    final public static function v5(string $namespace, string $name): string
    {
        return UuidV5Factory::generate($namespace, $name);
    }

    /**
     * Generate a v6 UUID.
     *
     * @throws RandomException
     */
    final public static function v6(string|null $node = null): string
    {
        return UuidV6Factory::generate($node);
    }

    /**
     * Convert a UUID to bits.
     */
    protected static function convertToBits(string $uuid): string
    {
        // NOTE: Purposefully left as UUID to ensure we accept any valid UUID, not just one that uses this method
        $uuidClass = self::class;
        $uuidClass::validate($uuid);

        // Get hexadecimal components of namespace
        $hex = str_replace(['-', '{', '}'], '', $uuid);
        // Binary Value
        $string = '';
        // The length of the namespace
        $length = strlen($hex);

        // Convert Namespace UUID to bits
        for ($i = 0; $i < $length; $i += 2) {
            /** @var int<0, 255> $codepoint */
            $codepoint = (int) hexdec($hex[$i] . $hex[$i + 1]);
            $string .= chr($codepoint);
        }

        return $string;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidUuidException("Invalid UUID $uid provided.");
    }
}
