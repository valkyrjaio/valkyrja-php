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
use Valkyrja\Http\Struct\Request\Trait\ParsedBodyRequestStruct;

/**
 * A request struct with one field of one value and two list fields.
 */
enum ListParsedBodyRequestStructEnum: string implements RequestStructContract
{
    use ParsedBodyRequestStruct;

    case term = 'term';
    case id   = 'id';
    case tags = 'tags[]';

    /**
     * @return list<string>
     */
    private static function getListFields(): array
    {
        return [self::id->value, self::tags->value];
    }
}
