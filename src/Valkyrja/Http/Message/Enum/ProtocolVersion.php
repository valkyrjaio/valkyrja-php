<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Enum;

use Valkyrja\Http\Message\Throwable\Exception\HttpMessageInvalidProtocolVersionException;

enum ProtocolVersion: string
{
    case V1   = '1.0';
    case V1_1 = '1.1';
    case V2   = '2';
    case V3   = '3';

    /**
     * Get the protocol version from a version that a server or a PSR message gives.
     *
     * @throws HttpMessageInvalidProtocolVersionException
     */
    public static function fromVersion(string $version): self
    {
        return match ($version) {
            '2.0'   => self::V2,
            '3.0'   => self::V3,
            default => self::tryFrom($version)
                ?? throw new HttpMessageInvalidProtocolVersionException("Invalid protocol version `$version` provided"),
        };
    }
}
