<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function constant;

final class UploadErrorTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.file.enum.upload-error.value');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValueVectors')]
    public function testValueVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): int {
            /** @var UploadError $uploadError */
            $uploadError = constant(UploadError::class . '::' . (string) $input);

            return $uploadError->value;
        });
    }
}
