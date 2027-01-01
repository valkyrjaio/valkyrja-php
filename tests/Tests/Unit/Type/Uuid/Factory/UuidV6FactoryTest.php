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
use Valkyrja\Type\Uuid\Factory\UuidV6Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV6Exception;

use function substr;

final class UuidV6FactoryTest extends UuidTestCase
{
    protected const Version VERSION = Version::V6;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, UuidV6Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function test(): void
    {
        self::assertTrue(UuidV6Factory::isValid($uuid = UuidV6Factory::generate()));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
        self::assertTrue(UuidFactory::isValid($uuid));
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherTypes(): void
    {
        self::assertFalse(UuidV6Factory::isValid(UuidFactory::v1()));
        self::assertFalse(UuidV6Factory::isValid(UuidFactory::v3(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV6Factory::isValid(UuidFactory::v4()));
        self::assertFalse(UuidV6Factory::isValid(UuidFactory::v5(UuidFactory::v1(), 'test')));
    }

    public function testVariant(): void
    {
        foreach (['8', '9', 'a', 'B'] as $variant) {
            self::assertTrue(UuidV6Factory::isValid("78cbd961-d07b-6ef9-{$variant}7a7-b4ec9d1a70f0"));
        }

        foreach (['0', '7', 'c', 'F'] as $variant) {
            self::assertFalse(UuidV6Factory::isValid("78cbd961-d07b-6ef9-{$variant}7a7-b4ec9d1a70f0"));
        }
    }

    public function testNotValidException(): void
    {
        $uuid = 'test';

        $this->expectException(InvalidUuidV6Exception::class);
        $this->expectExceptionMessage("Invalid UUID V6 $uuid provided.");

        UuidV6Factory::validate($uuid);
    }

    /**
     * The time starts with its highest digits, so the UUIDs sort by time.
     *
     * @throws Exception
     */
    public function testGenerateHoldsTheTime(): void
    {
        self::assertGeneratedTime(
            static fn (): string => UuidV6Factory::generate(),
            static fn (string $uuid): string => substr($uuid, 0, 8) . substr($uuid, 9, 4) . substr($uuid, 15, 3)
        );
    }

    /**
     * @throws Exception
     */
    public function testGenerateKeepsTheNode(): void
    {
        $uuid = UuidV6Factory::generate('aabbccddeeff');

        self::assertTrue(UuidV6Factory::isValid($uuid));
        self::assertStringEndsWith('-aabbccddeeff', $uuid);
    }

    /**
     * @throws Exception
     */
    public function testGenerateDrawsARandomSequenceAndNode(): void
    {
        self::assertGeneratedBits(
            // The time is not random, so it is left out
            static fn (): string => '00000000-0000-0000' . substr(UuidV6Factory::generate(), 18),
            changes: '00000000-0000-0000-3fff-feffffffffff',
            fixed: '00000000-0000-0000-8000-010000000000'
        );
    }
}
