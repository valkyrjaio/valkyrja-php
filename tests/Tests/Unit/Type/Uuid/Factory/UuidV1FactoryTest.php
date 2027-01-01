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
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Tests\Unit\Type\Uuid\Factory\Abstract\UuidTestCase;
use Valkyrja\Type\Uuid\Enum\Version;
use Valkyrja\Type\Uuid\Factory\UuidFactory;
use Valkyrja\Type\Uuid\Factory\UuidV1Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV1Exception;

use function substr;

final class UuidV1FactoryTest extends UuidTestCase
{
    protected const Version VERSION = Version::V1;

    public function testDefaultVersion(): void
    {
        self::assertSame(self::VERSION, UuidV1Factory::VERSION);
    }

    /**
     * @throws Exception
     */
    public function test(): void
    {
        self::assertTrue(UuidV1Factory::isValid($uuid = UuidV1Factory::generate()));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
        self::assertTrue(UuidFactory::isValid($uuid));
    }

    /**
     * @throws Exception
     */
    public function testNotValidForOtherTypes(): void
    {
        self::assertFalse(UuidV1Factory::isValid(UuidFactory::v3(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV1Factory::isValid(UuidFactory::v4()));
        self::assertFalse(UuidV1Factory::isValid(UuidFactory::v5(UuidFactory::v1(), 'test')));
        self::assertFalse(UuidV1Factory::isValid(UuidFactory::v6()));
    }

    public function testVariant(): void
    {
        foreach (['8', '9', 'a', 'B'] as $variant) {
            self::assertTrue(UuidV1Factory::isValid("78cbd961-d07b-1ef9-{$variant}7a7-b4ec9d1a70f0"));
        }

        foreach (['0', '7', 'c', 'F'] as $variant) {
            self::assertFalse(UuidV1Factory::isValid("78cbd961-d07b-1ef9-{$variant}7a7-b4ec9d1a70f0"));
        }
    }

    public function testNotValidException(): void
    {
        $uuid = 'test';

        $this->expectException(InvalidUuidV1Exception::class);
        $this->expectExceptionMessage("Invalid UUID V1 $uuid provided.");

        UuidV1Factory::validate($uuid);
    }

    /**
     * Test generate with empty string node.
     * When node is empty string, it generates random bytes for the node.
     *
     * @throws Exception
     */
    public function testGenerateWithEmptyStringNode(): void
    {
        $uuid = UuidV1Factory::generate('');

        self::assertTrue(UuidV1Factory::isValid($uuid));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);
    }

    /**
     * @throws Exception
     */
    #[TestWith(['255', '0000000000ff'])]
    #[TestWith(['1234567890123', '011f71fb04cb'])]
    public function testGenerateWritesADecimalNumberAsHexadecimal(string $node, string $expected): void
    {
        self::assertStringEndsWith("-$expected", UuidV1Factory::generate($node));
    }

    /**
     * @throws Exception
     */
    public function testGenerateCutsALongHexadecimalNode(): void
    {
        self::assertStringEndsWith('-aabbccddeeff', UuidV1Factory::generate('aabbccddeeff00'));
    }

    /**
     * @throws Exception
     */
    #[TestWith(['aabbccddeeff'])]
    #[TestWith(['001122334455'])]
    #[TestWith(['0e1234567890'])]
    public function testGenerateKeepsTheNodeOfAMacAddress(string $node): void
    {
        self::assertStringEndsWith("-$node", UuidV1Factory::generate($node));
    }

    /**
     * RFC 4122 sets the multicast bit in a node that is no MAC address, so the two never collide.
     *
     * @throws Exception
     */
    public function testGenerateSetsTheMulticastBitInAHashedNode(): void
    {
        // The MD5 hashes start with ba09ccadd17e and 3b6464430e29
        self::assertStringEndsWith('-bb09ccadd17e', UuidV1Factory::generate('node-2'));
        self::assertStringEndsWith('-3b6464430e29', UuidV1Factory::generate('node-0'));
    }

    /**
     * Test generate with short hex node that needs zero padding.
     * When node is a valid hex string less than 12 characters that is no decimal number,
     * it gets padded with zeros to reach 12 characters.
     *
     * @throws Exception
     */
    public function testGenerateWithShortHexNodePadsWithZeros(): void
    {
        $uuid = UuidV1Factory::generate('abcdef');

        self::assertTrue(UuidV1Factory::isValid($uuid));
        $this->ensureVersionInGeneratedString(self::VERSION, $uuid);

        // The node portion should end with 'abcdef000000' (6 zeros padded)
        self::assertStringEndsWith('abcdef000000', $uuid);
    }

    /**
     * @throws Exception
     */
    public function testGenerateHoldsTheTime(): void
    {
        self::assertGeneratedTime(
            static fn (): string => UuidV1Factory::generate(),
            static fn (string $uuid): string => substr($uuid, 15, 3) . substr($uuid, 9, 4) . substr($uuid, 0, 8)
        );
    }

    /**
     * The sequence is random except for the variant, and the node is random except for the multicast bit.
     *
     * @throws Exception
     */
    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['0'])]
    public function testGenerateDrawsARandomSequenceAndNode(string|null $node): void
    {
        self::assertGeneratedBits(
            // The time is not random, so it is left out
            static fn (): string => '00000000-0000-0000' . substr(UuidV1Factory::generate($node), 18),
            changes: '00000000-0000-0000-3fff-feffffffffff',
            fixed: '00000000-0000-0000-8000-010000000000'
        );
    }

    /**
     * @throws Exception
     */
    public function testGenerateKeepsAMacAddressInUpperCase(): void
    {
        self::assertStringEndsWith('-AABBCCDDEEFF', UuidV1Factory::generate('AABBCCDDEEFF'));
    }
}
