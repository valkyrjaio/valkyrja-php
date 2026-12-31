<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Application\Provider\Contract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract as Contract;
use Valkyrja\Grpc\Routing\Provider\Contract\GrpcRouteProviderContract;

interface ComponentProviderContract extends Contract
{
    /**
     * Get the component's gRPC route providers.
     *
     * @return GrpcRouteProviderContract[]
     */
    #[Override]
    public function getGrpcProviders(ApplicationContract $app): array;
}
