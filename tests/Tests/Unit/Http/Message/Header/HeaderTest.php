<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidNameException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetSetException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetUnsetException;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Value;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;
use function implode;
use function is_array;
use function iterator_to_array;
use function json_encode;
use function strtolower;

use const JSON_THROW_ON_ERROR;

final class HeaderTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.header.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedValuesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.header.with-added-values');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.header.with-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithValuesVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.header.with-values');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.header.from-value');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function valueWithAColonProvider(): iterable
    {
        yield 'a host with a port' => ['Host: example.com:8080', 'example.com:8080'];

        yield 'a date with a time' => ['Last-Modified: Sun, 06 Nov 1994 08:49:37 GMT', 'Sun, 06 Nov 1994 08:49:37 GMT'];

        yield 'a full url' => ['Location: https://example.com:8443/a', 'https://example.com:8443/a'];
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<int, Value|string>
     */
    private static function vectorHeaderValues(array $values): array
    {
        return array_map(
            static fn (mixed $value): Value|string => is_array($value)
                ? new Value(...array_map(self::vectorComponent(...), array_values((array) $value['components'])))
                : (string) $value,
            array_values($values)
        );
    }

    private static function vectorComponent(mixed $component): Component|string
    {
        return is_array($component)
            ? new Component((string) $component['token'], (string) ($component['text'] ?? ''))
            : (string) $component;
    }

    /**
     * @return array<string, mixed>
     */
    private static function projectVectorHeader(HeaderContract $header): array
    {
        return [
            'name'           => $header->getName(),
            'normalizedName' => $header->getNormalizedName(),
            'values'         => array_map(strval(...), $header->getValues()),
            'headerLine'     => $header->getHeaderLine(),
            'string'         => $header->__toString(),
        ];
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeader(
                new Header((string) $input['name'], ...self::vectorHeaderValues((array) $input['values']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAddedValuesVectors')]
    public function testWithAddedValuesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input  = (array) $input;
            $header = new Header((string) $input['name'], ...self::vectorHeaderValues((array) $input['values']));

            return self::projectVectorHeader(
                $header->withAddedValues(...self::vectorHeaderValues((array) $input['withAddedValues']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithNameVectors')]
    public function testWithNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input  = (array) $input;
            $header = new Header((string) $input['name'], ...self::vectorHeaderValues((array) $input['values']));

            return self::projectVectorHeader($header->withName((string) $input['withName']));
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithValuesVectors')]
    public function testWithValuesVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input  = (array) $input;
            $header = new Header((string) $input['name'], ...self::vectorHeaderValues((array) $input['values']));

            return self::projectVectorHeader(
                $header->withValues(...self::vectorHeaderValues((array) $input['withValues']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromValueVectors')]
    public function testFromValueVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $header = Header::fromValue((string) $input);

            return [
                'name'           => $header->getName(),
                'normalizedName' => $header->getNormalizedName(),
                'values'         => array_map(strval(...), $header->getValues()),
                'headerLine'     => $header->getHeaderLine(),
                'string'         => $header->__toString(),
            ];
        });
    }

    public function testFromValueLeavesOutTheWhitespaceAroundEachValue(): void
    {
        $header = Header::fromValue('Accept: text/html , application/json');

        self::assertSame(['text/html', 'application/json'], $header->getValues());
        self::assertSame('Accept: text/html, application/json', $header->__toString());
    }

    public function testValueOfOnlyWhitespaceIsNotRendered(): void
    {
        $header = new Header(HeaderName::HOST, 'a', '  ', new Value('  '), 'b');

        self::assertSame('a, b', $header->getHeaderLine());
    }

    public function testConstructorKeepsTheWhitespaceOfAValue(): void
    {
        $header = new Header(HeaderName::HOST, ' a ', '  ');

        self::assertSame([' a ', '  '], $header->getValues());
    }

    public function testFromValue(): void
    {
        $header  = Header::fromValue(HeaderName::HOST);
        $header2 = Header::fromValue(HeaderName::HOST . ':test');
        $header3 = Header::fromValue(HeaderName::HOST . ':test,foo,bar');

        self::assertSame(HeaderName::HOST, $header->getName());
        self::assertSame(strtolower(HeaderName::HOST), $header->getNormalizedName());
        self::assertEmpty($header->getValues());
        self::assertEmpty($header->getHeaderLine());
        self::assertSame('', $header->__toString());

        self::assertSame(HeaderName::HOST, $header2->getName());
        self::assertSame(strtolower(HeaderName::HOST), $header2->getNormalizedName());
        self::assertCount(1, $header2->getValues());
        self::assertSame('test', $header2->getHeaderLine());
        self::assertSame(HeaderName::HOST . ': test', $header2->__toString());

        self::assertSame(HeaderName::HOST, $header3->getName());
        self::assertSame(strtolower(HeaderName::HOST), $header3->getNormalizedName());
        self::assertCount(3, $header3->getValues());
        self::assertSame('test, foo, bar', $header3->getHeaderLine());
        self::assertSame(HeaderName::HOST . ': test, foo, bar', $header3->__toString());
    }

    #[DataProvider('valueWithAColonProvider')]
    public function testFromValueSplitsAtTheFirstColonOnly(string $value, string $headerLine): void
    {
        $header = Header::fromValue($value);

        self::assertSame($headerLine, $header->getHeaderLine());
        self::assertSame($value, $header->__toString());
    }

    public function testName(): void
    {
        $host        = Header::fromValue(HeaderName::HOST);
        $contentType = Header::fromValue(HeaderName::CONTENT_TYPE);

        $pragma = $host->withName(HeaderName::PRAGMA);

        self::assertNotSame($host, $pragma);

        self::assertSame(HeaderName::HOST, $host->getName());
        self::assertSame(strtolower(HeaderName::HOST), $host->getNormalizedName());

        self::assertSame(HeaderName::CONTENT_TYPE, $contentType->getName());
        self::assertSame(strtolower(HeaderName::CONTENT_TYPE), $contentType->getNormalizedName());

        self::assertSame(HeaderName::PRAGMA, $pragma->getName());
        self::assertSame(strtolower(HeaderName::PRAGMA), $pragma->getNormalizedName());
    }

    /**
     * @throws JsonException
     */
    public function testValue(): void
    {
        $value       = ['test'];
        $value2      = ['test2', 'test3'];
        $value3      = ['foo'];
        $value4      = ['bar', 'bar2'];
        $addedValue  = ['bar3'];
        $addedValue2 = ['foo2', 'foo3'];

        $valueString       = implode(', ', $value);
        $value2String      = implode(', ', $value2);
        $value3String      = implode(', ', $value3);
        $value4String      = implode(', ', $value4);
        $addedValueString  = implode(', ', $addedValue);
        $addedValue2String = implode(', ', $addedValue2);

        $singleValue = new Header(HeaderName::HOST, ...$value);
        $multiValue  = new Header(HeaderName::CONTENT_TYPE, ...$value2);

        $withSingleValue = $singleValue->withValues(...$value3);
        $withMultiValue  = $singleValue->withValues(...$value4);

        $addedSingleValue = $singleValue->withAddedValues(...$addedValue);
        $addedMultiValue  = $singleValue->withAddedValues(...$addedValue2);

        $singleValueToString      = HeaderName::HOST . ": $valueString";
        $multiValueToString       = HeaderName::CONTENT_TYPE . ": $value2String";
        $withSingleValueToString  = HeaderName::HOST . ": $value3String";
        $withMultiValueToString   = HeaderName::HOST . ": $value4String";
        $addedSingleValueToString = HeaderName::HOST . ": $valueString, $addedValueString";
        $addedMultiValueToString  = HeaderName::HOST . ": $valueString, $addedValue2String";

        self::assertNotSame($singleValue, $withSingleValue);
        self::assertNotSame($singleValue, $withMultiValue);
        self::assertNotSame($singleValue, $addedSingleValue);
        self::assertNotSame($singleValue, $addedMultiValue);

        self::assertCount(1, $singleValue->getValues());
        self::assertCount(1, $singleValue);
        self::assertSame(1, $singleValue->count());
        self::assertSame($valueString, $singleValue->getHeaderLine());
        self::assertSame($singleValueToString, $singleValue->__toString());
        self::assertSame($singleValueToString, $singleValue->jsonSerialize());
        self::assertSame("\"$singleValueToString\"", json_encode($singleValue, JSON_THROW_ON_ERROR));

        self::assertCount(2, $multiValue->getValues());
        self::assertCount(2, $multiValue);
        self::assertSame(2, $multiValue->count());
        self::assertSame($value2String, $multiValue->getHeaderLine());
        self::assertSame($multiValueToString, $multiValue->__toString());
        self::assertSame($multiValueToString, $multiValue->jsonSerialize());
        self::assertSame("\"$multiValueToString\"", json_encode($multiValue, JSON_THROW_ON_ERROR));

        self::assertCount(1, $withSingleValue->getValues());
        self::assertCount(1, $withSingleValue);
        self::assertSame(1, $withSingleValue->count());
        self::assertSame($value3String, $withSingleValue->getHeaderLine());
        self::assertSame($withSingleValueToString, $withSingleValue->__toString());
        self::assertSame($withSingleValueToString, $withSingleValue->jsonSerialize());
        self::assertSame("\"$withSingleValueToString\"", json_encode($withSingleValue, JSON_THROW_ON_ERROR));

        self::assertCount(2, $withMultiValue->getValues());
        self::assertCount(2, $withMultiValue);
        self::assertSame(2, $withMultiValue->count());
        self::assertSame($value4String, $withMultiValue->getHeaderLine());
        self::assertSame($withMultiValueToString, $withMultiValue->__toString());
        self::assertSame($withMultiValueToString, $withMultiValue->jsonSerialize());
        self::assertSame("\"$withMultiValueToString\"", json_encode($withMultiValue, JSON_THROW_ON_ERROR));

        self::assertCount(2, $addedSingleValue->getValues());
        self::assertCount(2, $addedSingleValue);
        self::assertSame(2, $addedSingleValue->count());
        self::assertSame("$valueString, $addedValueString", $addedSingleValue->getHeaderLine());
        self::assertSame($addedSingleValueToString, $addedSingleValue->__toString());
        self::assertSame($addedSingleValueToString, $addedSingleValue->jsonSerialize());
        self::assertSame("\"$addedSingleValueToString\"", json_encode($addedSingleValue, JSON_THROW_ON_ERROR));

        self::assertCount(3, $addedMultiValue->getValues());
        self::assertCount(3, $addedMultiValue);
        self::assertSame(3, $addedMultiValue->count());
        self::assertSame("$valueString, $addedValue2String", $addedMultiValue->getHeaderLine());
        self::assertSame($addedMultiValueToString, $addedMultiValue->__toString());
        self::assertSame($addedMultiValueToString, $addedMultiValue->jsonSerialize());
        self::assertSame("\"$addedMultiValueToString\"", json_encode($addedMultiValue, JSON_THROW_ON_ERROR));
    }

    public function testIteration(): void
    {
        $values = ['test', 'foo', 'bar'];

        $header = new Header(HeaderName::HOST, ...$values);

        self::assertCount(3, $header);
        self::assertSame(3, $header->count());
        self::assertSame(0, $header->key());

        foreach ($header as $key => $value) {
            self::assertSame($key, $header->key());
            self::assertTrue($header->valid());
            self::assertTrue(isset($header[$key]));
            self::assertSame($value, $header->current());
            self::assertSame($value, $header[$key]);
        }
    }

    public function testInvalidHeaderName(): void
    {
        $this->expectException(HttpHeaderInvalidNameException::class);

        Header::fromValue(' ');
    }

    public function testInvalidHeaderValue(): void
    {
        // This value will be filtered to an empty string
        $header = new Header('valid', "\x0a");

        self::assertSame('', $header->getHeaderLine());
        self::assertSame('', $header->getValues()[0]);
    }

    public function testUnsupportedOffsetSetException(): void
    {
        $this->expectException(HttpHeaderUnsupportedOffsetSetException::class);

        $header    = new Header('valid', 'test');
        $header[1] = 'fire';
    }

    public function testUnsupportedOffsetUnsetException(): void
    {
        $this->expectException(HttpHeaderUnsupportedOffsetUnsetException::class);

        $header = new Header('valid', 'test');

        unset($header[0]);
    }

    public function testToStringFiltersEmptyValues(): void
    {
        $header = new Header(HeaderName::HOST, 'test', '', 'foo');

        // Empty values should be filtered out in __toString()
        self::assertSame(HeaderName::HOST . ': test, foo', $header->__toString());
        // But count should still include the empty value
        self::assertCount(3, $header->getValues());
    }

    public function testToStringWithOnlyEmptyValues(): void
    {
        $header = new Header(HeaderName::HOST, '', '');

        // All empty values should result in just the header name
        self::assertSame('', $header->__toString());
        self::assertCount(2, $header->getValues());
    }

    public function testToStringWithMixedEmptyValues(): void
    {
        $header = new Header(HeaderName::HOST, 'first', '', 'middle', '', 'last');

        // Empty values should be filtered out
        self::assertSame(HeaderName::HOST . ': first, middle, last', $header->__toString());
        self::assertCount(5, $header->getValues());
    }

    public function testGetValuesAsStringFiltersEmptyValues(): void
    {
        $header = new Header(HeaderName::HOST, 'test', '', 'foo');

        // Empty values should be filtered out in getValuesAsString()
        self::assertSame('test, foo', $header->getHeaderLine());
    }

    public function testJsonSerializeFiltersEmptyValues(): void
    {
        $header = new Header(HeaderName::HOST, 'test', '', 'foo');

        // jsonSerialize uses asValue which uses __toString
        self::assertSame(HeaderName::HOST . ': test, foo', $header->jsonSerialize());
    }

    public function testFromValueWithEmptyParts(): void
    {
        $header = Header::fromValue(HeaderName::HOST . ':test,,foo');

        // Empty parts between commas should be preserved as values
        self::assertCount(3, $header->getValues());
        // But filtered out in __toString()
        self::assertSame(HeaderName::HOST . ': test, foo', $header->__toString());
    }

    public function testToStringFiltersEmptyValueContracts(): void
    {
        $emptyValue    = new Value('');
        $nonEmptyValue = new Value('test');
        $anotherValue  = new Value('foo');

        $header = new Header(HeaderName::HOST, $nonEmptyValue, $emptyValue, $anotherValue);

        // Empty ValueContract should be filtered out in __toString()
        self::assertSame(HeaderName::HOST . ': test, foo', $header->__toString());
        self::assertCount(3, $header->getValues());
    }

    public function testToStringFiltersMixedEmptyValuesAndContracts(): void
    {
        $emptyValue    = new Value('');
        $nonEmptyValue = new Value('bar');

        $header = new Header(HeaderName::HOST, 'test', $emptyValue, '', $nonEmptyValue, 'baz');

        // Both empty strings and empty ValueContracts should be filtered
        self::assertSame(HeaderName::HOST . ': test, bar, baz', $header->__toString());
        self::assertCount(5, $header->getValues());
    }

    public function testToStringWithOnlyEmptyValueContracts(): void
    {
        $empty1 = new Value('');
        $empty2 = new Value('');

        $header = new Header(HeaderName::HOST, $empty1, $empty2);

        // All empty ValueContracts should result in just the header name
        self::assertSame('', $header->__toString());
        self::assertCount(2, $header->getValues());
    }

    public function testToStringWithValueContractHavingMultipleComponents(): void
    {
        $value1 = Value::fromValue('component1;component2');
        $empty  = new Value('');
        $value2 = Value::fromValue('foo;bar');

        $header = new Header(HeaderName::CONTENT_TYPE, $value1, $empty, $value2);

        // Values with components should be preserved, empty filtered
        self::assertSame(HeaderName::CONTENT_TYPE . ': component1; component2, foo; bar', $header->__toString());
        self::assertCount(3, $header->getValues());
    }

    public function testGetValuesAsStringFiltersEmptyValueContracts(): void
    {
        $emptyValue    = new Value('');
        $nonEmptyValue = new Value('test');

        $header = new Header(HeaderName::HOST, $nonEmptyValue, $emptyValue, 'foo');

        // Empty ValueContract should be filtered out in getValuesAsString()
        self::assertSame('test, foo', $header->getHeaderLine());
    }

    public function testWithValuesAcceptsValueContracts(): void
    {
        $original = new Header(HeaderName::HOST, 'original');
        $newValue = new Value('new');

        $updated = $original->withValues($newValue);

        self::assertNotSame($original, $updated);
        self::assertSame(HeaderName::HOST . ': new', $updated->__toString());
    }

    public function testWithAddedValuesAcceptsValueContracts(): void
    {
        $original = new Header(HeaderName::HOST, 'original');
        $newValue = new Value('added');

        $updated = $original->withAddedValues($newValue);

        self::assertNotSame($original, $updated);
        self::assertSame(HeaderName::HOST . ': original, added', $updated->__toString());
    }

    public function testWithAddedValuesFiltersEmptyValueContracts(): void
    {
        $original   = new Header(HeaderName::HOST, 'original');
        $emptyValue = new Value('');
        $newValue   = new Value('added');

        $updated = $original->withAddedValues($emptyValue, $newValue);

        self::assertCount(3, $updated->getValues());
        self::assertSame(HeaderName::HOST . ': original, added', $updated->__toString());
    }

    public function testIterationReturnsEachValueInOrder(): void
    {
        $header = new Header(HeaderName::ACCEPT, 'test', 'foo', 'bar');

        self::assertSame(['test', 'foo', 'bar'], iterator_to_array($header));
        // A second iteration starts from the first value again
        self::assertSame(['test', 'foo', 'bar'], iterator_to_array($header));
    }
}
