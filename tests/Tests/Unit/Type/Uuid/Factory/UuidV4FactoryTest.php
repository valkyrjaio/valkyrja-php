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
use Valkyrja\Type\Uuid\Factory\UuidV4Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV4Exception;

final class UuidV4FactoryTest extends UuidTestCase
{
    protected const Version VERSION = Version::V4;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, UuidV4Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function test(): void
    {
        self::assertTrue(UuidV4Factory::isValid($uuid = UuidV4Factory::generate()));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
        self::assertTrue(UuidFactory::isValid($uuid));
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherTypes(): void
    {
        self::assertFalse(UuidV4Factory::isValid(UuidFactory::v1()));
        self::assertFalse(UuidV4Factory::isValid(UuidFactory::v3(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV4Factory::isValid(UuidFactory::v5(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV4Factory::isValid(UuidFactory::v6()));
    }

    public function testVariant(): void
    {
        self::assertTrue(UuidV4Factory::isValid('78cbd961-d07b-4ef9-89a7-b4ec9d1a70f0'));
        self::assertTrue(UuidV4Factory::isValid('78cbd961-d07b-4ef9-97a7-b4ec9d1a70f0'));
        self::assertTrue(UuidV4Factory::isValid('78cbd961-d07b-4ef9-a7a7-b4ec9d1a70f0'));
        self::assertTrue(UuidV4Factory::isValid('78CBD961-D07B-4EF9-B7A7-B4EC9D1A70F0'));
        self::assertFalse(UuidV4Factory::isValid('78cbd961-d07b-4ef9-07a7-b4ec9d1a70f0'));
        self::assertFalse(UuidV4Factory::isValid('78cbd961-d07b-4ef9-77a7-b4ec9d1a70f0'));
        self::assertFalse(UuidV4Factory::isValid('78cbd961-d07b-4ef9-c7a7-b4ec9d1a70f0'));
    }

    public function testNotValidException(): void
    {
        $uuid = 'test';

        $this->expectException(InvalidUuidV4Exception::class);
        $this->expectExceptionMessage("Invalid UUID V4 $uuid provided.");

        UuidV4Factory::validate($uuid);
    }

    /**
     * @throws Exception
     */
    public function testGenerateIsRandomExceptForTheVersionAndTheVariant(): void
    {
        self::assertGeneratedBits(
            static fn (): string => UuidV4Factory::generate(),
            changes: 'ffffffff-ffff-0fff-3fff-ffffffffffff',
            fixed: '00000000-0000-4000-8000-000000000000'
        );
    }
}
