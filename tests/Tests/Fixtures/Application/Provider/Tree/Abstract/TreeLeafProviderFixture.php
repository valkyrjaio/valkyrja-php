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

/**
 * A leaf provider of the provider-tree vector fixture, labeled by its neutral id.
 */
abstract class TreeLeafProviderFixture
{
    /**
     * @param non-empty-string $id The neutral id of the provider
     */
    public function __construct(
        public readonly string $id,
    ) {
    }
}
