<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Crypt\Throwable\Exception;

use Throwable;
use Valkyrja\Crypt\Throwable\Exception\Abstract\CryptRuntimeException;

class CryptMissingKeyException extends CryptRuntimeException
{
    public function __construct(int $code = 0, Throwable|null $previous = null)
    {
        parent::__construct('No crypt key is set. Set the application key, or pass a key to the operation.', $code, $previous);
    }
}
