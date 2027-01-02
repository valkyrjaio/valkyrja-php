<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Struct\Request\Trait;

use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Tests\Fixtures\Http\Struct\BracketParsedBodyRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ListParsedBodyRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ParsedBodyRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\StructVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

final class ParsedBodyRequestStructTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDetermineIfRequestContainsExtraDataVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.parsed-body-request-struct.determine-if-request-contains-extra-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDataFromRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.parsed-body-request-struct.get-data-from-request');
    }

    /**
     * Map the struct fixture of a vector to the enum that declares the same fields.
     *
     * @return class-string<RequestStructContract>
     */
    private static function vectorStruct(string $fixture): string
    {
        return match (basename($fixture)) {
            'request-struct.json'         => ParsedBodyRequestStructEnum::class,
            'list-request-struct.json'    => ListParsedBodyRequestStructEnum::class,
            'bracket-request-struct.json' => BracketParsedBodyRequestStructEnum::class,
            default                       => throw new LogicException("Unknown vector struct fixture $fixture"),
        };
    }

    /**
     * @throws JsonException
     */
    public function testEnumsMatchTheVectorStructFixtures(): void
    {
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('request-struct.json'), ParsedBodyRequestStructEnum::class, new ServerRequest());
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('list-request-struct.json'), ListParsedBodyRequestStructEnum::class, new ServerRequest());
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('bracket-request-struct.json'), BracketParsedBodyRequestStructEnum::class, new ServerRequest());

        $this->addToAssertionCount(1);
    }

    public function testGetDataFromRequestReturnsOnlyDefinedParsedBodyParams(): void
    {
        $request = new ServerRequest(
            parsedBody: ParsedBodyParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
            ]),
        );

        self::assertSame(
            ['first' => 'a', 'second' => 'b', 'third' => 'c'],
            ParsedBodyRequestStructEnum::getDataFromRequest($request),
        );
    }

    public function testDetermineIfRequestContainsExtraDataUsesExceptParams(): void
    {
        $withExtra = new ServerRequest(
            parsedBody: ParsedBodyParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
                'fourth' => 'extra',
            ]),
        );
        $withoutExtra = new ServerRequest(
            parsedBody: ParsedBodyParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
            ]),
        );

        self::assertTrue(ParsedBodyRequestStructEnum::determineIfRequestContainsExtraData($withExtra));
        self::assertFalse(ParsedBodyRequestStructEnum::determineIfRequestContainsExtraData($withoutExtra));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDetermineIfRequestContainsExtraDataVectors')]
    public function testDetermineIfRequestContainsExtraDataVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            /** @var array{struct: string, parsedBody: array<string, non-empty-list<string>>} $input */
            return self::vectorStruct($input['struct'])::determineIfRequestContainsExtraData(new ServerRequest(parsedBody: new ParsedBodyParamCollection($input['parsedBody'])));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDataFromRequestVectors')]
    public function testGetDataFromRequestVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{struct: string, parsedBody: array<string, non-empty-list<string>>} $input */
            return self::vectorStruct($input['struct'])::getDataFromRequest(new ServerRequest(parsedBody: new ParsedBodyParamCollection($input['parsedBody'])));
        });
    }
}
