<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Orm\Data;

use Override;
use Valkyrja\Orm\Data\Where;

/**
 * Where clause that renders no bind parameter for testing.
 */
final readonly class NullWhereFixture extends Where
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        return $this->value->name . ' IS NULL';
    }
}
