<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Data\Value;

use Override;
use Valkyrja\Orm\Data\Value;

readonly class ParameterValue extends Value
{
    /**
     * @param non-empty-string                          $name      The name of the column
     * @param array<array-key, scalar|null>|scalar|null $value     The value
     * @param non-empty-string                          $parameter The name of the bind parameter
     */
    public function __construct(
        string $name,
        array|string|float|int|bool|null $value,
        public string $parameter,
    ) {
        parent::__construct(name: $name, value: $value);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        return (string) $this->getBindValue();
    }

    /**
     * Get the value under the name of its bind parameter.
     */
    public function getBindValue(): Value
    {
        return new Value(name: $this->parameter, value: $this->value);
    }
}
