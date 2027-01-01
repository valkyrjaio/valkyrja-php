<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Request;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\ContentTypeValue;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\Contract\ParsedJsonParamCollectionContract;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidJsonBodyException;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Fixtures\Http\Message\Request\JsonPatchServerRequestFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Request\ShallowJsonServerRequestFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_filter;
use function array_key_exists;
use function array_map;
use function json_encode;
use function max;
use function str_repeat;

use const ARRAY_FILTER_USE_KEY;
use const JSON_THROW_ON_ERROR;

final class JsonServerRequestTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.json-server-request.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetParsedJsonVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.json-server-request.get-parsed-json');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithParsedJsonVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.json-server-request.with-parsed-json');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.json-server-request.with-headers');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideContentTypes(): array
    {
        return [
            'json'                       => ['application/json', true],
            'json with a parameter'      => ['application/json; charset=utf-8', true],
            'json with a space before ;' => ['application/json ;charset=utf-8', true],
            'json in another case'       => ['Application/JSON', true],
            'json patch'                 => ['application/json-patch+json', false],
            'problem details'            => ['application/problem+json', false],
            'json as a parameter'        => ['multipart/related; type="application/json"', false],
            'text'                       => ['text/plain', false],
            'empty'                      => ['', false],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideInvalidBodies(): array
    {
        $invalid  = 'The body is not valid JSON';
        $noObject = 'The JSON body must be an object or an array';
        $tooDeep  = 'The JSON body must not nest more than 512 levels';

        return [
            'a text'                 => ['not json', $invalid],
            'an object and a text'   => ['{"test":"foo"} x', $invalid],
            'bytes that are no text' => ["{\"test\":\"\xff\"}", $invalid],
            'a string'               => ['"text"', $noObject],
            'a number'               => ['5', $noObject],
            'zero'                   => ['0', $noObject],
            'true'                   => ['true', $noObject],
            'false'                  => ['false', $noObject],
            'null'                   => ['null', $noObject],
            '513 arrays'             => [str_repeat('[', 513) . str_repeat(']', 513), $tooDeep],
            '513 objects'            => [str_repeat('{"a":', 513) . '1' . str_repeat('}', 513), $tooDeep],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideBodiesWithoutParams(): array
    {
        return [
            'an empty body'                => ['application/json', ''],
            'an empty object'              => ['application/json', '{}'],
            'an empty array'               => ['application/json', '[]'],
            'a text in another media type' => ['text/plain', 'not json'],
        ];
    }

    /**
     * Build a json server request from the vector input.
     *
     * @param array<string, mixed> $input The vector input
     */
    private static function vectorJsonServerRequest(array $input): JsonServerRequest
    {
        $args = [];

        if (array_key_exists('body', $input)) {
            $args['body'] = self::vectorStream($input['body']);
        }

        if (array_key_exists('contentType', $input)) {
            $args['headers'] = new HeaderCollection(new Header(HeaderName::CONTENT_TYPE, $input['contentType']));
        }

        if (array_key_exists('parsedBody', $input)) {
            $args['parsedBody'] = new ParsedBodyParamCollection($input['parsedBody']);
        }

        return new JsonServerRequest(...$args);
    }

    /**
     * Count the levels that a collection nests, with the collection itself as the first.
     */
    private static function countLevels(ParsedJsonParamCollectionContract $collection): int
    {
        $levels = [0];

        foreach ($collection->getAll() as $param) {
            if ($param instanceof ParsedJsonParamCollectionContract) {
                $levels[] = self::countLevels($param);
            }
        }

        return 1 + max($levels);
    }

    /**
     * Build a header collection from a vector list of headers.
     *
     * @param list<array{name: string, values: list<string>}> $headers The headers
     */
    private static function vectorHeaderCollection(array $headers): HeaderCollection
    {
        return new HeaderCollection(
            ...array_map(
                static fn (array $header): Header => new Header($header['name'], ...$header['values']),
                $headers
            )
        );
    }

    /**
     * Build a stream that holds the given content.
     */
    private static function vectorStream(string $content): Stream
    {
        $stream = new Stream();
        $stream->write($content);
        $stream->rewind();

        return $stream;
    }

    /**
     * @throws JsonException
     */
    public function testParsedJson(): void
    {
        $json        = [
            'test' => 'foo',
            'foo'  => 2,
            'bar'  => [],
            'null' => null,
        ];
        $json2       = [
            'test2' => 'bar',
            'foo2'  => 1,
        ];
        $jsonHeaders = new HeaderCollection(new ContentType(ContentTypeValue::APPLICATION_JSON));
        $jsonBody    = new Stream();
        $jsonBody->write(json_encode($json, JSON_THROW_ON_ERROR));

        $request  = new JsonServerRequest();
        $request2 = new JsonServerRequest(headers: $jsonHeaders);
        $request3 = new JsonServerRequest(body: $jsonBody, headers: $jsonHeaders);
        $request4 = new JsonServerRequest(
            body: $jsonBody,
            headers: $jsonHeaders,
            parsedBody: ParsedBodyParamCollection::fromArray(['test' => 'notFoo'])
        );
        $request5 = $request3->withParsedJson(
            ParsedJsonParamCollection::fromArray($json2)
        );
        $request6 = $request4->withParsedJson(
            ParsedJsonParamCollection::fromArray($json2)
        );
        $request7 = $request3->withParsedJson(
            $request3->getParsedJson()->withAdded(['test3' => 'fire'])
        );
        $request8 = $request4->withParsedJson(
            $request3->getParsedJson()->withAdded(['test3' => 'pie'])
        );

        self::assertNotSame($request3, $request5);
        self::assertNotSame($request4, $request6);
        self::assertNotSame($request3, $request7);
        self::assertNotSame($request4, $request8);

        self::assertEmpty($request->getParsedJson()->getAll());
        self::assertEmpty($request2->getParsedJson()->getAll());
        self::assertNotEmpty($request3->getParsedJson()->getAll());
        self::assertNotEmpty($request4->getParsedJson()->getAll());
        self::assertNotEmpty($request5->getParsedJson()->getAll());
        self::assertNotEmpty($request6->getParsedJson()->getAll());
        self::assertNotEmpty($request7->getParsedJson()->getAll());
        self::assertNotEmpty($request8->getParsedJson()->getAll());

        self::assertSame(
            array_filter(
                $json,
                static fn (string|int $name): bool => $name === 'test' || $name === 'null',
                ARRAY_FILTER_USE_KEY
            ),
            $request3->getParsedJson()->getOnly('test', 'null')
        );
        self::assertSameCount(
            array_filter(
                $json,
                static fn (string|int $name): bool => $name !== 'test' && $name !== 'null',
                ARRAY_FILTER_USE_KEY
            ),
            $request3->getParsedJson()->getAllExcept('test', 'null')
        );

        self::assertEmpty($request3->getParsedBody()->getAll());
        self::assertNotEmpty($request4->getParsedBody()->getAll());
        self::assertEmpty($request5->getParsedBody()->getAll());
        self::assertNotEmpty($request6->getParsedBody()->getAll());
        self::assertEmpty($request7->getParsedBody()->getAll());
        self::assertNotEmpty($request8->getParsedBody()->getAll());

        self::assertTrue($request3->getParsedJson()->has('test'));
        self::assertTrue($request3->getParsedJson()->has('foo'));
        self::assertTrue($request3->getParsedJson()->has('bar'));
        self::assertTrue($request3->getParsedJson()->has('null'));

        self::assertTrue($request4->getParsedJson()->has('test'));
        self::assertTrue($request4->getParsedJson()->has('foo'));
        self::assertTrue($request4->getParsedJson()->has('bar'));
        self::assertTrue($request4->getParsedJson()->has('null'));

        self::assertFalse($request5->getParsedJson()->has('test'));
        self::assertFalse($request5->getParsedJson()->has('foo'));
        self::assertFalse($request5->getParsedJson()->has('bar'));
        self::assertFalse($request5->getParsedJson()->has('null'));
        self::assertTrue($request5->getParsedJson()->has('test2'));
        self::assertTrue($request5->getParsedJson()->has('foo2'));

        self::assertFalse($request6->getParsedJson()->has('test'));
        self::assertFalse($request6->getParsedJson()->has('foo'));
        self::assertFalse($request6->getParsedJson()->has('bar'));
        self::assertFalse($request6->getParsedJson()->has('null'));
        self::assertTrue($request6->getParsedJson()->has('test2'));
        self::assertTrue($request6->getParsedJson()->has('foo2'));

        self::assertTrue($request7->getParsedJson()->has('test'));
        self::assertTrue($request7->getParsedJson()->has('foo'));
        self::assertTrue($request7->getParsedJson()->has('bar'));
        self::assertTrue($request7->getParsedJson()->has('null'));
        self::assertTrue($request7->getParsedJson()->has('test3'));

        self::assertTrue($request8->getParsedJson()->has('test'));
        self::assertTrue($request8->getParsedJson()->has('foo'));
        self::assertTrue($request8->getParsedJson()->has('bar'));
        self::assertTrue($request8->getParsedJson()->has('null'));
        self::assertTrue($request8->getParsedJson()->has('test3'));

        self::assertSame('foo', $request3->getParsedJson()->get('test'));
        self::assertSame('foo', $request3->getParsedJson()->get('test'));
        self::assertSame(2, $request3->getParsedJson()->get('foo'));
        self::assertInstanceOf(ParsedJsonParamCollection::class, $request3->getParsedJson()->get('bar'));
        self::assertNull($request3->getParsedJson()->get('null'));

        self::assertSame('foo', $request4->getParsedJson()->get('test'));
        self::assertSame('notFoo', $request4->getParsedBody()->get('test'));

        self::assertSame('bar', $request5->getParsedJson()->get('test2'));
        self::assertSame(1, $request5->getParsedJson()->get('foo2'));

        self::assertSame('bar', $request6->getParsedJson()->get('test2'));
        self::assertSame(1, $request6->getParsedJson()->get('foo2'));

        self::assertSame('fire', $request7->getParsedJson()->get('test3'));
        self::assertSame('pie', $request8->getParsedJson()->get('test3'));
    }

    #[DataProvider('provideContentTypes')]
    public function testOnlyTheJsonMediaTypeIsParsed(string $contentType, bool $isParsed): void
    {
        $request = self::vectorJsonServerRequest(['body' => '{"test":"foo"}', 'contentType' => $contentType]);

        self::assertSame($isParsed ? ['test' => 'foo'] : [], $request->getParsedJson()->getAll());
    }

    #[DataProvider('provideInvalidBodies')]
    public function testAnInvalidJsonBodyThrows(string $body, string $message): void
    {
        $this->expectExceptionObject(new HttpRequestInvalidJsonBodyException($message));

        self::vectorJsonServerRequest(['body' => $body, 'contentType' => 'application/json']);
    }

    public function testABodyOf512LevelsIsParsed(): void
    {
        $body    = '{"a":' . str_repeat('[', 511) . str_repeat(']', 511) . '}';
        $request = self::vectorJsonServerRequest(['body' => $body, 'contentType' => 'application/json']);

        self::assertSame(512, self::countLevels($request->getParsedJson()));
    }

    public function testASubclassCanChangeTheDepthLimit(): void
    {
        $headers = new HeaderCollection(new Header(HeaderName::CONTENT_TYPE, 'application/json'));
        $request = new ShallowJsonServerRequestFixture(body: self::vectorStream('[[]]'), headers: $headers);

        self::assertSame(2, self::countLevels($request->getParsedJson()));

        $this->expectExceptionObject(
            new HttpRequestInvalidJsonBodyException('The JSON body must not nest more than 2 levels')
        );

        new ShallowJsonServerRequestFixture(body: self::vectorStream('[[[]]]'), headers: $headers);
    }

    public function testTheExceptionOfAnInvalidJsonBodyHoldsTheReason(): void
    {
        try {
            self::vectorJsonServerRequest(['body' => '{', 'contentType' => 'application/json']);
        } catch (HttpRequestInvalidJsonBodyException $exception) {
            self::assertInstanceOf(JsonException::class, $exception->getPrevious());

            return;
        }

        self::fail('The body is not valid JSON, and the request did not throw');
    }

    #[DataProvider('provideBodiesWithoutParams')]
    public function testABodyWithoutParamsGivesAnEmptyCollection(string $contentType, string $body): void
    {
        $request = self::vectorJsonServerRequest(['body' => $body, 'contentType' => $contentType]);

        self::assertSame([], $request->getParsedJson()->getAll());
    }

    public function testASubclassCanParseAnotherMediaType(): void
    {
        $request = RequestFactory::fromGlobals(
            server: ['CONTENT_TYPE' => 'application/json-patch+json'],
            class: JsonPatchServerRequestFixture::class,
            stream: self::vectorStream('{"test":"foo"}'),
        );

        self::assertInstanceOf(JsonPatchServerRequestFixture::class, $request);
        self::assertSame(['test' => 'foo'], $request->getParsedJson()->getAll());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $request = self::vectorJsonServerRequest($input);

            return [
                'parsedJson' => $request->getParsedJson()->getAll(),
                'parsedBody' => $request->getParsedBody()->getAll(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetParsedJsonVectors')]
    public function testGetParsedJsonVectors(array $case): void
    {
        self::assertVector(
            $case,
            static fn (array $input): int => self::countLevels(self::vectorJsonServerRequest($input)->getParsedJson())
        );
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithParsedJsonVectors')]
    public function testWithParsedJsonVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $request = self::vectorJsonServerRequest($input)
                ->withParsedJson(ParsedJsonParamCollection::fromArray($input['parsedJson']));

            return [
                'parsedJson' => $request->getParsedJson()->getAll(),
                'parsedBody' => $request->getParsedBody()->getAll(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithHeadersVectors')]
    public function testWithHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $request = self::vectorJsonServerRequest($input)
                ->withParsedJson(ParsedJsonParamCollection::fromArray($input['parsedJson']))
                ->withHeaders(self::vectorHeaderCollection($input['newHeaders']));

            return [
                'parsedJson' => $request->getParsedJson()->getAll(),
            ];
        });
    }
}
