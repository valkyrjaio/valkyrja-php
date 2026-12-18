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
use Valkyrja\Container\Provider\Contract\ServiceProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeLeafProviderFixture;

/**
 * A leaf of the provider-tree vector fixture that stands for a service provider, labeled by its neutral id.
 */
final class TreeServiceProviderFixture extends TreeLeafProviderFixture implements ServiceProviderContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function publishers(): array
    {
        return [];
    }
}
