<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Vlid\Factory;

use DateTimeInterface;
use Exception;
use Valkyrja\Tests\Fixtures\Type\Ulid\Trait\MaxRandomBytesTrait;
use Valkyrja\Tests\Fixtures\Type\Ulid\Trait\UlidAssertionsTrait;
use Valkyrja\Tests\Unit\Type\Vlid\Factory\Abstract\VlidTestCase;
use Valkyrja\Type\Vlid\Enum\Version;
use Valkyrja\Type\Vlid\Factory\VlidV1Factory;
use Valkyrja\Type\Vlid\Factory\VlidV2Factory;
use Valkyrja\Type\Vlid\Factory\VlidV3Factory;
use Valkyrja\Type\Vlid\Factory\VlidV4Factory;
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidV1Exception;

final class VlidV1FactoryTest extends VlidTestCase
{
    use UlidAssertionsTrait;

    protected const Version VERSION = Version::V1;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, VlidV1Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function testGenerate(): void
    {
        self::assertTrue(VlidV1Factory::isValid($vlid = VlidV1Factory::generate()));
        $this->ensureVersionInGeneratedString(self::VERSION, $vlid);
    }

    /**
     * @throws Exception
     */
    public function testLowercase(): void
    {
        self::assertTrue(VlidV1Factory::isValid($lvlid = VlidV1Factory::generateLowerCase()));
        $this->ensureVersionInGeneratedString(self::VERSION, $lvlid);
    }

    public function testNotValidException(): void
    {
        $vlid = 'test';

        $this->expectException(InvalidVlidV1Exception::class);
        $this->expectExceptionMessage("Invalid VLID V1 $vlid provided.");

        VlidV1Factory::validate($vlid);
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherVersions(): void
    {
        self::assertFalse(VlidV1Factory::isValid(VlidV2Factory::generate()));
        self::assertFalse(VlidV1Factory::isValid(VlidV2Factory::generateLowerCase()));
        self::assertFalse(VlidV1Factory::isValid(VlidV3Factory::generate()));
        self::assertFalse(VlidV1Factory::isValid(VlidV3Factory::generateLowerCase()));
        self::assertFalse(VlidV1Factory::isValid(VlidV4Factory::generate()));
        self::assertFalse(VlidV1Factory::isValid(VlidV4Factory::generateLowerCase()));
    }

    /**
     * @throws Exception
     */
    public function testEachBitAfterTheTimeIsRandom(): void
    {
        self::assertEachBitIsRandom(
            static fn (DateTimeInterface $dateTime): string => VlidV1Factory::generate($dateTime),
            position: 14
        );
    }

    /**
     * @throws Exception
     */
    public function testTheTimeMovesOnAfterTheLastRandomValue(): void
    {
        $factory = new class extends VlidV1Factory {
            use MaxRandomBytesTrait;
        };

        self::assertTheTimeMovesOnAfterTheLastRandomValue(
            static fn (DateTimeInterface $dateTime): string => $factory::generate($dateTime),
            length: 13
        );
    }
}
