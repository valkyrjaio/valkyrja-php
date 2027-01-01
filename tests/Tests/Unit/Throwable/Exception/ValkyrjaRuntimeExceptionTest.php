<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Throwable\Exception;

use Valkyrja\Tests\Fixtures\Throwable\Exception\ValkyrjaRuntimeExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;

/**
 * Test the runtime exception class.
 */
final class ValkyrjaRuntimeExceptionTest extends TestCase
{
    public function testGetTraceCode(): void
    {
        [$exception, $exception2, $exception3] = array_map(
            static fn (string $message): ValkyrjaRuntimeExceptionFixture => new ValkyrjaRuntimeExceptionFixture($message),
            ['', '', 'Custom message']
        );

        $traceCode  = $exception->getTraceCode();
        $traceCode2 = $exception2->getTraceCode();
        $traceCode3 = $exception3->getTraceCode();

        self::assertSame($traceCode, $traceCode2);
        self::assertSame($traceCode, $traceCode3);
        self::assertSame($traceCode2, $traceCode3);
    }
}
