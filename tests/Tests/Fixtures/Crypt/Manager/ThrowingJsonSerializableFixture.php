<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Crypt\Manager;

use JsonSerializable;
use LogicException;
use Override;

/**
 * Fixture value that throws something other than a JsonException when it is serialized.
 */
final class ThrowingJsonSerializableFixture implements JsonSerializable
{
    public function __construct(
        public readonly string $value,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): never
    {
        throw new LogicException("Cannot serialize $this->value");
    }
}
