<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Param;

use InvalidArgumentException;
use Valkyrja\Http\Message\Param\Contract\ParsedBodyParamCollectionContract;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ParsedBodyParamCollectionTest extends TestCase
{
    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(ParsedBodyParamCollectionContract::class, new ParsedBodyParamCollection());
    }

    public function testARepeatedNameKeepsEveryValue(): void
    {
        $paramData = new ParsedBodyParamCollection(['name' => ['first', 'second']]);

        self::assertSame('first', $paramData->get('name'));
        self::assertSame(['first', 'second'], $paramData->getValues('name'));
        self::assertNull($paramData->get('missing'));
    }

    public function testWithAddedAppendsToTheList(): void
    {
        $paramData = new ParsedBodyParamCollection(['name' => ['first']])->withAdded(['name' => ['second']]);

        self::assertSame(['first', 'second'], $paramData->getValues('name'));
    }

    public function testFromArray(): void
    {
        self::assertSame(['name' => ['first']], ParsedBodyParamCollection::fromArray(['name' => 'first'])->getAll());
    }

    public function testConstructorThrowsForAValueThatIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        new ParsedBodyParamCollection(['name' => 'first']);
    }
}
