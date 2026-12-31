<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Provider\Tree;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

use function array_map;

/**
 * The `shared-contract-component` provider of the provider-tree vector fixture, whose routes no kernel may read.
 */
final class TreeSharedContractProviderFixture implements ComponentProviderContract
{
    private const string ID = 'shared-contract-component';

    /**
     * @param ProviderTreeFixture $tree The tree the provider reads its lists from
     */
    public function __construct(
        private readonly ProviderTreeFixture $tree,
    ) {
    }

    /**
     * Get the neutral id of this provider.
     */
    public function getTreeId(): string
    {
        return self::ID;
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
        return [new TreeCliRouteProviderFixture('shared-contract-route')];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHttpProviders(ApplicationContract $app): array
    {
        return [new TreeHttpRouteProviderFixture('shared-contract-route')];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getQueueProviders(ApplicationContract $app): array
    {
        return [new TreeQueueRouteProviderFixture('shared-contract-route')];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGrpcProviders(ApplicationContract $app): array
    {
        return [new TreeGrpcRouteProviderFixture('shared-contract-route')];
    }
}
