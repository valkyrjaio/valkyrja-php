<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Struct\Request\Support;

use Valkyrja\Http\Message\Param\Contract\ListParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\ParsedJsonParamCollectionContract;
use Valkyrja\Http\Struct\Throwable\Exception\HttpStructRepeatedFieldException;

use function array_flip;
use function array_key_exists;
use function count;

class StructFields
{
    /**
     * Validate that a field of one value has only one.
     *
     * @param string|int             $name   The name of the field
     * @param non-empty-list<string> $values The values of the name
     *
     * @throws HttpStructRepeatedFieldException
     */
    public static function validateOneValue(string|int $name, array $values): void
    {
        if (count($values) > 1) {
            throw new HttpStructRepeatedFieldException(message: "The field $name takes one value.");
        }
    }

    /**
     * Get the data of the specified fields from params that map a name to a list of values.
     *
     * @param ListParamCollectionContract                        $params           The params
     * @param array<array-key, int|non-empty-string>             $listFields       The name of each field that holds a list
     * @param callable(string|int, non-empty-list<string>): void $validateOneValue The check for a field of one value
     * @param int|non-empty-string                               ...$names         The names
     *
     * @throws HttpStructRepeatedFieldException
     *
     * @return array<array-key, string|non-empty-list<string>>
     */
    public static function fromListParams(
        ListParamCollectionContract $params,
        array $listFields,
        callable $validateOneValue,
        string|int ...$names
    ): array {
        $listFields = array_flip($listFields);
        $fields     = [];

        foreach ($params->getOnly(...$names) as $name => $values) {
            if (isset($listFields[$name])) {
                $fields[$name] = $values;

                continue;
            }

            $validateOneValue($name, $values);

            $fields[$name] = $values[0];
        }

        return $fields;
    }

    /**
     * Get the data of the specified fields from the parsed JSON.
     *
     * @param ParsedJsonParamCollectionContract      $params     The params
     * @param array<array-key, int|non-empty-string> $listFields The name of each field that holds a list
     * @param int|non-empty-string                   ...$names   The names
     *
     * @return array<array-key, mixed>
     */
    public static function fromParsedJson(
        ParsedJsonParamCollectionContract $params,
        array $listFields,
        string|int ...$names
    ): array {
        $fields = $params->getOnly(...$names);

        foreach ($listFields as $name) {
            if (array_key_exists($name, $fields)) {
                $fields[$name] = $params->getValues($name);
            }
        }

        return $fields;
    }
}
