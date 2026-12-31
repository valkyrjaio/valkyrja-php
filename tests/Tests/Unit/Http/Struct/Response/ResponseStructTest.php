<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Struct\Response;

use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Struct\Contract\StructContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedResponseStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\RenamedResponseStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ResponseStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\StructVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

/**
 * Test the ResponseStruct.
 */
final class ResponseStructTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetStructuredDataVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.response.response-struct.get-structured-data');
    }

    /**
     * Map the struct fixture of a vector to the enum that declares the same fields.
     *
     * @return class-string<ResponseStructContract>
     */
    private static function vectorStruct(string $fixture): string
    {
        return match (basename($fixture)) {
            'response-struct.json'         => ResponseStructEnum::class,
            'renamed-response-struct.json' => RenamedResponseStructEnum::class,
            default                        => throw new LogicException("Unknown vector struct fixture $fixture"),
        };
    }

    /**
     * @throws JsonException
     */
    public function testEnumsMatchTheVectorStructFixtures(): void
    {
        StructVectorFixture::checkResponseStruct(StructVectorFixture::fixturePath('response-struct.json'), ResponseStructEnum::class);
        StructVectorFixture::checkResponseStruct(StructVectorFixture::fixturePath('renamed-response-struct.json'), RenamedResponseStructEnum::class);

        $this->addToAssertionCount(2);
    }

    public function testContract(): void
    {
        self::assertMethodExists(ResponseStructContract::class, 'getStructuredData');
        self::assertIsA(StructContract::class, ResponseStructContract::class);
    }

    public function testStruct(): void
    {
        $data                = [
            'first'  => 'test',
            'second' => null,
            'third'  => 'test3',
        ];
        $dataStructured      = $data;
        $data2               = [
            'first'  => 'test',
            'second' => 'test2',
            'third'  => 'test3',
            'fourth' => 'test4',
        ];
        $data2Structured     = [
            'first'  => 'test',
            'second' => 'test2',
            'third'  => 'test3',
        ];
        $data3               = [
            'first' => 'test',
            'third' => 'test3',
        ];
        $data3Structured     = [
            'first' => 'test',
            'third' => 'test3',
        ];
        $dataEmptyStructured = [
            'first'  => null,
            'second' => null,
            'third'  => null,
        ];

        self::assertSame($dataStructured, ResponseStructEnum::getStructuredData(data: $data));
        self::assertSame($data2Structured, ResponseStructEnum::getStructuredData(data: $data2));
        self::assertSame($dataStructured, ResponseStructEnum::getStructuredData(data: $data3));
        self::assertSame($data3Structured, ResponseStructEnum::getStructuredData(data: $data3, includeAll: false));
        self::assertSame($dataEmptyStructured, ResponseStructEnum::getStructuredData(data: []));
        self::assertEmpty(ResponseStructEnum::getStructuredData(data: [], includeAll: false));
    }

    public function testIndexedStruct(): void
    {
        $data                = [
            'first'  => 'test',
            'second' => null,
            'third'  => 'test3',
        ];
        $dataStructured      = [
            1 => 'test',
            2 => null,
            3 => 'test3',
        ];
        $data2               = [
            'first'  => 'test',
            'second' => 'test2',
            'third'  => 'test3',
            'fourth' => 'test4',
        ];
        $data2Structured     = [
            1 => 'test',
            2 => 'test2',
            3 => 'test3',
        ];
        $data3               = [
            'first' => 'test',
            'third' => 'test3',
        ];
        $data3Structured     = [
            1 => 'test',
            3 => 'test3',
        ];
        $dataEmptyStructured = [
            1 => null,
            2 => null,
            3 => null,
        ];

        self::assertSame($dataStructured, IndexedResponseStructEnum::getStructuredData(data: $data));
        self::assertSame($data2Structured, IndexedResponseStructEnum::getStructuredData(data: $data2));
        self::assertSame($dataStructured, IndexedResponseStructEnum::getStructuredData(data: $data3));
        self::assertSame(
            $data3Structured,
            IndexedResponseStructEnum::getStructuredData(data: $data3, includeAll: false)
        );
        self::assertSame($dataEmptyStructured, IndexedResponseStructEnum::getStructuredData(data: []));
        self::assertEmpty(IndexedResponseStructEnum::getStructuredData(data: [], includeAll: false));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetStructuredDataVectors')]
    public function testGetStructuredDataVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{struct: string, data: array<string, mixed>, includeAll?: bool} $input */
            return isset($input['includeAll'])
                ? self::vectorStruct($input['struct'])::getStructuredData($input['data'], $input['includeAll'])
                : self::vectorStruct($input['struct'])::getStructuredData($input['data']);
        });
    }
}
