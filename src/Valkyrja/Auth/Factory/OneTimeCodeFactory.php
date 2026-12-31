<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Factory;

use Random\RandomException;
use Valkyrja\Auth\Throwable\Exception\AuthInvalidOneTimeCodeLengthException;

use function random_int;
use function strlen;

class OneTimeCodeFactory
{
    /** @var non-empty-string */
    protected const string CHARACTERS = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * Generate a random one-time code.
     *
     * @param int $length The number of characters
     *
     * @throws AuthInvalidOneTimeCodeLengthException When the length is below 1
     * @throws RandomException                       When the host has no source of randomness
     *
     * @return non-empty-string
     */
    public static function generate(int $length): string
    {
        $max  = strlen(static::CHARACTERS) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= static::CHARACTERS[random_int(0, $max)];
        }

        if ($code === '') {
            throw new AuthInvalidOneTimeCodeLengthException('The one-time code length must be at least 1');
        }

        return $code;
    }
}
