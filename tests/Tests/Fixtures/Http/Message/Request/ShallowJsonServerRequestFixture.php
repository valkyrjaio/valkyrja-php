<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Message\Request;

use Valkyrja\Http\Message\Request\JsonServerRequest;

/**
 * A JSON request that accepts a body of two levels.
 */
final class ShallowJsonServerRequestFixture extends JsonServerRequest
{
    /** @var int<1, 2147483646> */
    protected const int MAX_DEPTH = 2;
}
