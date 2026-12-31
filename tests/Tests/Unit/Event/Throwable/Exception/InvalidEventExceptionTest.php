<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Throwable\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Event\Throwable\Exception\EventInvalidEventException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function is_array;

final class InvalidEventExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('event.throwable.exception.event-invalid-event-exception.construct');
    }

    public function testMessage(): void
    {
        $id = self::class;

        $exception = new EventInvalidEventException($id);

        self::assertSame("Service with `$id` is not an event", $exception->getMessage());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => [
            'message' => new EventInvalidEventException((string) (is_array($input) ? ($input['id'] ?? '') : ''))->getMessage(),
        ]);
    }
}
