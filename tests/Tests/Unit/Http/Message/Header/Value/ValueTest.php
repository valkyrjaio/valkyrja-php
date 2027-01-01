<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header\Value;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetSetException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetUnsetException;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Value;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_merge;
use function array_values;
use function implode;
use function is_array;
use function iterator_to_array;
use function json_encode;
use function strval;

use const JSON_THROW_ON_ERROR;

final class ValueTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.value.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.value.from-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideToStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.value.to-string');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedComponentsVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.value.with-added-components');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithComponentsVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.value.value.with-components');
    }

    /**
     * @param array<array-key, mixed> $components
     *
     * @return array<int, Component|string>
     */
    private static function vectorComponents(array $components): array
    {
        return array_map(
            static fn (mixed $component): Component|string => is_array($component)
                ? new Component((string) $component['token'], (string) ($component['text'] ?? ''))
                : (string) $component,
            array_values($components)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function projectVectorValue(Value $value): array
    {
        return [
            'components' => array_map(strval(...), $value->getComponents()),
            'string'     => $value->__toString(),
        ];
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::projectVectorValue(new Value(...self::vectorComponents((array) $input))));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromValueVectors')]
    public function testFromValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::projectVectorValue(Value::fromValue((string) $input)));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideToStringVectors')]
    public function testToStringVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => new Value(...self::vectorComponents((array) $input))->__toString());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAddedComponentsVectors')]
    public function testWithAddedComponentsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;
            $value = new Value(...self::vectorComponents((array) $input['components']));

            return self::projectVectorValue(
                $value->withAddedComponents(...self::vectorComponents((array) $input['withAddedComponents']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithComponentsVectors')]
    public function testWithComponentsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;
            $value = new Value(...self::vectorComponents((array) $input['components']));

            return self::projectVectorValue(
                $value->withComponents(...self::vectorComponents((array) $input['withComponents']))
            );
        });
    }

    public function testFromValueLeavesOutTheWhitespaceAroundEachComponent(): void
    {
        $value = Value::fromValue(' text/html ; charset=utf-8');

        self::assertSame(['text/html', 'charset=utf-8'], $value->getComponents());
        self::assertSame('text/html; charset=utf-8', $value->__toString());
    }

    public function testComponentOfOnlyWhitespaceIsNotRendered(): void
    {
        $value = new Value('a', '  ', new Component('  '), 'b');

        self::assertSame('a; b', $value->__toString());
    }

    public function testConstructorKeepsTheWhitespaceOfAComponent(): void
    {
        $value = new Value(' a ', '  ');

        self::assertSame([' a ', '  '], $value->getComponents());
    }

    public function testFromValue(): void
    {
        $value  = Value::fromValue('');
        $value2 = Value::fromValue('test');
        $value3 = Value::fromValue('test2;foo;bar');

        self::assertCount(1, $value->getComponents());
        self::assertSame('', $value->__toString());

        self::assertCount(1, $value2->getComponents());
        self::assertSame('test', $value2->__toString());

        self::assertCount(3, $value3->getComponents());
        self::assertSame('test2; foo; bar', $value3->__toString());
    }

    /**
     * @throws JsonException
     */
    public function testValue(): void
    {
        $components       = ['test'];
        $components2      = ['test2', 'test3'];
        $components3      = ['foo'];
        $components4      = ['bar', 'bar2'];
        $addedComponents  = ['bar3'];
        $addedComponents2 = ['foo2', 'foo3'];

        $componentsString       = implode('; ', $components);
        $components2String      = implode('; ', $components2);
        $components3String      = implode('; ', $components3);
        $components4String      = implode('; ', $components4);
        $addedComponentsString  = implode('; ', array_merge($components, $addedComponents));
        $addedComponents2String = implode('; ', array_merge($components, $addedComponents2));

        $single = new Value(...$components);
        $multi  = new Value(...$components2);

        $withSingle = $single->withComponents(...$components3);
        $withMulti  = $single->withComponents(...$components4);

        $addedSingle = $single->withAddedComponents(...$addedComponents);
        $addedMulti  = $single->withAddedComponents(...$addedComponents2);

        self::assertNotSame($single, $withSingle);
        self::assertNotSame($single, $withMulti);
        self::assertNotSame($single, $addedSingle);
        self::assertNotSame($single, $addedMulti);

        self::assertCount(1, $single->getComponents());
        self::assertCount(1, $single);
        self::assertSame(1, $single->count());
        self::assertSame($componentsString, $single->__toString());
        self::assertSame($componentsString, $single->jsonSerialize());
        self::assertSame("\"$componentsString\"", json_encode($single, JSON_THROW_ON_ERROR));

        self::assertCount(2, $multi->getComponents());
        self::assertCount(2, $multi);
        self::assertSame(2, $multi->count());
        self::assertSame($components2String, $multi->__toString());
        self::assertSame($components2String, $multi->jsonSerialize());
        self::assertSame("\"$components2String\"", json_encode($multi, JSON_THROW_ON_ERROR));

        self::assertCount(1, $withSingle->getComponents());
        self::assertCount(1, $withSingle);
        self::assertSame(1, $withSingle->count());
        self::assertSame($components3String, $withSingle->__toString());
        self::assertSame($components3String, $withSingle->jsonSerialize());
        self::assertSame("\"$components3String\"", json_encode($withSingle, JSON_THROW_ON_ERROR));

        self::assertCount(2, $withMulti->getComponents());
        self::assertCount(2, $withMulti);
        self::assertSame(2, $withMulti->count());
        self::assertSame($components4String, $withMulti->__toString());
        self::assertSame($components4String, $withMulti->jsonSerialize());
        self::assertSame("\"$components4String\"", json_encode($withMulti, JSON_THROW_ON_ERROR));

        self::assertCount(2, $addedSingle->getComponents());
        self::assertCount(2, $addedSingle);
        self::assertSame(2, $addedSingle->count());
        self::assertSame($addedComponentsString, $addedSingle->__toString());
        self::assertSame($addedComponentsString, $addedSingle->jsonSerialize());
        self::assertSame("\"$addedComponentsString\"", json_encode($addedSingle, JSON_THROW_ON_ERROR));

        self::assertCount(3, $addedMulti->getComponents());
        self::assertCount(3, $addedMulti);
        self::assertSame(3, $addedMulti->count());
        self::assertSame($addedComponents2String, $addedMulti->__toString());
        self::assertSame($addedComponents2String, $addedMulti->jsonSerialize());
        self::assertSame("\"$addedComponents2String\"", json_encode($addedMulti, JSON_THROW_ON_ERROR));
    }

    public function testIteration(): void
    {
        $components = ['test', 'foo', 'bar'];

        $value = new Value(...$components);

        self::assertCount(3, $value);
        self::assertSame(3, $value->count());
        self::assertSame(0, $value->key());

        foreach ($value as $key => $val) {
            self::assertSame($key, $value->key());
            self::assertTrue($value->valid());
            self::assertTrue(isset($value[$key]));
            self::assertSame($val, $value->current());
            self::assertSame($val, $value[$key]);
        }
    }

    public function testInvalidValue(): void
    {
        // This value will be filtered to an empty string
        $component = new Value("\x0a");

        self::assertSame('', $component->getComponents()[0]);
    }

    public function testUnsupportedOffsetSetException(): void
    {
        $this->expectException(HttpHeaderUnsupportedOffsetSetException::class);

        $value    = new Value('test');
        $value[1] = 'fire';
    }

    public function testUnsupportedOffsetUnsetException(): void
    {
        $this->expectException(HttpHeaderUnsupportedOffsetUnsetException::class);

        $value = new Value('test');

        unset($value[0]);
    }

    public function testToStringFiltersEmptyComponents(): void
    {
        $value = new Value('test', '', 'foo');

        // Empty components should be filtered out in __toString()
        self::assertSame('test; foo', $value->__toString());
        // But count should still include the empty component
        self::assertCount(3, $value->getComponents());
    }

    public function testToStringWithOnlyEmptyComponents(): void
    {
        $value = new Value('', '');

        // All empty components should result in empty string
        self::assertSame('', $value->__toString());
        self::assertCount(2, $value->getComponents());
    }

    public function testToStringWithMixedEmptyComponents(): void
    {
        $value = new Value('first', '', 'middle', '', 'last');

        // Empty components should be filtered out
        self::assertSame('first; middle; last', $value->__toString());
        self::assertCount(5, $value->getComponents());
    }

    public function testFromValueWithEmptyParts(): void
    {
        $value = Value::fromValue('test;;foo');

        // Empty parts between semicolons should be preserved as components
        self::assertCount(3, $value->getComponents());
        // But filtered out in __toString()
        self::assertSame('test; foo', $value->__toString());
    }

    public function testJsonSerializeFiltersEmptyComponents(): void
    {
        $value = new Value('test', '', 'foo');

        // jsonSerialize uses __toString, so empty components should be filtered
        self::assertSame('test; foo', $value->jsonSerialize());
    }

    public function testToStringFiltersEmptyComponentContracts(): void
    {
        $emptyComponent    = new Component('');
        $nonEmptyComponent = new Component('test');
        $anotherComponent  = new Component('foo');

        $value = new Value($nonEmptyComponent, $emptyComponent, $anotherComponent);

        // Empty ComponentContract should be filtered out in __toString()
        self::assertSame('test; foo', $value->__toString());
        self::assertCount(3, $value->getComponents());
    }

    public function testToStringFiltersMixedEmptyComponentsAndContracts(): void
    {
        $emptyComponent    = new Component('');
        $nonEmptyComponent = new Component('bar');

        $value = new Value('test', $emptyComponent, '', $nonEmptyComponent, 'baz');

        // Both empty strings and empty ComponentContracts should be filtered
        self::assertSame('test; bar; baz', $value->__toString());
        self::assertCount(5, $value->getComponents());
    }

    public function testToStringWithOnlyEmptyComponentContracts(): void
    {
        $empty1 = new Component('');
        $empty2 = new Component('');

        $value = new Value($empty1, $empty2);

        // All empty ComponentContracts should result in empty string
        self::assertSame('', $value->__toString());
        self::assertCount(2, $value->getComponents());
    }

    public function testToStringWithComponentContractHavingTokenAndText(): void
    {
        $component1 = new Component('key', 'value');
        $empty      = new Component('');
        $component2 = new Component('foo', 'bar');

        $value = new Value($component1, $empty, $component2);

        // Component with token and text should be "token=text"
        self::assertSame('key=value; foo=bar', $value->__toString());
        self::assertCount(3, $value->getComponents());
    }

    public function testWithComponentsAcceptsComponentContracts(): void
    {
        $original     = new Value('original');
        $newComponent = new Component('new', 'value');

        $updated = $original->withComponents($newComponent);

        self::assertNotSame($original, $updated);
        self::assertSame('new=value', $updated->__toString());
    }

    public function testWithAddedComponentsAcceptsComponentContracts(): void
    {
        $original     = new Value('original');
        $newComponent = new Component('added');

        $updated = $original->withAddedComponents($newComponent);

        self::assertNotSame($original, $updated);
        self::assertSame('original; added', $updated->__toString());
    }

    public function testIterationReturnsEachComponentInOrder(): void
    {
        $value = new Value('test', 'foo', 'bar');

        self::assertSame(['test', 'foo', 'bar'], iterator_to_array($value));
        // A second iteration starts from the first component again
        self::assertSame(['test', 'foo', 'bar'], iterator_to_array($value));
    }

    public function testToStringTrimsEachComponent(): void
    {
        self::assertSame('text/html; charset=utf-8', new Value('text/html ', ' charset=utf-8')->__toString());
    }
}
