<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Constant;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\Port;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function constant;

final class PortTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.constant.port.value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsValidVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.constant.port.is-valid');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => constant(Port::class . '::' . (string) $input));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsValidVectors')]
    public function testIsValidVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => Port::isValid((int) $input));
    }

    public function testIsValidAcceptsTheFirstAndTheLastPort(): void
    {
        self::assertTrue(Port::isValid(1));
        self::assertTrue(Port::isValid(65535));
        self::assertFalse(Port::isValid(0));
        self::assertFalse(Port::isValid(65536));
    }
}
