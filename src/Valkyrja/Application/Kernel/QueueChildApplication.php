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
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

class QueueChildApplication extends ChildApplication implements QueueApplicationContract
{
    public function __construct(
        protected QueueApplicationContract $parent,
        ContainerContract $container,
    ) {
        parent::__construct($container);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getQueueProviders(): array
    {
        return $this->parent->getQueueProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getParent(): QueueApplicationContract
    {
        return $this->parent;
    }
}
