<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Throwable\Factory;

use Throwable;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaInvalidArgumentExceptionFixture;
use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Throwable\Factory\ThrowableFactory;

use function array_map;

final class ThrowableFactoryTest extends TestCase
{
    public function testGetTraceCode(): void
    {
        $exception  = new ValkyrjaRuntimeExceptionFixture();
        $exception2 = new ValkyrjaRuntimeExceptionFixture();
        $exception3 = new ValkyrjaRuntimeExceptionFixture('Custom message');

        $traceCode  = ThrowableFactory::getTraceCode($exception);
        $traceCode2 = ThrowableFactory::getTraceCode($exception2);
        $traceCode3 = ThrowableFactory::getTraceCode($exception3);

        self::assertSame($traceCode, $traceCode2);
        self::assertSame($traceCode, $traceCode3);
        self::assertSame($traceCode2, $traceCode3);
    }

    public function testGetTraceCodeDiffersForAnotherClassWithTheSameTrace(): void
    {
        $throwables = array_map(
            static fn (string $class): Throwable => new $class(),
            [ValkyrjaRuntimeExceptionFixture::class, ValkyrjaInvalidArgumentExceptionFixture::class]
        );

        self::assertSame($throwables[0]->getTraceAsString(), $throwables[1]->getTraceAsString());
        self::assertNotSame(ThrowableFactory::getTraceCode($throwables[0]), ThrowableFactory::getTraceCode($throwables[1]));
    }

    public function testGetTraceCodeDiffersForAnotherTrace(): void
    {
        $create = static fn (): Throwable => new ValkyrjaRuntimeExceptionFixture();

        self::assertNotSame(
            ThrowableFactory::getTraceCode($create()),
            ThrowableFactory::getTraceCode(new ValkyrjaRuntimeExceptionFixture())
        );
    }
}
