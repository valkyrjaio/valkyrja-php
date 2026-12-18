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
use Valkyrja\Application\Kernel\Abstract\ChildApplication;
use Valkyrja\Application\Kernel\Contract\HttpApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

class HttpChildApplication extends ChildApplication implements HttpApplicationContract
{
    public function __construct(
        protected HttpApplicationContract $parent,
        ContainerContract $container,
    ) {
        parent::__construct($container);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHttpProviders(): array
    {
        return $this->parent->getHttpProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getParent(): HttpApplicationContract
    {
        return $this->parent;
    }
}
