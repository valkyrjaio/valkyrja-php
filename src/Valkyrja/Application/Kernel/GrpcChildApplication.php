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
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

class GrpcChildApplication extends ChildApplication implements GrpcApplicationContract
{
    public function __construct(
        protected GrpcApplicationContract $parent,
        ContainerContract $container,
    ) {
        parent::__construct($container);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGrpcProviders(): array
    {
        return $this->parent->getGrpcProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getParent(): GrpcApplicationContract
    {
        return $this->parent;
    }
}
