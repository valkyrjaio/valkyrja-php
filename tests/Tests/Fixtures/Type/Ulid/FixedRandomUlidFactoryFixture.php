<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Type\Ulid;

use Override;
use Valkyrja\Type\Ulid\Factory\UlidFactory;

/**
 * A ULID factory that draws the same random bytes each time.
 */
final class FixedRandomUlidFactoryFixture extends UlidFactory
{
    /** @var string */
    protected static string $time = '';

    /** @var array<int, int> */
    protected static array $randomBytes = [];

    /**
     * @inheritDoc
     */
    #[Override]
    protected static function unpackRandomBytes(string $bytes): array|false
    {
        return [1 => 0x1234, 0x5678, 0x9ABC, 0xDEF0, 0xABCD];
    }
}
