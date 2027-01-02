<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Struct\Request\Support;

use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Struct\Request\Support\StructFields;
use Valkyrja\Http\Struct\Throwable\Exception\HttpStructRepeatedFieldException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the StructFields class.
 */
final class StructFieldsTest extends TestCase
{
    public function testValidateOneValueAcceptsOneValue(): void
    {
        $this->expectNotToPerformAssertions();

        StructFields::validateOneValue('term', ['a']);
    }

    public function testValidateOneValueThrowsForMoreThanOneValue(): void
    {
        $this->expectException(HttpStructRepeatedFieldException::class);
        $this->expectExceptionMessage('The field term takes one value.');

        StructFields::validateOneValue('term', ['a', 'b']);
    }

    public function testFromListParamsChecksEachFieldOfOneValueOnly(): void
    {
        $params  = new QueryParamCollection(['term' => ['a'], 'id' => ['42', '43'], 'other' => ['x']]);
        $checked = [];

        $fields = StructFields::fromListParams(
            $params,
            ['id'],
            static function (string|int $name, array $values) use (&$checked): void {
                $checked[$name] = $values;
            },
            'term',
            'id',
            'missing'
        );

        self::assertSame(['term' => 'a', 'id' => ['42', '43']], $fields);
        self::assertSame(['term' => ['a']], $checked);
    }

    public function testFromParsedJsonGivesAListForAListFieldOnly(): void
    {
        $params = ParsedJsonParamCollection::fromArray(['term' => 'a', 'id' => 42, 'tags' => ['x', 'y']]);

        self::assertSame(
            ['term' => 'a', 'id' => [42], 'tags' => ['x', 'y']],
            StructFields::fromParsedJson($params, ['id', 'tags', 'missing'], 'term', 'id', 'tags', 'missing')
        );
    }
}
