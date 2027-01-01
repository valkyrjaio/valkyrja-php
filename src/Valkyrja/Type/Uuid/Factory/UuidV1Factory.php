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
use Valkyrja\Type\Uuid\Enum\Version;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV1Exception;

use function bin2hex;
use function chr;
use function ctype_digit;
use function hexdec;
use function md5;
use function microtime;
use function ord;
use function pack;
use function preg_match;
use function random_bytes;
use function sprintf;
use function str_repeat;
use function strlen;
use function substr;

class UuidV1Factory extends UuidFactory
{
    /** @var string */
    public const string REGEX = self::REGEX_PART . '{8}-'
        . self::REGEX_PART . '{4}-'
        . '[1]'
        . self::REGEX_PART . '{3}-'
        . self::REGEX_VARIANT
        . self::REGEX_PART . '{3}-'
        . self::REGEX_PART . '{12}';

    /** @var Version */
    public const Version VERSION = Version::V1;

    /**
     * Generate v1 UUID.
     *
     * Version 1 UUIDs are time-based based. It can take an optional
     * node identifier based on mac address or a unique string id.
     *
     * @throws RandomException
     */
    public static function generate(string|null $node = null): string
    {
        $node ??= random_bytes(16);
        // nano second time (only micro second precision) since start of UTC
        /** @psalm-suppress InvalidOperand */
        $time = (microtime(true) * 10000000.00) + 0x01B21DD213814000;
        $time = pack('H*', sprintf('%016x', $time));

        $sequence    = random_bytes(2);
        $sequence[0] = chr(ord($sequence[0]) & 0x3F | 0x80);   // variant bits 10x
        $time[0]     = chr(ord($time[0]) & 0x0F | 0x10);       // version bits 0001

        if (! empty($node)) {
            // non hex string identifier
            if (preg_match('/[^a-f0-9]/is', $node)) {
                // base node off md5 hash for sequence
                $node = md5($node);
                // set multicast bit not IEEE 802 MAC
                $node = sprintf('%02x', (int) hexdec(substr($node, 0, 2)) | 1) . substr($node, 2, 10);
            } elseif (strlen($node) !== 12 && ctype_digit($node)) {
                $node = sprintf('%012x', (int) $node);
            }

            $len = strlen($node);

            if ($len > 12) {
                $node = substr($node, 0, 12);
            } elseif ($len < 12) {
                $node .= str_repeat('0', 12 - $len);
            }
        } else {
            // base node off random sequence
            $node = random_bytes(6);
            /** @var int<0, 255> $codepoint */
            $codepoint = ord($node[0]) | 1;
            // set multicast bit not IEEE 802 MAC
            $node[0] = chr($codepoint);
            $node    = bin2hex($node);
        }

        return bin2hex($time[4] . $time[5] . $time[6] . $time[7])    // time low
            . '-' . bin2hex($time[2] . $time[3])                     // time med
            . '-' . bin2hex($time[0] . $time[1])                     // time hi
            . '-' . bin2hex($sequence)                                      // seq
            . '-' . $node;                                                  // node
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function throwInvalidException(string $uid): never
    {
        throw new InvalidUuidV1Exception("Invalid UUID V1 $uid provided.");
    }
}
