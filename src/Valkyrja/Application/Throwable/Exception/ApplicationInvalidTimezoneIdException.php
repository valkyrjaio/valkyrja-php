<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Throwable\Exception;

use Throwable;
use Valkyrja\Application\Throwable\Exception\Abstract\ApplicationInvalidArgumentException;

class ApplicationInvalidTimezoneIdException extends ApplicationInvalidArgumentException
{
    /**
     * @param string $timezone The timezone id that does not exist
     */
    public function __construct(
        string $timezone,
        int $code = 0,
        Throwable|null $previous = null
    ) {
        parent::__construct("Timezone id `$timezone` does not exist.", $code, $previous);
    }
}
