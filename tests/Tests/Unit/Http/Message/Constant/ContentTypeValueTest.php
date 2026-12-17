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
use Valkyrja\Http\Message\Constant\ContentTypeValue;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function constant;

final class ContentTypeValueTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.constant.content-type-value.value');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => constant(ContentTypeValue::class . '::' . (string) $input));
    }
}
