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

use Valkyrja\Http\Message\Param\Contract\ListParamCollectionContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Struct\Request\Support\StructFields;
use Valkyrja\Http\Struct\Throwable\Exception\HttpStructRepeatedFieldException;
use Valkyrja\Type\Enum\Trait\Arrayable;
use Valkyrja\Validation\Validator\Contract\ValidatorContract;
use Valkyrja\Validation\Validator\Validator;

trait RequestStruct
{
    use Arrayable;

    /**
     * @inheritDoc
     */
    public static function getDataFromRequest(ServerRequestContract $request): array
    {
        return static::getOnlyParamsFromRequest($request, ...static::values());
    }

    /**
     * @inheritDoc
     */
    public static function determineIfRequestContainsExtraData(ServerRequestContract $request): bool
    {
        return ! empty(static::getExceptParamsFromRequest($request, ...static::values()));
    }

    /**
     * @inheritDoc
     */
    public static function getValidationRules(ServerRequestContract $request): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public static function validate(ServerRequestContract $request): ValidatorContract
    {
        return new Validator(static::getValidationRules($request));
    }

    /**
     * Get the name of each field that holds a list.
     *
     * @return array<array-key, int|non-empty-string>
     */
    protected static function getListFields(): array
    {
        return [];
    }

    /**
     * Validate that a field of one value has only one.
     *
     * @param string|int             $name   The name of the field
     * @param non-empty-list<string> $values The values of the name
     *
     * @throws HttpStructRepeatedFieldException
     */
    protected static function validateOneValue(string|int $name, array $values): void
    {
        StructFields::validateOneValue($name, $values);
    }

    /**
     * Get the data of the specified fields from params that map a name to a list of values.
     *
     * @param ListParamCollectionContract $params   The params
     * @param int|non-empty-string        ...$names The names
     *
     * @throws HttpStructRepeatedFieldException
     *
     * @return array<array-key, string|non-empty-list<string>>
     */
    protected static function getFieldsFromListParams(ListParamCollectionContract $params, string|int ...$names): array
    {
        return StructFields::fromListParams($params, static::getListFields(), static::validateOneValue(...), ...$names);
    }

    /**
     * Get only the specified request params.
     *
     * @param ServerRequestContract $request   The request
     * @param string|int            ...$values The values
     */
    abstract protected static function getOnlyParamsFromRequest(ServerRequestContract $request, string|int ...$values): array;

    /**
     * Get all request params except the ones specified.
     *
     * @param ServerRequestContract $request   The request
     * @param string|int            ...$values The values
     */
    abstract protected static function getExceptParamsFromRequest(ServerRequestContract $request, string|int ...$values): array;
}
