<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Throwable\Exception\HttpMessageInvalidProtocolVersionException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ProtocolVersionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.enum.protocol-version.from');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromVectors')]
    public function testFromVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => ProtocolVersion::from((string) $input)->value);
    }

    public function testFromVersionAcceptsAMinorVersionOfZero(): void
    {
        self::assertSame(ProtocolVersion::V1, ProtocolVersion::fromVersion('1.0'));
        self::assertSame(ProtocolVersion::V1_1, ProtocolVersion::fromVersion('1.1'));
        self::assertSame(ProtocolVersion::V2, ProtocolVersion::fromVersion('2'));
        self::assertSame(ProtocolVersion::V2, ProtocolVersion::fromVersion('2.0'));
        self::assertSame(ProtocolVersion::V3, ProtocolVersion::fromVersion('3'));
        self::assertSame(ProtocolVersion::V3, ProtocolVersion::fromVersion('3.0'));
    }

    public function testFromVersionThrowsForAnUnknownVersion(): void
    {
        $this->expectException(HttpMessageInvalidProtocolVersionException::class);

        ProtocolVersion::fromVersion('2.1');
    }
}
