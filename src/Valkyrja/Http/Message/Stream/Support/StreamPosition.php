<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Stream\Support;

use Valkyrja\Http\Message\Stream\Contract\StreamContract;

class StreamPosition
{
    /**
     * Move a stream to its start, when the stream can seek.
     */
    public static function rewind(StreamContract $stream): void
    {
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
    }
}
