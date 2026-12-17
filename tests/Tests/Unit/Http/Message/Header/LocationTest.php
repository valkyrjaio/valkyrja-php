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

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Location;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Value;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;

use function array_map;
use function array_values;
use function is_array;

final class LocationTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.location.construct');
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

            return self::projectVectorHeader(new Location(...self::vectorHeaderValues((array) $input['values'])));
        });
    }

    public function testImplementsHeaderContract(): void
    {
        self::assertInstanceOf(HeaderContract::class, new Location('https://example.com'));
    }

    public function testExtendsHeader(): void
    {
        self::assertInstanceOf(Header::class, new Location('https://example.com'));
    }

    public function testHeaderNameIsLocation(): void
    {
        $header = new Location('https://example.com');

        self::assertSame(HeaderName::LOCATION, $header->getName());
        self::assertSame('location', $header->getNormalizedName());
    }

    public function testWithSingleValue(): void
    {
        $url    = 'https://example.com/page';
        $header = new Location($url);

        self::assertCount(1, $header->getValues());
        self::assertSame($url, $header->getHeaderLine());
        self::assertSame(HeaderName::LOCATION . ': ' . $url, $header->__toString());
    }

    public function testWithMultipleValues(): void
    {
        $header = new Location('https://a.com', 'https://b.com');

        self::assertCount(2, $header->getValues());
        self::assertSame('https://a.com, https://b.com', $header->getHeaderLine());
    }

    public function testWithValueContract(): void
    {
        $header = new Location(new Value('https://example.com'));

        self::assertCount(1, $header->getValues());
        self::assertSame('https://example.com', $header->getHeaderLine());
    }

    public function testEmpty(): void
    {
        $header = new Location();

        self::assertCount(0, $header->getValues());
        self::assertSame('', $header->getHeaderLine());
    }
}
