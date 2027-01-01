<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Array\Factory;

use ArrayObject;
use JsonException;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Array\Factory\ArrayFactory;
use Valkyrja\Type\Array\Throwable\Exception\ArrayInvalidEncodedArrayException;
use Valkyrja\Type\Throwable\Exception\Abstract\TypeInvalidArgumentException;

use function json_encode;
use function PHPUnit\Framework\assertSame;

final class ArrayFactoryTest extends TestCase
{
    /** @var array[] */
    protected const array VALUE = [
        'one'      => [
            'two' => [
                'three' => 'test',
            ],
        ],
        'notarray' => 'notarrayvalue',
    ];

    public function testGetValueDotNotation(): void
    {
        $default = 'default';

        $result        = ArrayFactory::getValueDotNotation(self::VALUE, 'one.two.three', $default);
        $resultDefault = ArrayFactory::getValueDotNotation(self::VALUE, 'one.two.non_existent', $default);

        $resultDefaultNonArray = ArrayFactory::getValueDotNotation(self::VALUE, 'notarray.nonexistent', $default);

        self::assertSame(self::VALUE['one']['two']['three'], $result);
        self::assertSame($default, $resultDefault);
        self::assertSame($default, $resultDefaultNonArray);
    }

    /**
     * @throws JsonException
     */
    public function testToString(): void
    {
        $arrEmpty    = [];
        $result      = ArrayFactory::toString(self::VALUE);
        $resultEmpty = ArrayFactory::toString($arrEmpty);

        self::assertSame(json_encode(self::VALUE), $result);
        self::assertSame(json_encode($arrEmpty), $resultEmpty);
    }

    /**
     * @throws JsonException
     */
    public function testFromString(): void
    {
        $arrEmpty    = [];
        $result      = ArrayFactory::fromString(json_encode(self::VALUE));
        $resultEmpty = ArrayFactory::fromString(json_encode($arrEmpty));

        self::assertSame(self::VALUE, $result);
        self::assertSame($arrEmpty, $resultEmpty);
    }

    /**
     * @throws JsonException
     */
    public function testFromStringInvalidString(): void
    {
        $this->expectException(ArrayInvalidEncodedArrayException::class);

        ArrayFactory::fromString('"validbutnotarray"');
    }

    public function testWithoutNull(): void
    {
        $arrWithNull         = self::VALUE;
        $arrWithNull['null'] = null;

        self::assertArrayHasKey('null', $arrWithNull);

        $arrWithoutNull = ArrayFactory::withoutNull($arrWithNull);

        self::assertArrayNotHasKey('null', $arrWithNull);
        // Should be the same array
        self::assertArrayNotHasKey('null', $arrWithoutNull);
    }

    public function testNewWithoutNull(): void
    {
        $arrWithNull         = self::VALUE;
        $arrWithNull['null'] = null;

        self::assertArrayHasKey('null', $arrWithNull);

        $arrWithoutNull = ArrayFactory::newWithoutNull($arrWithNull);

        self::assertArrayHasKey('null', $arrWithNull);
        // Should be a new array with the original unmodified
        self::assertArrayNotHasKey('null', $arrWithoutNull);
    }

    public function testFilterEmptyStrings(): void
    {
        $arr = ['', 'test'];

        $filtered = ArrayFactory::filterEmptyStrings(...$arr);

        assertSame([1 => 'test'], $filtered);
    }

    public function testDetermineIfKeysAreStringsWithIntKeys(): void
    {
        self::assertFalse(ArrayFactory::determineIfKeysAreStrings([0 => 'a', 1 => 'b']));
    }

    public function testDetermineIfKeysAreStringsWithStringKeys(): void
    {
        self::assertTrue(ArrayFactory::determineIfKeysAreStrings(['key' => 'a', 'key2' => 'b']));
    }

    public function testDetermineIfKeysAreStringsWithMixedKeys(): void
    {
        self::assertFalse(ArrayFactory::determineIfKeysAreStrings(['key' => 'a', 0 => 'b']));
    }

    public function testValidateKeysAreStringsDoesNotThrowForIntKeys(): void
    {
        $this->expectException(TypeInvalidArgumentException::class);

        ArrayFactory::validateKeysAreStrings([1 => 'a', 'key2' => 'b']);
    }

    public function testValidateKeysAreStringsThrowsForStringKeys(): void
    {
        ArrayFactory::validateKeysAreStrings(['key' => 'a', 'key2' => 'b']);

        self::assertTrue(true);
    }

    public function testDetermineIfKeysAreStringsWithEmptyArray(): void
    {
        self::assertTrue(ArrayFactory::determineIfKeysAreStrings([]));
    }

    public function testDetermineIfKeysAreStringsForIntKeys(): void
    {
        $result = ArrayFactory::determineIfKeysAreStrings([1 => 'a', 'key2' => 'b']);

        self::assertFalse($result);
    }

    public function testDetermineIfKeysAreStringsForStringKeys(): void
    {
        $result = ArrayFactory::determineIfKeysAreStrings(['key' => 'a', 'key2' => 'b']);

        self::assertTrue($result);
    }

    public function testEnsureKeysAreStringsConvertsIntKeys(): void
    {
        $result = ArrayFactory::ensureKeysAreStrings([0 => 'a', 1 => 'b']);

        self::assertSame(['0' => 'a', '1' => 'b'], $result);
    }

    public function testEnsureKeysAreStringsPreservesStringKeys(): void
    {
        $result = ArrayFactory::ensureKeysAreStrings(['key' => 'a', 'key2' => 'b']);

        self::assertSame(['key' => 'a', 'key2' => 'b'], $result);
    }

    public function testEnsureKeysAreStringsWithMixedKeys(): void
    {
        $result = ArrayFactory::ensureKeysAreStrings(['key' => 'a', 0 => 'b']);

        self::assertSame(['key' => 'a', '0' => 'b'], $result);
    }

    public function testEnsureKeysAreStringsWithEmptyArray(): void
    {
        $result = ArrayFactory::ensureKeysAreStrings([]);

        self::assertSame([], $result);
    }

    /**
     * @throws JsonException
     */
    public function testFromMixedDecodesStringAndCastsNonString(): void
    {
        self::assertSame(['a' => 1], ArrayFactory::fromMixed('{"a":1}'));
        self::assertSame([1, 2], ArrayFactory::fromMixed([1, 2]));
    }

    public function testGetValueDotNotationReadsArrayAccessObjects(): void
    {
        $subject = new ArrayObject(['one' => new ArrayObject(['two' => 'value'])]);

        self::assertSame('value', ArrayFactory::getValueDotNotation($subject, 'one.two', 'default'));
    }

    public function testGetValueDotNotationDoesNotReadACharacterOfAString(): void
    {
        self::assertSame('default', ArrayFactory::getValueDotNotation(['name' => 'value'], 'name.0', 'default'));
    }

    public function testWithoutNullRemovesNestedNullValuesAndKeepsTheRest(): void
    {
        $array = ['a' => null, 'b' => ['c' => null, 'd' => 1], 'e' => 2];

        self::assertSame(['b' => ['d' => 1], 'e' => 2], ArrayFactory::withoutNull($array));
        self::assertSame(['b' => ['d' => 1], 'e' => 2], $array);
    }
}
