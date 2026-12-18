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
use Valkyrja\Http\Message\Param\Contract\CookieParamCollectionContract;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CookieParamCollectionTest extends TestCase
{
    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(CookieParamCollectionContract::class, new CookieParamCollection());
    }

    public function testARepeatedNameKeepsEveryValue(): void
    {
        $paramData = new CookieParamCollection(['session' => ['abc', 'def']]);

        self::assertSame('abc', $paramData->get('session'));
        self::assertSame(['abc', 'def'], $paramData->getValues('session'));
        self::assertNull($paramData->get('missing'));
    }

    public function testWithAddedAppendsToTheList(): void
    {
        $paramData = new CookieParamCollection(['session' => ['abc']])->withAdded(['session' => ['def']]);

        self::assertSame(['abc', 'def'], $paramData->getValues('session'));
    }

    public function testFromArray(): void
    {
        self::assertSame(['session' => ['abc']], CookieParamCollection::fromArray(['session' => 'abc'])->getAll());
    }

    public function testConstructorThrowsForAValueThatIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        new CookieParamCollection(['session' => 'abc']);
    }
}
