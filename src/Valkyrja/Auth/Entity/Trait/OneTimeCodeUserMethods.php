<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Entity\Trait;

use Valkyrja\Auth\Constant\UserField;

use function is_int;
use function is_string;

trait OneTimeCodeUserMethods
{
    /**
     * @inheritDoc
     *
     * @return non-empty-string
     */
    public static function getOneTimeCodeField(): string
    {
        return UserField::ONE_TIME_CODE;
    }

    /**
     * @inheritDoc
     *
     * @return non-empty-string
     */
    public static function getOneTimeCodeExpirationField(): string
    {
        return UserField::ONE_TIME_CODE_EXPIRATION;
    }

    /**
     * @inheritDoc
     */
    public function getOneTimeCodeValue(): string
    {
        /** @var scalar|object|array<array-key, mixed>|resource|null $value */
        $value = $this->__get(static::getOneTimeCodeField());

        return is_string($value) ? $value : '';
    }

    /**
     * @inheritDoc
     */
    public function getOneTimeCodeExpirationValue(): int
    {
        /** @var scalar|object|array<array-key, mixed>|resource|null $value */
        $value = $this->__get(static::getOneTimeCodeExpirationField());

        return is_int($value) ? $value : 0;
    }
}
