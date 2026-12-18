<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Event\Vector;

use Psr\EventDispatcher\StoppableEventInterface;
use Valkyrja\Event\Contract\DispatchCollectableEventContract;

/**
 * The event that the vectors name unstopped-event: stoppable, never stopped, and collecting each dispatch.
 */
final class UnstoppedEventFixture implements DispatchCollectableEventContract, StoppableEventInterface
{
    /** @var list<mixed> */
    private array $dispatches = [];

    public function addDispatch(mixed $dispatch): void
    {
        $this->dispatches[] = $dispatch;
    }

    /**
     * @return list<mixed>
     */
    public function getDispatches(): array
    {
        return $this->dispatches;
    }

    public function isPropagationStopped(): bool
    {
        return false;
    }
}
