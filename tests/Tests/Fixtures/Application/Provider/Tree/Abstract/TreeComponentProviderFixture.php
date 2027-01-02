<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract as GrpcComponentProviderContract;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract as HttpComponentProviderContract;
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract as QueueComponentProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeCliRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeGrpcRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeHttpRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeListenerProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeQueueRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\TreeServiceProviderFixture;

use function array_map;

/**
 * A component provider of the provider-tree vector fixture; the concrete class names the provider id.
 */
abstract class TreeComponentProviderFixture implements ComponentProviderContract, GrpcComponentProviderContract, HttpComponentProviderContract, QueueComponentProviderContract
{
    /**
     * @param ProviderTreeFixture $tree The tree the provider reads its lists from
     */
    public function __construct(
        protected readonly ProviderTreeFixture $tree,
    ) {
    }

    /**
     * Get the neutral id of this provider.
     */
    public function getTreeId(): string
    {
        return ProviderTreeFixture::idOfClass(static::class);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return array_map($this->tree->make(...), $this->tree->listOf($this->getTreeId(), 'components'));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeServiceProviderFixture => new TreeServiceProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'container')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getEventProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeListenerProviderFixture => new TreeListenerProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'event')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCliProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeCliRouteProviderFixture => new TreeCliRouteProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'cli')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHttpProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeHttpRouteProviderFixture => new TreeHttpRouteProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'http')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getQueueProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeQueueRouteProviderFixture => new TreeQueueRouteProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'queue')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGrpcProviders(ApplicationContract $app): array
    {
        return array_map(
            static fn (string $id): TreeGrpcRouteProviderFixture => new TreeGrpcRouteProviderFixture($id),
            $this->tree->listOf($this->getTreeId(), 'grpc')
        );
    }
}
