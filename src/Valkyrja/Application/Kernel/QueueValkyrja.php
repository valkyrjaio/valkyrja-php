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
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Application\Provider\Contract\QueueComponentProviderContract;
use Valkyrja\Queue\Routing\Provider\Contract\QueueRouteProviderContract;

use function array_merge;

class QueueValkyrja extends Valkyrja implements QueueApplicationContract
{
    /** @var QueueRouteProviderContract[] */
    protected array $queueRouteProviders = [];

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
            if ($provider instanceof QueueComponentProviderContract) {
                $providers[] = $provider->getQueueProviders($this);
            }
        }

        $this->queueRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->queueRouteProviders;
    }
}
