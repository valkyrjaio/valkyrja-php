<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Application\Kernel\Contract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract as Contract;
use Valkyrja\Queue\Routing\Provider\Contract\QueueRouteProviderContract;

interface ApplicationContract extends Contract
{
    /**
     * Get all the registered components' queue providers.
     *
     * @return QueueRouteProviderContract[]
     */
    #[Override]
    public function getQueueProviders(): array;
}
