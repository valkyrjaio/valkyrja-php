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
use Valkyrja\Application\Kernel\Contract\CliApplicationContract;
use Valkyrja\Application\Provider\Contract\CliComponentProviderContract;
use Valkyrja\Cli\Routing\Provider\Contract\CliRouteProviderContract;

use function array_merge;

class CliValkyrja extends Valkyrja implements CliApplicationContract
{
    /** @var CliRouteProviderContract[] */
    protected array $cliRouteProviders = [];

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
            if ($provider instanceof CliComponentProviderContract) {
                $providers[] = $provider->getCliProviders($this);
            }
        }

        $this->cliRouteProviders = $providers !== []
            ? array_merge(...$providers)
            : [];

        return $this->cliRouteProviders;
    }
}
