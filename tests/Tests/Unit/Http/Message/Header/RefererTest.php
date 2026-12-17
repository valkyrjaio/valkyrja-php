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
use Valkyrja\Http\Message\Header\Referer;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Value;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;
use function is_array;

final class RefererTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.referer.construct');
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

            return self::projectVectorHeader(new Referer(...self::vectorHeaderValues((array) $input['values'])));
        });
    }

    public function testImplementsHeaderContract(): void
    {
        $referer = new Referer('https://example.com');

        self::assertInstanceOf(HeaderContract::class, $referer);
    }

    public function testExtendsHeader(): void
    {
        $referer = new Referer('https://example.com');

        self::assertInstanceOf(Header::class, $referer);
    }

    public function testHeaderNameIsReferer(): void
    {
        $referer = new Referer('https://example.com');

        self::assertSame(HeaderName::REFERER, $referer->getName());
    }

    public function testNormalizedNameIsReferer(): void
    {
        $referer = new Referer('https://example.com');

        self::assertSame('referer', $referer->getNormalizedName());
    }

    public function testWithSingleValue(): void
    {
        $url     = 'https://example.com/page';
        $referer = new Referer($url);

        self::assertCount(1, $referer->getValues());
        self::assertSame($url, $referer->getHeaderLine());
        self::assertSame(HeaderName::REFERER . ': ' . $url, $referer->__toString());
    }

    public function testWithMultipleValues(): void
    {
        $url1    = 'https://example.com/page1';
        $url2    = 'https://example.com/page2';
        $referer = new Referer($url1, $url2);

        self::assertCount(2, $referer->getValues());
        self::assertSame("$url1, $url2", $referer->getHeaderLine());
    }

    public function testWithValueContract(): void
    {
        $value   = new Value('https://example.com');
        $referer = new Referer($value);

        self::assertCount(1, $referer->getValues());
        self::assertSame('https://example.com', $referer->getHeaderLine());
    }

    public function testWithMixedValues(): void
    {
        $value   = new Value('https://example.com/first');
        $referer = new Referer($value, 'https://example.com/second');

        self::assertCount(2, $referer->getValues());
        self::assertSame('https://example.com/first, https://example.com/second', $referer->getHeaderLine());
    }

    public function testToString(): void
    {
        $url     = 'https://example.com/path?query=value';
        $referer = new Referer($url);

        self::assertSame(HeaderName::REFERER . ': ' . $url, $referer->__toString());
    }

    public function testWithValues(): void
    {
        $referer    = new Referer('https://original.com');
        $newReferer = $referer->withValues('https://new.com');

        self::assertNotSame($referer, $newReferer);
        self::assertSame('https://original.com', $referer->getHeaderLine());
        self::assertSame('https://new.com', $newReferer->getHeaderLine());
        self::assertSame(HeaderName::REFERER, $newReferer->getName());
    }

    public function testWithAddedValues(): void
    {
        $referer    = new Referer('https://original.com');
        $newReferer = $referer->withAddedValues('https://added.com');

        self::assertNotSame($referer, $newReferer);
        self::assertCount(1, $referer->getValues());
        self::assertCount(2, $newReferer->getValues());
        self::assertSame('https://original.com, https://added.com', $newReferer->getHeaderLine());
    }

    public function testJsonSerialize(): void
    {
        $url     = 'https://example.com';
        $referer = new Referer($url);

        self::assertSame(HeaderName::REFERER . ': ' . $url, $referer->jsonSerialize());
    }

    public function testEmptyReferer(): void
    {
        $referer = new Referer();

        self::assertCount(0, $referer->getValues());
        self::assertSame('', $referer->getHeaderLine());
        self::assertSame('', $referer->__toString());
    }
}
