<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Application\Kernel;

use Override;
use Valkyrja\Application\Kernel\Abstract\Valkyrja as AbstractValkyrja;
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract;

use function array_merge;

class Valkyrja extends AbstractValkyrja implements ApplicationContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function getQueueProviders(): array
    {
        if ($this->queueRouteProviders !== []) {
            return $this->queueRouteProviders;
        }

        $providers = [];

        foreach ($this->getProviders() as $provider) {
            if ($provider instanceof ComponentProviderContract) {
                $providers[] = $provider->getQueueProviders($this);
            }
        }

        $this->queueRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->queueRouteProviders;
    }
}
