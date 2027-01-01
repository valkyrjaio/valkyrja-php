<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Uuid\Factory;

use Exception;
use Valkyrja\Tests\Unit\Type\Uuid\Factory\Abstract\UuidTestCase;
use Valkyrja\Type\Uuid\Enum\Version;
use Valkyrja\Type\Uuid\Factory\UuidFactory;
use Valkyrja\Type\Uuid\Factory\UuidV3Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV3Exception;

final class UuidV3FactoryTest extends UuidTestCase
{
    protected const Version VERSION = Version::V3;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, UuidV3Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function test(): void
    {
        self::assertTrue(UuidV3Factory::isValid($uuid = UuidV3Factory::generate(UuidFactory::v1(), 'test')));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
        self::assertTrue(UuidFactory::isValid($uuid));
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherTypes(): void
    {
        self::assertFalse(UuidV3Factory::isValid(UuidFactory::v1()));
        self::assertFalse(UuidV3Factory::isValid(UuidFactory::v4()));
        self::assertFalse(UuidV3Factory::isValid(UuidFactory::v5(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV3Factory::isValid(UuidFactory::v6()));
    }

    public function testVariant(): void
    {
        foreach (['8', '9', 'a', 'B'] as $variant) {
            self::assertTrue(UuidV3Factory::isValid("78cbd961-d07b-3ef9-{$variant}7a7-b4ec9d1a70f0"));
        }

        foreach (['0', '7', 'c', 'F'] as $variant) {
            self::assertFalse(UuidV3Factory::isValid("78cbd961-d07b-3ef9-{$variant}7a7-b4ec9d1a70f0"));
        }
    }

    public function testNotValidException(): void
    {
        $uuid = 'test';

        $this->expectException(InvalidUuidV3Exception::class);
        $this->expectExceptionMessage("Invalid UUID V3 $uuid provided.");

        UuidV3Factory::validate($uuid);
    }
}
