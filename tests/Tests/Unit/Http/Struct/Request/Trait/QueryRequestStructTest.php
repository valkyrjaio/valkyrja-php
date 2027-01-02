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
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Tests\Fixtures\Http\Struct\BracketQueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ListQueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\QueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\RepeatedQueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\StructVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

final class QueryRequestStructTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDetermineIfRequestContainsExtraDataVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.query-request-struct.determine-if-request-contains-extra-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDataFromRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.query-request-struct.get-data-from-request');
    }

    /**
     * Map the struct fixture of a vector to the enum that declares the same fields.
     *
     * @return class-string<RequestStructContract>
     */
    private static function vectorStruct(string $fixture): string
    {
        return match (basename($fixture)) {
            'request-struct.json'         => QueryRequestStructEnum::class,
            'list-request-struct.json'    => ListQueryRequestStructEnum::class,
            'bracket-request-struct.json' => BracketQueryRequestStructEnum::class,
            default                       => throw new LogicException("Unknown vector struct fixture $fixture"),
        };
    }

    /**
     * @throws JsonException
     */
    public function testEnumsMatchTheVectorStructFixtures(): void
    {
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('request-struct.json'), QueryRequestStructEnum::class, new ServerRequest());
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('list-request-struct.json'), ListQueryRequestStructEnum::class, new ServerRequest());
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('bracket-request-struct.json'), BracketQueryRequestStructEnum::class, new ServerRequest());

        $this->addToAssertionCount(1);
    }

    public function testGetDataFromRequestReturnsOnlyDefinedQueryParams(): void
    {
        $request = new ServerRequest(
            query: QueryParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
            ]),
        );

        self::assertSame(
            ['first' => 'a', 'second' => 'b', 'third' => 'c'],
            QueryRequestStructEnum::getDataFromRequest($request),
        );
    }

    public function testGetDataFromRequestTakesTheFirstValueWhenTheStructAcceptsARepeatedName(): void
    {
        $request = new ServerRequest(query: new QueryParamCollection(['term' => ['a', 'b']]));

        self::assertSame(['term' => 'a'], RepeatedQueryRequestStructEnum::getDataFromRequest($request));
    }

    public function testDetermineIfRequestContainsExtraDataUsesExceptParams(): void
    {
        $withExtra = new ServerRequest(
            query: QueryParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
                'fourth' => 'extra',
            ]),
        );
        $withoutExtra = new ServerRequest(
            query: QueryParamCollection::fromArray([
                'first'  => 'a',
                'second' => 'b',
                'third'  => 'c',
            ]),
        );

        self::assertTrue(QueryRequestStructEnum::determineIfRequestContainsExtraData($withExtra));
        self::assertFalse(QueryRequestStructEnum::determineIfRequestContainsExtraData($withoutExtra));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDetermineIfRequestContainsExtraDataVectors')]
    public function testDetermineIfRequestContainsExtraDataVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            /** @var array{struct: string, query: array<string, non-empty-list<string>>} $input */
            return self::vectorStruct($input['struct'])::determineIfRequestContainsExtraData(new ServerRequest(query: new QueryParamCollection($input['query'])));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDataFromRequestVectors')]
    public function testGetDataFromRequestVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{struct: string, query: array<string, non-empty-list<string>>} $input */
            return self::vectorStruct($input['struct'])::getDataFromRequest(new ServerRequest(query: new QueryParamCollection($input['query'])));
        });
    }
}
