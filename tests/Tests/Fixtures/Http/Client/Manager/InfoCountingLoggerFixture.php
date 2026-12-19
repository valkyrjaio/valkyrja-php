<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Client\Manager;

use Override;
use Stringable;
use Valkyrja\Log\Logger\NullLogger;

/**
 * A logger that counts the info messages it receives, for the log client vectors.
 */
final class InfoCountingLoggerFixture extends NullLogger
{
    public int $infoCount = 0;

    /**
     * @inheritDoc
     */
    #[Override]
    public function info(string|Stringable $message, array $context = []): void
    {
        $this->infoCount++;
    }
}
