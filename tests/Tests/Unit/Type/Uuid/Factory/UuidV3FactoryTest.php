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
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidException;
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

    /**
     * The example of RFC 9562, with the namespace of a domain name.
     */
    public function testGenerateFollowsTheExampleOfTheSpecification(): void
    {
        self::assertSame(
            '5df41881-3aed-3515-88a7-2f4a814cf09e',
            UuidV3Factory::generate('6ba7b810-9dad-11d1-80b4-00c04fd430c8', 'www.example.com')
        );
    }

    public function testGenerateUsesEachBitOfTheHashExceptForTheVersionAndTheVariant(): void
    {
        self::assertGeneratedBits(
            static fn (int $number): string => UuidV3Factory::generate('6ba7b810-9dad-11d1-80b4-00c04fd430c8', "name-$number"),
            changes: 'ffffffff-ffff-0fff-3fff-ffffffffffff',
            fixed: '00000000-0000-3000-8000-000000000000'
        );
    }

    public function testGenerateWithAnInvalidNamespaceThrows(): void
    {
        $this->expectException(InvalidUuidException::class);

        UuidV3Factory::generate('namespace', 'name');
    }
}
