<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Param\Abstract;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Valkyrja\Http\Message\Param\Contract\ListParamCollectionContract;
use Valkyrja\Tests\Fixtures\Http\Message\Param\Abstract\ListParamCollectionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ListParamCollectionTest extends TestCase
{
    protected ListParamCollectionFixture $paramData;

    /**
     * @return array<string, array{0: array<array-key, mixed>, 1: string}>
     */
    public static function invalidParamsProvider(): array
    {
        return [
            'a value that is not a list' => [['page' => '1'], 'Param must be a non-empty list of values'],
            'an empty list'              => [['page' => []], 'Param must be a non-empty list of values'],
            'a map of values'            => [['page' => ['a' => '1']], 'Param must be a non-empty list of values'],
            'a value that is an int'     => [['page' => [1]], 'Param value must be a string'],
            'a value that is null'       => [['page' => [null]], 'Param value must be a string'],
        ];
    }

    protected function setUp(): void
    {
        $this->paramData = new ListParamCollectionFixture([
            'id'          => ['42', '43'],
            'filter[tag]' => ['a'],
            'sort'        => ['name'],
        ]);
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(ListParamCollectionContract::class, $this->paramData);
    }

    public function testConstructorWithNoParams(): void
    {
        self::assertSame([], new ListParamCollectionFixture()->getAll());
    }

    public function testGetReturnsTheFirstValue(): void
    {
        self::assertSame('42', $this->paramData->get('id'));
        self::assertSame('a', $this->paramData->get('filter[tag]'));
    }

    public function testGetReturnsNullForAMissingName(): void
    {
        self::assertNull($this->paramData->get('missing'));
    }

    public function testGetValuesReturnsEveryValueInOrder(): void
    {
        self::assertSame(['42', '43'], $this->paramData->getValues('id'));
    }

    public function testGetValuesReturnsAnEmptyListForAMissingName(): void
    {
        self::assertSame([], $this->paramData->getValues('missing'));
    }

    public function testHas(): void
    {
        self::assertTrue($this->paramData->has('id'));
        self::assertTrue($this->paramData->has('filter[tag]'));
        self::assertFalse($this->paramData->has('filter'));
    }

    public function testGetAllReturnsEachNameWithItsList(): void
    {
        self::assertSame(
            ['id' => ['42', '43'], 'filter[tag]' => ['a'], 'sort' => ['name']],
            $this->paramData->getAll()
        );
    }

    public function testGetOnly(): void
    {
        self::assertSame(['id' => ['42', '43']], $this->paramData->getOnly('id', 'missing'));
    }

    public function testGetAllExcept(): void
    {
        self::assertSame(
            ['filter[tag]' => ['a'], 'sort' => ['name']],
            $this->paramData->getAllExcept('id')
        );
    }

    public function testWithReplacesTheCollection(): void
    {
        $new = $this->paramData->with(['page' => ['2']]);

        self::assertNotSame($this->paramData, $new);
        self::assertSame(['page' => ['2']], $new->getAll());
        self::assertSame(['42', '43'], $this->paramData->getValues('id'));
    }

    public function testWithAddedAppendsToEachList(): void
    {
        $new = $this->paramData->withAdded(['id' => ['44'], 'page' => ['2', '3']]);

        self::assertNotSame($this->paramData, $new);
        self::assertSame(['42', '43', '44'], $new->getValues('id'));
        self::assertSame(['2', '3'], $new->getValues('page'));
        self::assertSame(['42', '43'], $this->paramData->getValues('id'));
    }

    /**
     * @param array<array-key, mixed> $params The params
     */
    #[DataProvider('invalidParamsProvider')]
    public function testConstructorThrowsForInvalidParams(array $params, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        /* @phpstan-ignore-next-line */
        new ListParamCollectionFixture($params);
    }

    public function testWithThrowsForInvalidParams(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        $this->paramData->with(['page' => '2']);
    }

    public function testWithAddedThrowsForInvalidParams(): void
    {
        $this->expectException(InvalidArgumentException::class);

        /* @phpstan-ignore-next-line */
        $this->paramData->withAdded(['page' => [2]]);
    }

    public function testFromArrayFlattensANestedArrayIntoBracketNames(): void
    {
        $paramData = ListParamCollectionFixture::fromArray([
            'page'   => 1,
            'active' => true,
            'filter' => ['tag' => 'a'],
            'ids'    => ['1', '2'],
        ]);

        self::assertSame(
            [
                'page'        => ['1'],
                'active'      => ['1'],
                'filter[tag]' => ['a'],
                'ids[]'       => ['1', '2'],
            ],
            $paramData->getAll()
        );
    }

    public function testGetOnlyAndGetAllExceptMatchANumericName(): void
    {
        $paramData = new ListParamCollectionFixture(['0' => ['a'], '123' => ['b'], 'name' => ['c']]);

        self::assertSame([123 => ['b']], $paramData->getOnly('123'));
        self::assertSame([0 => ['a']], $paramData->getOnly(0));
        self::assertSame([123 => ['b'], 'name' => ['c']], $paramData->getAllExcept('0'));
    }

    public function testFromArrayThrowsForAValueThatIsNotScalar(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Param must be scalar');

        ListParamCollectionFixture::fromArray(['page' => new stdClass()]);
    }
}
