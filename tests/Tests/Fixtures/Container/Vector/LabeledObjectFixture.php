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

/**
 * An object a container vector resolves, known by the label that the vector gives it.
 */
final readonly class LabeledObjectFixture
{
    public function __construct(
        public string $label,
    ) {
    }
}
