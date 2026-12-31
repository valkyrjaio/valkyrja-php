<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Entity\Contract;

interface OneTimeCodeUserContract extends UserContract
{
    /**
     * Get the one-time code field.
     *
     * @return non-empty-string
     */
    public static function getOneTimeCodeField(): string;

    /**
     * Get the one-time code expiration field.
     *
     * @return non-empty-string
     */
    public static function getOneTimeCodeExpirationField(): string;

    /**
     * Get the stored one-time code value, or an empty string when no one-time code is stored.
     */
    public function getOneTimeCodeValue(): string;

    /**
     * Get the Unix timestamp at which the one-time code expires, or zero when no one-time code is stored.
     */
    public function getOneTimeCodeExpirationValue(): int;
}
