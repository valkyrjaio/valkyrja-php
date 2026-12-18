<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Vector;

use Override;
use Valkyrja\Tests\Fixtures\Http\Middleware\Abstract\VectorMiddlewareFixture;

/**
 * A vector middleware that records its name and returns its own result without calling the handler.
 */
final class ShortCircuitMiddlewareFixture extends VectorMiddlewareFixture
{
    #[Override]
    protected function shortCircuits(): bool
    {
        return true;
    }
}
