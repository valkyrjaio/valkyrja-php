<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Param;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Param\Contract\QueryParamCollectionContract;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class QueryParamCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetValuesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.get-values');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetOnlyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.get-only');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAllExceptVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.get-all-except');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.with');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.query-param-collection.with-added');
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(QueryParamCollectionContract::class, new QueryParamCollection());
    }

    public function testARepeatedNameKeepsEveryValue(): void
    {
        $paramData = new QueryParamCollection(['id' => ['42', '43']]);

        self::assertSame('42', $paramData->get('id'));
        self::assertSame(['42', '43'], $paramData->getValues('id'));
        self::assertNull($paramData->get('missing'));
    }

    public function testWithAddedAppendsToTheList(): void
    {
        $paramData = new QueryParamCollection(['id' => ['42']])->withAdded(['id' => ['43']]);

        self::assertSame(['42', '43'], $paramData->getValues('id'));
    }

    public function testFromArray(): void
    {
        self::assertSame(['id' => ['42']], QueryParamCollection::fromArray(['id' => '42'])->getAll());
    }

    public function testConstructorThrowsForAValueThatIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        new QueryParamCollection(['id' => '42']);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string|null {
            /** @var array{params: array<string, list<string>>, key: string} $input */
            return new QueryParamCollection($input['params'])->get($input['key']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetValuesVectors')]
    public function testGetValuesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{params: array<string, list<string>>, key: string} $input */
            return new QueryParamCollection($input['params'])->getValues($input['key']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAddedVectors')]
    public function testWithAddedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{params: array<string, list<string>>, added: array<string, list<string>>} $input */
            $collection = new QueryParamCollection($input['params']);
            $result     = $collection->withAdded($input['added']);

            return [
                'result'   => $result->getAll(),
                'original' => $collection->getAll(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetOnlyVectors')]
    public function testGetOnlyVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{params: array<string, list<string>>, keys: list<string>} $input */
            return new QueryParamCollection($input['params'])->getOnly(...$input['keys']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetAllExceptVectors')]
    public function testGetAllExceptVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{params: array<string, list<string>>, keys: list<string>} $input */
            return new QueryParamCollection($input['params'])->getAllExcept(...$input['keys']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithVectors')]
    public function testWithVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{params: array<string, list<string>>, replacement: array<string, list<string>>} $input */
            $collection = new QueryParamCollection($input['params']);
            $result     = $collection->with($input['replacement']);

            return [
                'result'   => $result->getAll(),
                'original' => $collection->getAll(),
            ];
        });
    }
}
