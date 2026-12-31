<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Application\Kernel;

use Override;
use Valkyrja\Application\Kernel\Abstract\Valkyrja as AbstractValkyrja;
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract;

use function array_merge;

class Valkyrja extends AbstractValkyrja implements ApplicationContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function getCliProviders(): array
    {
        if ($this->cliRouteProviders !== []) {
            return $this->cliRouteProviders;
        }

        $providers = [];

        foreach ($this->getProviders() as $provider) {
            if ($provider instanceof ComponentProviderContract) {
                $providers[] = $provider->getCliProviders($this);
            }
        }

        $this->cliRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->cliRouteProviders;
    }
}
