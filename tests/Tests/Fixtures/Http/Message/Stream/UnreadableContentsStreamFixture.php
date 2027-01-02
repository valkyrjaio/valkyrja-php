<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Message\Stream;

use Override;
use RuntimeException;
use Valkyrja\Http\Message\Stream\Stream;

/**
 * Fails when the contents are read.
 */
final class UnreadableContentsStreamFixture extends Stream
{
    #[Override]
    public function getContents(): string
    {
        throw new RuntimeException('Read failure.');
    }
}
