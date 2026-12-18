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
use Valkyrja\Grpc\Routing\Provider\Contract\GrpcRouteProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeLeafProviderFixture;

/**
 * A leaf of the provider-tree vector fixture that stands for a gRPC route provider, labeled by its neutral id.
 */
final class TreeGrpcRouteProviderFixture extends TreeLeafProviderFixture implements GrpcRouteProviderContract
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
