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
}
