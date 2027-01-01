<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header\Collection;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidHeaderNameException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidHeaderParamException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;
use function array_map;
use function array_values;
use function is_array;
use function strtolower;

final class HeaderCollectionTest extends TestCase
{
    use VectorTrait;

    protected HeaderCollection $headerData;

    protected Header $hostHeader;

    protected Header $contentTypeHeader;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromArrayVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.from-array');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAllExceptVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.get-all-except');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHeaderLineVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.get-header-line');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetOnlyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.get-only');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.has');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.with-added-headers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithHeaderVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.with-header');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.with-headers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithoutHeaderVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.without-header');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithoutHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.collection.header-collection.without-headers');
    }

    /**
     * @param array<array-key, mixed> $input
     */
    private static function vectorCollection(array $input): HeaderCollection
    {
        return new HeaderCollection(...self::vectorHeaders((array) $input['headers']));
    }

    /**
     * @param array<array-key, mixed> $headers
     *
     * @return array<int, Header>
     */
    private static function vectorHeaders(array $headers): array
    {
        return array_map(
            static fn (mixed $header): Header => self::vectorHeader((array) $header),
            array_values($headers)
        );
    }

    /**
     * @param array<array-key, mixed> $header
     */
    private static function vectorHeader(array $header): Header
    {
        return new Header(
            (string) $header['name'],
            ...array_map(strval(...), array_values((array) $header['values']))
        );
    }

    /**
     * @param array<array-key, HeaderContract> $headers
     *
     * @return array<array-key, array<string, string>>
     */
    private static function projectVectorHeaders(array $headers): array
    {
        return array_map(
            static fn (HeaderContract $header): array => [
                'name'       => $header->getName(),
                'headerLine' => $header->getHeaderLine(),
            ],
            $headers
        );
    }

    protected function setUp(): void
    {
        $this->hostHeader        = new Header(HeaderName::HOST, 'example.com');
        $this->contentTypeHeader = new Header(HeaderName::CONTENT_TYPE, 'application/json');
        $this->headerData        = new HeaderCollection($this->hostHeader, $this->contentTypeHeader);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => self::projectVectorHeaders(self::vectorCollection((array) $input)->getAll()));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromArrayVectors')]
    public function testFromArrayVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $data = array_map(
                static fn (mixed $param): mixed => is_array($param) && isset($param['header'])
                    ? self::vectorHeader((array) $param['header'])
                    : $param,
                (array) $input
            );

            return self::projectVectorHeaders(HeaderCollection::fromArray($data)->getAll());
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetAllExceptVectors')]
    public function testGetAllExceptVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->getAllExcept(...array_map(strval(...), (array) $input['names']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetHeaderLineVectors')]
    public function testGetHeaderLineVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::vectorCollection($input)->getHeaderLine((string) $input['name']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetOnlyVectors')]
    public function testGetOnlyVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->getOnly(...array_map(strval(...), (array) $input['names']))
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input  = (array) $input;
            $header = self::vectorCollection($input)->get((string) $input['name']);

            return ['name' => $header->getName(), 'headerLine' => $header->getHeaderLine()];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideHasVectors')]
    public function testHasVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::vectorCollection($input)->has((string) $input['name']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithAddedHeadersVectors')]
    public function testWithAddedHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->withAddedHeaders(...self::vectorHeaders((array) $input['withAddedHeaders']))->getAll()
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithHeaderVectors')]
    public function testWithHeaderVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->withHeader(self::vectorHeader((array) $input['header']))->getAll()
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithHeadersVectors')]
    public function testWithHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->withHeaders(...self::vectorHeaders((array) $input['withHeaders']))->getAll()
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithoutHeaderVectors')]
    public function testWithoutHeaderVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->withoutHeader((string) $input['name'])->getAll()
            );
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideWithoutHeadersVectors')]
    public function testWithoutHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return self::projectVectorHeaders(
                self::vectorCollection($input)->withoutHeaders(...array_map(strval(...), (array) $input['names']))->getAll()
            );
        });
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(HeaderCollectionContract::class, $this->headerData);
    }

    public function testConstructorWithNoHeaders(): void
    {
        $headerData = new HeaderCollection();

        self::assertEmpty($headerData->getAll());
    }

    public function testConstructorNormalizesHeaderNames(): void
    {
        $headers = $this->headerData->getAll();

        self::assertArrayHasKey(strtolower(HeaderName::HOST), $headers);
        self::assertArrayHasKey(strtolower(HeaderName::CONTENT_TYPE), $headers);
    }

    public function testHasHeaderReturnsTrue(): void
    {
        self::assertTrue($this->headerData->has(HeaderName::HOST));
        self::assertTrue($this->headerData->has(HeaderName::CONTENT_TYPE));
    }

    public function testHasHeaderIsCaseInsensitive(): void
    {
        self::assertTrue($this->headerData->has('host'));
        self::assertTrue($this->headerData->has('HOST'));
        self::assertTrue($this->headerData->has('Host'));
    }

    public function testHasHeaderReturnsFalse(): void
    {
        self::assertFalse($this->headerData->has('X-Custom'));
    }

    public function testGetHeaderReturnsHeader(): void
    {
        $header = $this->headerData->get(HeaderName::HOST);

        self::assertNotNull($header);
        self::assertSame(HeaderName::HOST, $header->getName());
    }

    public function testGetHeaderIsCaseInsensitive(): void
    {
        $header1 = $this->headerData->get('host');
        $header2 = $this->headerData->get('HOST');
        $header3 = $this->headerData->get('Host');

        self::assertNotNull($header1);
        self::assertNotNull($header2);
        self::assertNotNull($header3);
        self::assertSame($header1, $header2);
        self::assertSame($header2, $header3);
    }

    public function testGetHeaderReturnsThrowsForMissing(): void
    {
        $name = 'X-Custom';

        $this->expectException(HttpHeaderInvalidHeaderNameException::class);
        $this->expectExceptionMessage("Header $name does not exist");

        self::assertFalse($this->headerData->has($name));

        $this->headerData->get($name);
    }

    public function testGetHeaders(): void
    {
        $headers = $this->headerData->getAll();

        self::assertCount(2, $headers);
    }

    public function testOnlyHeaders(): void
    {
        $only = $this->headerData->getOnly(strtolower(HeaderName::HOST));

        self::assertCount(1, $only);
        self::assertArrayHasKey(strtolower(HeaderName::HOST), $only);
        self::assertArrayNotHasKey(strtolower(HeaderName::CONTENT_TYPE), $only);
    }

    public function testOnlyHeadersMatchesANameInAnyCase(): void
    {
        $only = $this->headerData->getOnly('HOST');

        self::assertSame([strtolower(HeaderName::HOST)], array_keys($only));
    }

    public function testOnlyHeadersWithNonexistentNames(): void
    {
        $only = $this->headerData->getOnly('x-nonexistent');

        self::assertEmpty($only);
    }

    public function testExceptHeaders(): void
    {
        $except = $this->headerData->getAllExcept(strtolower(HeaderName::HOST));

        self::assertCount(1, $except);
        self::assertArrayNotHasKey(strtolower(HeaderName::HOST), $except);
        self::assertArrayHasKey(strtolower(HeaderName::CONTENT_TYPE), $except);
    }

    public function testExceptHeadersMatchesANameInAnyCase(): void
    {
        $except = $this->headerData->getAllExcept('HOST');

        self::assertSame([strtolower(HeaderName::CONTENT_TYPE)], array_keys($except));
    }

    public function testExceptHeadersWithNonexistentNames(): void
    {
        $except = $this->headerData->getAllExcept('x-nonexistent');

        self::assertCount(2, $except);
    }

    public function testWithHeaderReturnsNewInstance(): void
    {
        $newHeader = new Header('X-Custom', 'value');
        $new       = $this->headerData->withHeader($newHeader);

        self::assertNotSame($this->headerData, $new);
        self::assertTrue($new->has('X-Custom'));
        self::assertCount(3, $new->getAll());
    }

    public function testWithHeaderDoesNotModifyOriginal(): void
    {
        $newHeader = new Header('X-Custom', 'value');
        $this->headerData->withHeader($newHeader);

        self::assertFalse($this->headerData->has('X-Custom'));
        self::assertCount(2, $this->headerData->getAll());
    }

    public function testWithHeaderOverridesExisting(): void
    {
        $replacement = new Header(HeaderName::HOST, 'new-host.com');
        $new         = $this->headerData->withHeader($replacement);

        self::assertCount(2, $new->getAll());

        $header = $new->get(HeaderName::HOST);

        self::assertNotNull($header);
        self::assertSame('new-host.com', $header->getHeaderLine());
    }

    public function testWithHeadersReturnsNewInstance(): void
    {
        $header1 = new Header('X-First', 'one');
        $header2 = new Header('X-Second', 'two');
        $new     = $this->headerData->withHeaders($header1, $header2);

        self::assertNotSame($this->headerData, $new);
        self::assertCount(2, $new->getAll());
        self::assertTrue($new->has('X-First'));
        self::assertTrue($new->has('X-Second'));
        self::assertFalse($new->has(HeaderName::HOST));
    }

    public function testWithHeadersDoesNotModifyOriginal(): void
    {
        $header = new Header('X-Custom', 'value');
        $this->headerData->withHeaders($header);

        self::assertTrue($this->headerData->has(HeaderName::HOST));
        self::assertTrue($this->headerData->has(HeaderName::CONTENT_TYPE));
    }

    public function testWithAddedHeadersReturnsNewInstance(): void
    {
        $newHeader = new Header('X-Custom', 'value');
        $new       = $this->headerData->withAddedHeaders($newHeader);

        self::assertNotSame($this->headerData, $new);
        self::assertCount(3, $new->getAll());
        self::assertTrue($new->has(HeaderName::HOST));
        self::assertTrue($new->has(HeaderName::CONTENT_TYPE));
        self::assertTrue($new->has('X-Custom'));
    }

    public function testWithAddedHeadersMergesExisting(): void
    {
        $additionalHost = new Header(HeaderName::HOST, 'another.com');
        $new            = $this->headerData->withAddedHeaders($additionalHost);

        self::assertCount(2, $new->getAll());

        $header = $new->get(HeaderName::HOST);

        self::assertNotNull($header);
        self::assertSame('example.com, another.com', $header->getHeaderLine());
    }

    public function testWithAddedHeadersDoesNotModifyOriginal(): void
    {
        $newHeader = new Header('X-Custom', 'value');
        $this->headerData->withAddedHeaders($newHeader);

        self::assertFalse($this->headerData->has('X-Custom'));
    }

    public function testWithoutHeadersReturnsNewInstance(): void
    {
        $new = $this->headerData->withoutHeaders(HeaderName::HOST);

        self::assertNotSame($this->headerData, $new);
        self::assertCount(1, $new->getAll());
        self::assertFalse($new->has(HeaderName::HOST));
        self::assertTrue($new->has(HeaderName::CONTENT_TYPE));
    }

    public function testWithoutHeadersDoesNotModifyOriginal(): void
    {
        $this->headerData->withoutHeaders(HeaderName::HOST);

        self::assertTrue($this->headerData->has(HeaderName::HOST));
        self::assertCount(2, $this->headerData->getAll());
    }

    public function testWithoutHeadersWithMultipleNames(): void
    {
        $new = $this->headerData->withoutHeaders(HeaderName::HOST, HeaderName::CONTENT_TYPE);

        self::assertEmpty($new->getAll());
    }

    public function testWithoutHeadersWithNonexistentName(): void
    {
        $new = $this->headerData->withoutHeaders('X-Nonexistent');

        self::assertCount(2, $new->getAll());
    }

    public function testFromArray(): void
    {
        $header     = new Header('X-Test', 'value');
        $headerData = HeaderCollection::fromArray(['x-test' => $header]);

        self::assertNotNull($headerData->get('X-Test'));
    }

    public function testFromArrayThrowsForInvalidData(): void
    {
        $this->expectException(HttpHeaderInvalidHeaderParamException::class);

        HeaderCollection::fromArray(['invalid' => 'not-a-header']);
    }

    public function testConstructorDeduplicatesByNormalizedName(): void
    {
        $host1      = new Header('Host', 'first.com');
        $host2      = new Header('Host', 'second.com');
        $headerData = new HeaderCollection($host1, $host2);

        self::assertCount(1, $headerData->getAll());

        $header = $headerData->get('Host');

        self::assertNotNull($header);
        self::assertSame('second.com', $header->getHeaderLine());
    }

    public function testGetHeaderLineReturnsValueOrEmpty(): void
    {
        self::assertSame('example.com', $this->headerData->getHeaderLine(HeaderName::HOST));
        self::assertSame('', $this->headerData->getHeaderLine('X-Missing'));
    }

    public function testWithoutHeaderRemovesHeaderAndIgnoresMissing(): void
    {
        $without = $this->headerData->withoutHeader(HeaderName::HOST);

        self::assertNotSame($this->headerData, $without);
        self::assertFalse($without->has(HeaderName::HOST));
        self::assertTrue($without->has(HeaderName::CONTENT_TYPE));

        $unchanged = $this->headerData->withoutHeader('X-Missing');

        self::assertNotSame($this->headerData, $unchanged);
        self::assertTrue($unchanged->has(HeaderName::HOST));
    }

    public function testANumericHeaderNameAfterAnotherHeader(): void
    {
        $headers = HeaderCollection::fromArray([
            'host' => new Header('host', 'localhost'),
            '123'  => new Header('123', 'a'),
        ]);

        self::assertSame('localhost', $headers->getHeaderLine('host'));
        self::assertSame('a', $headers->getHeaderLine('123'));
        self::assertCount(1, $headers->getOnly('123'));
        self::assertCount(1, $headers->getAllExcept('123'));
        self::assertFalse($headers->withoutHeader('123')->has('123'));
    }
}
