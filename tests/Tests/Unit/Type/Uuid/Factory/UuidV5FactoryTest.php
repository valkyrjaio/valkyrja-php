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
use Valkyrja\Type\Uuid\Factory\UuidV5Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidException;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV5Exception;

final class UuidV5FactoryTest extends UuidTestCase
{
    protected const Version VERSION = Version::V5;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, UuidV5Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function test(): void
    {
        self::assertTrue(UuidV5Factory::isValid($uuid = UuidV5Factory::generate(UuidFactory::v1(), 'test')));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
        self::assertTrue(UuidFactory::isValid($uuid));
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherTypes(): void
    {
        self::assertFalse(UuidV5Factory::isValid(UuidFactory::v1()));
        self::assertFalse(UuidV5Factory::isValid(UuidFactory::v3(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV5Factory::isValid(UuidFactory::v4()));
        self::assertFalse(UuidV5Factory::isValid(UuidFactory::v6()));
    }

    public function testVariant(): void
    {
        foreach (['8', '9', 'a', 'B'] as $variant) {
            self::assertTrue(UuidV5Factory::isValid("78cbd961-d07b-5ef9-{$variant}7a7-b4ec9d1a70f0"));
        }

        foreach (['0', '7', 'c', 'F'] as $variant) {
            self::assertFalse(UuidV5Factory::isValid("78cbd961-d07b-5ef9-{$variant}7a7-b4ec9d1a70f0"));
        }
    }

    public function testNotValidException(): void
    {
        $uuid = 'test';

        $this->expectException(InvalidUuidV5Exception::class);
        $this->expectExceptionMessage("Invalid UUID V5 $uuid provided.");

        UuidV5Factory::validate($uuid);
    }

    /**
     * The example of RFC 9562, with the namespace of a domain name.
     */
    public function testGenerateFollowsTheExampleOfTheSpecification(): void
    {
        self::assertSame(
            '2ed6657d-e927-568b-95e1-2665a8aea6a2',
            UuidV5Factory::generate('6ba7b810-9dad-11d1-80b4-00c04fd430c8', 'www.example.com')
        );
    }

    public function testGenerateUsesEachBitOfTheHashExceptForTheVersionAndTheVariant(): void
    {
        self::assertGeneratedBits(
            static fn (int $number): string => UuidV5Factory::generate('6ba7b810-9dad-11d1-80b4-00c04fd430c8', "name-$number"),
            changes: 'ffffffff-ffff-0fff-3fff-ffffffffffff',
            fixed: '00000000-0000-5000-8000-000000000000'
        );
    }

    public function testGenerateWithAnInvalidNamespaceThrows(): void
    {
        $this->expectException(InvalidUuidException::class);

        UuidV5Factory::generate('namespace', 'name');
    }
}
