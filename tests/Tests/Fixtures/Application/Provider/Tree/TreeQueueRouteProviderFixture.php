<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Provider\Tree;

use Override;
use Valkyrja\Queue\Routing\Provider\Contract\QueueRouteProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeLeafProviderFixture;

/**
 * A leaf of the provider-tree vector fixture that stands for a queue route provider, labeled by its neutral id.
 */
final class TreeQueueRouteProviderFixture extends TreeLeafProviderFixture implements QueueRouteProviderContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function getControllerClasses(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRoutes(): array
    {
        return [];
    }
}
