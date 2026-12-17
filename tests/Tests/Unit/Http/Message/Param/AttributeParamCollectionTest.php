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
use stdClass;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\Contract\AttributeParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\ParamCollectionContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;

use function array_map;
use function is_array;

final class AttributeParamCollectionTest extends TestCase
{
    use VectorTrait;

    protected AttributeParamCollection $attributes;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.param.attribute-param-collection.get');
    }

    /**
     * @param array<array-key, mixed> $params
     *
     * @return array<array-key, mixed>
     */
    private static function vectorParams(array $params): array
    {
        return array_map(
            static fn (mixed $param): mixed => is_array($param) ? new AttributeParamCollection(self::vectorParams($param)) : $param,
            $params
        );
    }

    private static function projectVectorParam(mixed $param): mixed
    {
        return $param instanceof ParamCollectionContract
            ? array_map(self::projectVectorParam(...), $param->getAll())
            : $param;
    }

    protected function setUp(): void
    {
        $this->attributes = new AttributeParamCollection(['name' => 'John', 'age' => 30, 'active' => true]);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorParam(
                new AttributeParamCollection(self::vectorParams((array) $input['params']))->get((string) $input['key'])
            );
        });
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(AttributeParamCollectionContract::class, $this->attributes);
    }

    public function testConstructorWithNoParams(): void
    {
        $paramData = new AttributeParamCollection();

        self::assertEmpty($paramData->getAll());
    }

    public function testConstructorWithStringParams(): void
    {
        self::assertSame('John', $this->attributes->get('name'));
    }

    public function testConstructorWithIntParams(): void
    {
        self::assertSame(30, $this->attributes->get('age'));
    }

    public function testConstructorWithBoolParams(): void
    {
        self::assertTrue($this->attributes->get('active'));
    }

    public function testConstructorWithFloatParams(): void
    {
        $paramData = new AttributeParamCollection(['price' => 9.99]);

        self::assertSame(9.99, $paramData->get('price'));
    }

    public function testConstructorWithNestedParamData(): void
    {
        $nested    = new AttributeParamCollection(['street' => '123 Main St', 'zip' => 12345]);
        $paramData = new AttributeParamCollection(['address' => $nested]);

        self::assertSame($nested, $paramData->get('address'));
    }

    public function testGetParamReturnsNullForMissing(): void
    {
        self::assertNull($this->attributes->get('nonexistent'));
    }

    public function testHasParam(): void
    {
        self::assertTrue($this->attributes->has('name'));
        self::assertTrue($this->attributes->has('age'));
        self::assertTrue($this->attributes->has('active'));
        self::assertFalse($this->attributes->has('nonexistent'));
    }

    public function testGetParams(): void
    {
        $params = $this->attributes->getAll();

        self::assertCount(3, $params);
        self::assertSame('John', $params['name']);
        self::assertSame(30, $params['age']);
        self::assertTrue($params['active']);
    }

    public function testOnlyParams(): void
    {
        $only = $this->attributes->getOnly('name', 'age');

        self::assertCount(2, $only);
        self::assertSame('John', $only['name']);
        self::assertSame(30, $only['age']);
        self::assertArrayNotHasKey('active', $only);
    }

    public function testExceptParams(): void
    {
        $except = $this->attributes->getAllExcept('active');

        self::assertCount(2, $except);
        self::assertSame('John', $except['name']);
        self::assertSame(30, $except['age']);
        self::assertArrayNotHasKey('active', $except);
    }

    public function testWithParamsReturnsNewInstance(): void
    {
        $new = $this->attributes->with(['key' => 'value']);

        self::assertNotSame($this->attributes, $new);
        self::assertSame('value', $new->get('key'));
        self::assertNull($new->get('name'));
    }

    public function testWithParamsDoesNotModifyOriginal(): void
    {
        $this->attributes->with(['key' => 'value']);

        self::assertSame('John', $this->attributes->get('name'));
    }

    public function testWithAddedParamsReturnsNewInstance(): void
    {
        $new = $this->attributes->withAdded(['extra' => 'added']);

        self::assertNotSame($this->attributes, $new);
        self::assertSame('John', $new->get('name'));
        self::assertSame('added', $new->get('extra'));
    }

    public function testWithAddedParamsDoesNotModifyOriginal(): void
    {
        $this->attributes->withAdded(['extra' => 'added']);

        self::assertFalse($this->attributes->has('extra'));
    }

    public function testWithParamsThrowsForInvalidParam(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->attributes->with(['invalid' => new stdClass()]);
    }

    public function testFromArray(): void
    {
        $paramData = AttributeParamCollection::fromArray(['key' => 'value', 'num' => 42]);

        self::assertSame('value', $paramData->get('key'));
        self::assertSame(42, $paramData->get('num'));
    }

    public function testFromArrayWithNestedArray(): void
    {
        $paramData = AttributeParamCollection::fromArray(['nested' => ['inner' => 'value']]);

        $nested = $paramData->get('nested');

        self::assertInstanceOf(AttributeParamCollection::class, $nested);
        self::assertSame('value', $nested->get('inner'));
    }
}
