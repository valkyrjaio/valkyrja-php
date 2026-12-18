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
use Valkyrja\Event\Provider\Contract\ListenerProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeLeafProviderFixture;

/**
 * A leaf of the provider-tree vector fixture that stands for a listener provider, labeled by its neutral id.
 */
final class TreeListenerProviderFixture extends TreeLeafProviderFixture implements ListenerProviderContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function getListenerClasses(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getListeners(): array
    {
        return [];
    }
}
