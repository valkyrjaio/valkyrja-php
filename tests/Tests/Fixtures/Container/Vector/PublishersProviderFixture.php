<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Container\Vector;

use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Provider\Contract\ServiceProviderContract;

/**
 * A service provider whose publishers a container vector states, including one that cannot be called.
 */
final readonly class PublishersProviderFixture implements ServiceProviderContract
{
    /**
     * @param array<string, mixed> $publishers The publish callback, or a value that cannot be called, for each id
     */
    public function __construct(
        private array $publishers,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function publishers(): array
    {
        /** @var array<class-string, callable(ContainerContract):void> */
        return $this->publishers;
    }
}
