<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Container\Throwable\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Container\Throwable\Exception\ContainerInvalidReferenceException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class InvalidReferenceExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('container.throwable.exception.container-invalid-reference-exception.construct');
    }

    public function testMessage(): void
    {
        $id = self::class;

        $exception = new ContainerInvalidReferenceException($id);

        self::assertSame("Service with `$id` not found", $exception->getMessage());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => [
            'message' => new ContainerInvalidReferenceException($input['id'])->getMessage(),
        ]);
    }
}
