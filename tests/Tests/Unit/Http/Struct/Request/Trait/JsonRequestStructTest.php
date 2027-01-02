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
use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Throwable\Exception\HttpStructJsonServerRequestExpectedException;
use Valkyrja\Tests\Fixtures\Http\Struct\JsonRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ListJsonRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\StructVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

final class JsonRequestStructTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDetermineIfRequestContainsExtraDataVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.json-request-struct.determine-if-request-contains-extra-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDataFromRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.struct.request.json-request-struct.get-data-from-request');
    }

    /**
     * Map the struct fixture of a vector to the enum that declares the same fields.
     *
     * @return class-string<RequestStructContract>
     */
    private static function vectorStruct(string $fixture): string
    {
        return match (basename($fixture)) {
            'request-struct.json'      => JsonRequestStructEnum::class,
            'list-request-struct.json' => ListJsonRequestStructEnum::class,
            default                    => throw new LogicException("Unknown vector struct fixture $fixture"),
        };
    }

    /**
     * @throws JsonException
     */
    public function testEnumsMatchTheVectorStructFixtures(): void
    {
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('request-struct.json'), JsonRequestStructEnum::class, new JsonServerRequest());
        StructVectorFixture::checkRequestStruct(StructVectorFixture::fixturePath('list-request-struct.json'), ListJsonRequestStructEnum::class, new JsonServerRequest());

        $this->addToAssertionCount(1);
    }

    public function testGetDataFromRequestReturnsOnlyDefinedJsonParams(): void
    {
        $request = $this->request([
            'first'  => 'a',
            'second' => 'b',
            'third'  => 'c',
        ]);

        self::assertSame(
            ['first' => 'a', 'second' => 'b', 'third' => 'c'],
            JsonRequestStructEnum::getDataFromRequest($request),
        );
    }

    public function testDetermineIfRequestContainsExtraDataUsesExceptParams(): void
    {
        $withExtra = $this->request([
            'first'  => 'a',
            'second' => 'b',
            'third'  => 'c',
            'fourth' => 'extra',
        ]);
        $withoutExtra = $this->request([
            'first'  => 'a',
            'second' => 'b',
            'third'  => 'c',
        ]);

        self::assertTrue(JsonRequestStructEnum::determineIfRequestContainsExtraData($withExtra));
        self::assertFalse(JsonRequestStructEnum::determineIfRequestContainsExtraData($withoutExtra));
    }

    public function testGetDataFromRequestKeepsAnArrayInAFieldOfOneValue(): void
    {
        $request = $this->request(['first' => ['a', 'b']]);

        $data = JsonRequestStructEnum::getDataFromRequest($request);

        self::assertInstanceOf(ParsedJsonParamCollection::class, $data['first']);
        self::assertSame(['a', 'b'], $data['first']->getAll());
    }

    public function testThrowsWhenRequestIsNotJsonServerRequest(): void
    {
        $this->expectException(HttpStructJsonServerRequestExpectedException::class);

        JsonRequestStructEnum::getDataFromRequest(new ServerRequest());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDetermineIfRequestContainsExtraDataVectors')]
    public function testDetermineIfRequestContainsExtraDataVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            /** @var array{struct: string, parsedJson?: array<string, mixed>, query?: array<string, non-empty-list<string>>} $input */
            $request = isset($input['parsedJson'])
                ? new JsonServerRequest(parsedJson: ParsedJsonParamCollection::fromArray($input['parsedJson']))
                : new ServerRequest(query: new QueryParamCollection($input['query'] ?? []));

            return self::vectorStruct($input['struct'])::determineIfRequestContainsExtraData($request);
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDataFromRequestVectors')]
    public function testGetDataFromRequestVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{struct: string, parsedJson?: array<string, mixed>, query?: array<string, non-empty-list<string>>} $input */
            $request = isset($input['parsedJson'])
                ? new JsonServerRequest(parsedJson: ParsedJsonParamCollection::fromArray($input['parsedJson']))
                : new ServerRequest(query: new QueryParamCollection($input['query'] ?? []));

            return self::vectorStruct($input['struct'])::getDataFromRequest($request);
        });
    }

    public function testExtraDataThrowsWhenRequestIsNotJsonServerRequest(): void
    {
        $this->expectException(HttpStructJsonServerRequestExpectedException::class);

        JsonRequestStructEnum::determineIfRequestContainsExtraData(new ServerRequest());
    }

    private function request(array $json): JsonServerRequest
    {
        return new JsonServerRequest(
            parsedJson: ParsedJsonParamCollection::fromArray($json),
        );
    }
}
