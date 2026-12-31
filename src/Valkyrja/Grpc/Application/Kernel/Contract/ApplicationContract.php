<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Application\Kernel\Contract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract as Contract;
use Valkyrja\Grpc\Routing\Provider\Contract\GrpcRouteProviderContract;

interface ApplicationContract extends Contract
{
    /**
     * Get all the registered components' gRPC providers.
     *
     * @return GrpcRouteProviderContract[]
     */
    #[Override]
    public function getGrpcProviders(): array;
}
