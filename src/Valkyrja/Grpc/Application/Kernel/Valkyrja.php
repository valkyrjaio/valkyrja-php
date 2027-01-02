<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Application\Kernel;

use Override;
use Valkyrja\Application\Kernel\Abstract\Valkyrja as AbstractValkyrja;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract;

use function array_merge;

class Valkyrja extends AbstractValkyrja implements ApplicationContract
{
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
            if ($provider instanceof ComponentProviderContract) {
                $providers[] = $provider->getGrpcProviders($this);
            }
        }

        $this->grpcRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->grpcRouteProviders;
    }
}
