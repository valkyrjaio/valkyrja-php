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

interface OneTimeCodeAttemptUserContract extends OneTimeCodeUserContract
{
    /**
     * Get the number of attempts that one code allows, or zero for no limit.
     *
     * A number below zero allows no attempt.
     */
    public static function getCodeAttemptsLimit(): int;

    /**
     * Get the code attempts field.
     *
     * @return non-empty-string
     */
    public static function getCodeAttemptsField(): string;

    /**
     * Get the number of attempts made on the stored one-time code.
     */
    public function getCodeAttemptsValue(): int;
}
