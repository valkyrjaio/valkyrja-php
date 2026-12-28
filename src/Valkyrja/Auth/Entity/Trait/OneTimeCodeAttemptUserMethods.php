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
use Valkyrja\Auth\Throwable\Exception\AuthUnexpectedCodeAttemptsValueException;

use function is_int;

trait OneTimeCodeAttemptUserMethods
{
    /**
     * @inheritDoc
     */
    public static function getCodeAttemptsLimit(): int
    {
        return 3;
    }

    /**
     * @inheritDoc
     *
     * @return non-empty-string
     */
    public static function getCodeAttemptsField(): string
    {
        return UserField::CODE_ATTEMPTS;
    }

    /**
     * @inheritDoc
     */
    public function getCodeAttemptsValue(): int
    {
        /** @var scalar|object|array<array-key, mixed>|resource|null $value */
        $value = $this->__get(static::getCodeAttemptsField());

        if (is_int($value)) {
            return $value;
        }

        throw new AuthUnexpectedCodeAttemptsValueException('Code attempts field value should be an integer');
    }
}
