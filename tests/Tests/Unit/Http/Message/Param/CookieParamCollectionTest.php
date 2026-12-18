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
use Valkyrja\Http\Message\Param\Contract\CookieParamCollectionContract;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CookieParamCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetValuesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.get-values');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetOnlyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.get-only');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAllExceptVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.get-all-except');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.with');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.cookie-param-collection.with-added');
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(CookieParamCollectionContract::class, new CookieParamCollection());
    }

    public function testARepeatedNameKeepsEveryValue(): void
    {
        $paramData = new CookieParamCollection(['session' => ['abc', 'def']]);

        self::assertSame('abc', $paramData->get('session'));
        self::assertSame(['abc', 'def'], $paramData->getValues('session'));
        self::assertNull($paramData->get('missing'));
    }

    public function testWithAddedAppendsToTheList(): void
    {
        $paramData = new CookieParamCollection(['session' => ['abc']])->withAdded(['session' => ['def']]);

        self::assertSame(['abc', 'def'], $paramData->getValues('session'));
    }

    public function testFromArray(): void
    {
        self::assertSame(['session' => ['abc']], CookieParamCollection::fromArray(['session' => 'abc'])->getAll());
    }

    public function testConstructorThrowsForAValueThatIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        new CookieParamCollection(['session' => 'abc']);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string|null {
            /** @var array{params: array<string, list<string>>, key: string} $input */
            return new CookieParamCollection($input['params'])->get($input['key']);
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
            return new CookieParamCollection($input['params'])->getValues($input['key']);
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
            $collection = new CookieParamCollection($input['params']);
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
            return new CookieParamCollection($input['params'])->getOnly(...$input['keys']);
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
            return new CookieParamCollection($input['params'])->getAllExcept(...$input['keys']);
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
            $collection = new CookieParamCollection($input['params']);
            $result     = $collection->with($input['replacement']);

            return [
                'result'   => $result->getAll(),
                'original' => $collection->getAll(),
            ];
        });
    }
}
