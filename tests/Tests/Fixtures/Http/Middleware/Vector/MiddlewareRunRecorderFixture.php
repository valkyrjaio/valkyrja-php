<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Vector;

/**
 * Records the names of the vector middleware fixtures in the order they ran.
 */
final class MiddlewareRunRecorderFixture
{
    /** @var list<string> */
    public array $ran = [];
}
