<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Session;

use Override;
use SessionHandler;

/**
 * A session store that cannot remove a session.
 */
final class FailingDestroySessionHandlerFixture extends SessionHandler
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function destroy(string $id): bool
    {
        return false;
    }
}
