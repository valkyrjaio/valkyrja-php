<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\Data;

use ReflectionClass;
use Valkyrja\Orm\Constant\DateFormat;
use Valkyrja\Orm\Data\DatedMetadata;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class DatedMetadataTest extends TestCase
{
    public function testDefaultFormat(): void
    {
        $metadata = new DatedMetadata();

        self::assertSame(DateFormat::DEFAULT, $metadata->format);
    }

    public function testDefaultFields(): void
    {
        $metadata = new DatedMetadata();

        self::assertSame('created_at', $metadata->createdAtField);
        self::assertSame('updated_at', $metadata->updatedAtField);
    }

    public function testCustomFormat(): void
    {
        $metadata = new DatedMetadata(format: DateFormat::MICROSECOND);

        self::assertSame(DateFormat::MICROSECOND, $metadata->format);
    }

    public function testCustomFields(): void
    {
        $metadata = new DatedMetadata(
            createdAtField: 'date_created',
            updatedAtField: 'date_modified'
        );

        self::assertSame('date_created', $metadata->createdAtField);
        self::assertSame('date_modified', $metadata->updatedAtField);
    }

    public function testReadonlyClass(): void
    {
        $reflection = new ReflectionClass(DatedMetadata::class);

        self::assertTrue($reflection->isReadOnly());
    }
}
