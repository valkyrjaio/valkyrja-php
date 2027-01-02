<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Container\Data\Contract;

use Valkyrja\Container\Manager\Contract\ContainerContract;

interface ContainerDataContract
{
    /**
     * Get the aliased service ids, keyed by alias.
     *
     * @return array<class-string, class-string>
     */
    public function getAliases(): array;

    /**
     * Get the callbacks that publish the services, keyed by service id.
     *
     * @return array<class-string, callable(ContainerContract):void>
     */
    public function getCallbacks(): array;

    /**
     * Get the service factories, keyed by service id.
     *
     * @return array<class-string, callable(ContainerContract, array<array-key, mixed>):object>
     */
    public function getServices(): array;

    /**
     * Get the singletons, keyed by service id.
     *
     * @return array<class-string, class-string>
     */
    public function getSingletons(): array;
}
