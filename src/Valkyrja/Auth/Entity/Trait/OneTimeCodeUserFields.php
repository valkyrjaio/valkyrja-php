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

trait OneTimeCodeUserFields
{
    /**
     * The hash of the one-time code.
     *
     * @var non-empty-string|null
     */
    protected string|null $one_time_code = null;

    /**
     * The Unix timestamp at which the one-time code expires.
     *
     * @var int|null
     */
    protected int|null $one_time_code_expiration = null;
}
