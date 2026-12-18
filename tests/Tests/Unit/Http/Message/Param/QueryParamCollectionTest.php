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
use Valkyrja\Http\Message\Param\Contract\QueryParamCollectionContract;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class QueryParamCollectionTest extends TestCase
{
    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(QueryParamCollectionContract::class, new QueryParamCollection());
    }

    public function testARepeatedNameKeepsEveryValue(): void
    {
        $paramData = new QueryParamCollection(['id' => ['42', '43']]);

        self::assertSame('42', $paramData->get('id'));
        self::assertSame(['42', '43'], $paramData->getValues('id'));
        self::assertNull($paramData->get('missing'));
    }

    public function testWithAddedAppendsToTheList(): void
    {
        $paramData = new QueryParamCollection(['id' => ['42']])->withAdded(['id' => ['43']]);

        self::assertSame(['42', '43'], $paramData->getValues('id'));
    }

    public function testFromArray(): void
    {
        self::assertSame(['id' => ['42']], QueryParamCollection::fromArray(['id' => '42'])->getAll());
    }

    public function testConstructorThrowsForAValueThatIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        new QueryParamCollection(['id' => '42']);
    }
}
