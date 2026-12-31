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
 * Where clause that renders its own text for testing.
 */
final readonly class LowerWhereFixture extends Where
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        return 'LOWER(' . $this->value->name . ') = ' . ((string) $this->value);
    }
}
