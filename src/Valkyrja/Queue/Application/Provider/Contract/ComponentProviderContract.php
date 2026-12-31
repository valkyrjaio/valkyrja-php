<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Application\Provider\Contract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract as Contract;
use Valkyrja\Queue\Routing\Provider\Contract\QueueRouteProviderContract;

interface ComponentProviderContract extends Contract
{
    /**
     * Get the component's queue route providers.
     *
     * @return QueueRouteProviderContract[]
     */
    #[Override]
    public function getQueueProviders(ApplicationContract $app): array;
}
