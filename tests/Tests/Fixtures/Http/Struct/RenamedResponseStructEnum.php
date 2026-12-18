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

use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;
use Valkyrja\Http\Struct\Response\Trait\ResponseStruct;

/**
 * A response struct whose one field writes its value under a different output name.
 */
enum RenamedResponseStructEnum: string implements ResponseStructContract
{
    use ResponseStruct;

    case first = 'firstName';
}
