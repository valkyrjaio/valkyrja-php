<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Struct\Request\Trait;

use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;

use function array_map;

trait ParsedBodyRequestStruct
{
    use RequestStruct;

    /**
     * @inheritDoc
     */
    protected static function getOnlyParamsFromRequest(ServerRequestContract $request, string|int ...$values): array
    {
        return array_map(
            static fn (array $list): string => $list[0],
            $request->getParsedBody()->getOnly(...$values)
        );
    }

    /**
     * @inheritDoc
     */
    protected static function getExceptParamsFromRequest(ServerRequestContract $request, string|int ...$values): array
    {
        return $request->getParsedBody()->getAllExcept(...$values);
    }
}
