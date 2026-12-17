<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Uri\Type;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Http\Message\Uri\Type\Port;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;

use function random_int;

final class PortTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.uri.type.port.from-value');
    }

    public static function validPortsProvider(): array
    {
        return [
            [1],
            [random_int(1, 65535)],
            [65535],
        ];
    }

    public static function invalidPortsProvider(): array
    {
        return [
            [-1],
            [0],
            [65536],
        ];
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromValueVectors')]
    public function testFromValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => Port::fromValue($input)->asValue());
    }

    /**
     * @param int $portNum The port to test
     */
    #[DataProvider('validPortsProvider')]
    public function testValidPorts(int $portNum): void
    {
        $port = new Port($portNum);

        self::assertSame($portNum, $port->asFlatValue());
        self::assertSame($portNum, $port->asValue());

        $port2 = Port::fromValue($portNum);

        self::assertSame($portNum, $port2->asFlatValue());
        self::assertSame($portNum, $port2->asValue());
    }

    /**
     * @param int $portNum The port to test
     */
    #[DataProvider('invalidPortsProvider')]
    public function testInvalidPorts(int $portNum): void
    {
        $this->expectException(HttpUriInvalidPortException::class);

        new Port($portNum);
    }

    public function testFromValueInvalid(): void
    {
        $this->expectException(HttpUriInvalidPortException::class);

        Port::fromValue('test');
    }
}
