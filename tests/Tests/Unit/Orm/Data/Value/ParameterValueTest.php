<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\Data\Value;

use Valkyrja\Orm\Data\Value\ParameterValue;
use Valkyrja\Orm\Data\Where;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ParameterValueTest extends TestCase
{
    public function testRendersTheParameterAndKeepsTheColumnName(): void
    {
        $value = new ParameterValue('id', 3, 'id_2');

        self::assertSame('id', $value->name);
        self::assertSame('id_2', $value->parameter);
        self::assertSame(':id_2', (string) $value);
        self::assertSame('id = :id_2', (string) new Where($value));
    }

    public function testRendersOneParameterForEachElementOfAList(): void
    {
        self::assertSame('(:id_20, :id_21)', (string) new ParameterValue('id', [3, 4], 'id_2'));
    }

    public function testGetBindValueNamesTheParameter(): void
    {
        $value = new ParameterValue('id', 3, 'id_2')->getBindValue();

        self::assertSame('id_2', $value->name);
        self::assertSame(3, $value->value);
    }
}
