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
use Valkyrja\Application\Kernel\Contract\HttpApplicationContract;
use Valkyrja\Application\Provider\Contract\HttpComponentProviderContract;
use Valkyrja\Http\Routing\Provider\Contract\HttpRouteProviderContract;

use function array_merge;

class HttpValkyrja extends Valkyrja implements HttpApplicationContract
{
    /** @var HttpRouteProviderContract[] */
    protected array $httpRouteProviders = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHttpProviders(): array
    {
        if ($this->httpRouteProviders !== []) {
            return $this->httpRouteProviders;
        }

        $providers = [];

        foreach ($this->getProviders() as $provider) {
            if ($provider instanceof HttpComponentProviderContract) {
                $providers[] = $provider->getHttpProviders($this);
            }
        }

        $this->httpRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->httpRouteProviders;
    }
}
