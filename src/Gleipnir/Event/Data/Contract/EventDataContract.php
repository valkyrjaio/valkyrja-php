<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Event\Data\Contract;

use Closure;

interface EventDataContract
{
    /**
     * Get the listener names of each event, keyed by event id.
     *
     * @return array<class-string, array<string, string>>
     */
    public function getEvents(): array;

    /**
     * Get the listener factories, keyed by listener name.
     *
     * @return array<string, Closure():ListenerContract>
     */
    public function getListeners(): array;
}
