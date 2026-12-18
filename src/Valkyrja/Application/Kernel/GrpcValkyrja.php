<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Kernel;

use Override;
use Valkyrja\Application\Kernel\Abstract\Valkyrja;
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Application\Provider\Contract\GrpcComponentProviderContract;
use Valkyrja\Grpc\Routing\Provider\Contract\GrpcRouteProviderContract;

use function array_merge;

class GrpcValkyrja extends Valkyrja implements GrpcApplicationContract
{
    /** @var GrpcRouteProviderContract[] */
    protected array $grpcRouteProviders = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGrpcProviders(): array
    {
        if ($this->grpcRouteProviders !== []) {
            return $this->grpcRouteProviders;
        }

        $providers = [];

        foreach ($this->getProviders() as $provider) {
            if ($provider instanceof GrpcComponentProviderContract) {
                $providers[] = $provider->getGrpcProviders($this);
            }
        }

        $this->grpcRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->grpcRouteProviders;
    }
}
