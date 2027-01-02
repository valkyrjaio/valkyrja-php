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

use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Request\Trait\QueryRequestStruct;
use Valkyrja\Http\Struct\Throwable\Exception\HttpStructRepeatedFieldException;

/**
 * A request struct that refuses a field with a status code of its own.
 */
enum StatusQueryRequestStructEnum: string implements RequestStructContract
{
    use QueryRequestStruct;

    case term = 'term';

    /**
     * @param non-empty-list<string> $values The values of the name
     */
    private static function validateOneValue(string|int $name, array $values): void
    {
        throw new HttpStructRepeatedFieldException(StatusCode::UNPROCESSABLE_CONTENT);
    }
}
