<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Application\Provider\Contract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract as Contract;
use Valkyrja\Cli\Routing\Provider\Contract\CliRouteProviderContract;

interface ComponentProviderContract extends Contract
{
    /**
     * Get the component's cli route providers.
     *
     * @return CliRouteProviderContract[]
     */
    #[Override]
    public function getCliProviders(ApplicationContract $app): array;
}
