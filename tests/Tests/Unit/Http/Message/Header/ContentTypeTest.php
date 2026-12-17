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
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Value;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;
use function is_array;

final class ContentTypeTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.content-type.construct');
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

            return self::projectVectorHeader(new ContentType(...self::vectorHeaderValues((array) $input['values'])));
        });
    }

    public function testImplementsHeaderContract(): void
    {
        self::assertInstanceOf(HeaderContract::class, new ContentType('text/html'));
    }

    public function testExtendsHeader(): void
    {
        self::assertInstanceOf(Header::class, new ContentType('text/html'));
    }

    public function testHeaderNameIsContentType(): void
    {
        $header = new ContentType('text/html');

        self::assertSame(HeaderName::CONTENT_TYPE, $header->getName());
        self::assertSame('content-type', $header->getNormalizedName());
    }

    public function testWithSingleValue(): void
    {
        $header = new ContentType('application/json');

        self::assertCount(1, $header->getValues());
        self::assertSame('application/json', $header->getHeaderLine());
        self::assertSame(HeaderName::CONTENT_TYPE . ': application/json', $header->__toString());
    }

    public function testWithMultipleValues(): void
    {
        $header = new ContentType('text/html', 'charset=utf-8');

        self::assertCount(2, $header->getValues());
        self::assertSame('text/html, charset=utf-8', $header->getHeaderLine());
    }

    public function testWithValueContract(): void
    {
        $header = new ContentType(new Value('text/plain'));

        self::assertCount(1, $header->getValues());
        self::assertSame('text/plain', $header->getHeaderLine());
    }

    public function testEmpty(): void
    {
        $header = new ContentType();

        self::assertCount(0, $header->getValues());
        self::assertSame('', $header->getHeaderLine());
    }
}
