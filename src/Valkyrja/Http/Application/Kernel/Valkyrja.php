<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Kernel;

use Override;
use Valkyrja\Application\Kernel\Abstract\Valkyrja as AbstractValkyrja;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract;

use function array_merge;

class Valkyrja extends AbstractValkyrja implements ApplicationContract
{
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
            if ($provider instanceof ComponentProviderContract) {
                $providers[] = $provider->getHttpProviders($this);
            }
        }

        $this->httpRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->httpRouteProviders;
    }
}
