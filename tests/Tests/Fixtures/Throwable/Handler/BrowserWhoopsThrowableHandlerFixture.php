<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Throwable\Handler;

use Override;
use Valkyrja\Throwable\Handler\WhoopsThrowableHandler;

/**
 * A whoops throwable handler that runs as it does for a web request.
 */
final class BrowserWhoopsThrowableHandlerFixture extends WhoopsThrowableHandler
{
    #[Override]
    protected function isCommandLine(): bool
    {
        return false;
    }
}
