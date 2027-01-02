<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Struct;

use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Request\Trait\QueryRequestStruct;

/**
 * A request struct that accepts a repeated name for a field of one value.
 */
enum RepeatedQueryRequestStructEnum: string implements RequestStructContract
{
    use QueryRequestStruct;

    case term = 'term';

    /**
     * @param non-empty-list<string> $values The values of the name
     */
    private static function validateOneValue(string|int $name, array $values): void
    {
    }
}
