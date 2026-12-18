<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Param;

use Valkyrja\Http\Message\Param\Abstract\ListParamCollection;
use Valkyrja\Http\Message\Param\Contract\ParsedBodyParamCollectionContract;

class ParsedBodyParamCollection extends ListParamCollection implements ParsedBodyParamCollectionContract
{
}
