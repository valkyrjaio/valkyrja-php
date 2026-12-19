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
use Valkyrja\Container\Throwable\Exception\ContainerCyclicAliasException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CyclicAliasExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('container.throwable.exception.container-cyclic-alias-exception.construct');
    }

    public function testMessage(): void
    {
        $alias = self::class;
        $id    = ContainerCyclicAliasException::class;

        $exception = new ContainerCyclicAliasException($alias, $id);

        self::assertSame(
            "Alias `$alias` cannot reach `$id`, because the chain from `$id` returns to `$alias`.",
            $exception->getMessage()
        );
    }

    public function testMessageForAnAliasOfItself(): void
    {
        $alias = self::class;

        $exception = new ContainerCyclicAliasException($alias, $alias);

        self::assertSame("Alias `$alias` cannot point at itself.", $exception->getMessage());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => [
            'message' => new ContainerCyclicAliasException($input['alias'], $input['id'])->getMessage(),
        ]);
    }
}
