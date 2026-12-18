<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Kernel\Contract;

use Override;
use Valkyrja\Cli\Routing\Provider\Contract\CliRouteProviderContract;

interface CliApplicationContract extends ApplicationContract
{
    /**
     * Get all the registered components' cli providers.
     *
     * @return CliRouteProviderContract[]
     */
    #[Override]
    public function getCliProviders(): array;
}
