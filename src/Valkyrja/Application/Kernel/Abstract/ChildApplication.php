<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Kernel\Abstract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

abstract class ChildApplication implements ApplicationContract
{
    public function __construct(
        protected ContainerContract $container,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContainer(): ContainerContract
    {
        return $this->container;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function publishProviderCallbacks(): void
    {
        $this->getParent()->publishProviderCallbacks();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getProviders(): array
    {
        return $this->getParent()->getProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContainerProviders(): array
    {
        return $this->getParent()->getContainerProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getEventProviders(): array
    {
        return $this->getParent()->getEventProviders();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getDebugMode(): bool
    {
        return $this->getParent()->getDebugMode();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getEnvironment(): string
    {
        return $this->getParent()->getEnvironment();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getVersion(): string
    {
        return $this->getParent()->getVersion();
    }

    /**
     * Get the parent application.
     */
    abstract protected function getParent(): ApplicationContract;
}
