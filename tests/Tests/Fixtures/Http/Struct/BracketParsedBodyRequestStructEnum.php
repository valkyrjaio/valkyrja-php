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
 * A request struct with a field whose name ends in brackets, and no list field.
 */
enum BracketParsedBodyRequestStructEnum: string implements RequestStructContract
{
    use ParsedBodyRequestStruct;

    case tags = 'tags[]';
}
