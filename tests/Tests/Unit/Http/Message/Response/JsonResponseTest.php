<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Response;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Message\Response\Throwable\Exception\HttpRequestInvalidJsonCallbackException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;
use function array_map;
use function array_values;
use function strtolower;
use function strval;

final class JsonResponseTest extends TestCase
{
    use VectorTrait;

    /** @var array[] */
    protected const array  JSON         = ['test' => ['foo', 'bar']];
    protected const string JSON_AS_TEXT = '{"test":["foo","bar"]}';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateFromDataVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.create-from-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetBodyAsJsonVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.get-body-as-json');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithCallbackVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.with-callback');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithJsonAsBodyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.with-json-as-body');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithStatusCodeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.with-status-code');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithoutCallbackVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.json-response.without-callback');
    }

    /**
     * Build a json response from the vector data, then apply the position, the new data and the callback in that order.
     *
     * @param array<string, mixed> $input The vector input
     */
    private static function vectorJsonResponse(array $input): JsonResponse
    {
        $response = new JsonResponse($input['data']);

        if (array_key_exists('position', $input)) {
            $response->getBody()->seek($input['position']);
        }

        if (array_key_exists('newData', $input)) {
            $response = $response->withJsonAsBody($input['newData']);
        }

        if (array_key_exists('callback', $input)) {
            $response = $response->withCallback($input['callback']);
        }

        return $response;
    }

    /**
     * Project a header collection to a map of the lower-case header name to the list of values.
     *
     * @return array<string, list<string>>
     */
    private static function projectVectorHeaders(HeaderCollectionContract $headers): array
    {
        $projected = [];

        foreach ($headers->getAll() as $header) {
            $projected[strtolower($header->getName())] = array_values(array_map(strval(...), $header->getValues()));
        }

        return $projected;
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
     * Project a response to the named vector fields.
     *
     * @return array<string, mixed>
     */
    private static function projectVectorResponse(ResponseContract $response, string ...$fields): array
    {
        $projected = [];

        foreach ($fields as $field) {
            $projected[$field] = match ($field) {
                'status'   => $response->getStatusCode()->value,
                'reason'   => $response->getReasonPhrase(),
                'protocol' => $response->getProtocolVersion()->value,
                'headers'  => self::projectVectorHeaders($response->getHeaders()),
                'body'     => $response->getBody()->__toString(),
                'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
            };
        }

        return $projected;
    }

    /**
     * Map the vector status and headers inputs to named arguments.
     *
     * @param array<string, mixed> $input The vector input
     *
     * @return array<string, mixed>
     */
    private static function vectorResponseArgs(array $input): array
    {
        $args = [];

        if (array_key_exists('status', $input)) {
            $args['statusCode'] = StatusCode::from($input['status']);
        }

        if (array_key_exists('headers', $input)) {
            $args['headers'] = self::vectorHeaderCollection($input['headers']);
        }

        return $args;
    }

    /**
     * @throws JsonException
     */
    public function testConstruct(): void
    {
        $response = new JsonResponse(self::JSON, headers: HeaderCollection::fromArray([new Header('Random-Header', 'test')]));

        self::assertSame(self::JSON_AS_TEXT, $response->getBody()->getContents());
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame(StatusCode::OK->asPhrase(), $response->getReasonPhrase());
        self::assertSame('test', $response->getHeaders()->getHeaderLine('Random-Header'));
        self::assertSame('application/json', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    /**
     * @throws JsonException
     */
    public function testCannotReplaceContentTypeFromConstruct(): void
    {
        $response = new JsonResponse(self::JSON, headers: HeaderCollection::fromArray([new ContentType('text')]));

        self::assertSame('application/json', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    /**
     * @throws JsonException
     */
    public function testWithCallback(): void
    {
        $response  = new JsonResponse(self::JSON, headers: HeaderCollection::fromArray([new ContentType('text')]));
        $response2 = $response->withCallback('test');

        self::assertNotSame($response, $response2);

        self::assertSame('application/json', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
        self::assertSame('text/javascript', $response2->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));

        self::assertSame(self::JSON_AS_TEXT, $response->getBody()->getContents());
        self::assertSame('/**/test(' . self::JSON_AS_TEXT . ');', $response2->getBody()->getContents());
    }

    /**
     * @throws JsonException
     */
    public function testWithCallbackWithInvalidCallback(): void
    {
        $this->expectException(HttpRequestInvalidJsonCallbackException::class);

        $response = new JsonResponse(self::JSON, headers: HeaderCollection::fromArray([new ContentType('text')]));
        $response->withCallback('test();');
    }

    /**
     * @throws JsonException
     */
    public function testWithoutCallback(): void
    {
        $response  = new JsonResponse(self::JSON, headers: HeaderCollection::fromArray([new ContentType('text')]));
        $response2 = $response->withCallback('test');
        $response3 = $response2->withoutCallback();

        self::assertNotSame($response, $response2);
        self::assertNotSame($response, $response3);
        self::assertNotSame($response2, $response3);

        self::assertSame('application/json', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
        self::assertSame('text/javascript', $response2->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
        self::assertSame('application/json', $response3->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));

        self::assertSame(self::JSON_AS_TEXT, $response->getBody()->getContents());
        self::assertSame('/**/test(' . self::JSON_AS_TEXT . ');', $response2->getBody()->getContents());
        self::assertSame(self::JSON_AS_TEXT, $response3->getBody()->getContents());
    }

    /**
     * @throws JsonException
     */
    public function testCreateFromDataAndGetBodyAsJson(): void
    {
        $response = JsonResponse::createFromData(self::JSON);

        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame(self::JSON, $response->getBodyAsJson());
    }

    /**
     * @throws JsonException
     */
    public function testWithJsonAsBody(): void
    {
        $response = JsonResponse::createFromData()->withJsonAsBody(['updated' => true]);

        self::assertSame(['updated' => true], $response->getBodyAsJson());
    }

    public function testWithCallbackWrapsABodyThatWasReadBefore(): void
    {
        $response = new JsonResponse(['key' => 'value']);
        $response->getBody()->getContents();

        self::assertSame('/**/test({"key":"value"});', $response->withCallback('test')->getBody()->getContents());
    }

    public function testWithoutCallbackWritesTheReplacedData(): void
    {
        $response = new JsonResponse(['key' => 'value']);
        $restored = $response->withJsonAsBody(['key' => 'other'])->withCallback('test')->withoutCallback();

        self::assertSame('{"key":"other"}', $restored->getBody()->getContents());
        self::assertSame('{"key":"value"}', $response->withoutCallback()->getBody()->getContents());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('data', $input)) {
                $args['data'] = $input['data'];
            }

            return self::projectVectorResponse(new JsonResponse(...$args), 'status', 'reason', 'protocol', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateFromDataVectors')]
    public function testCreateFromDataVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('data', $input)) {
                $args['data'] = $input['data'];
            }

            $response = JsonResponse::createFromData(...$args);

            return [
                ...self::projectVectorResponse($response, 'status', 'headers'),
                'json' => $response->getBodyAsJson(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetBodyAsJsonVectors')]
    public function testGetBodyAsJsonVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::vectorJsonResponse($input)->getBodyAsJson());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithCallbackVectors')]
    public function testWithCallbackVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorResponse(
            self::vectorJsonResponse($input),
            'headers',
            'body'
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithJsonAsBodyVectors')]
    public function testWithJsonAsBodyVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new JsonResponse($input['data'])->withJsonAsBody($input['newData']);

            return [
                ...self::projectVectorResponse($response, 'body'),
                'json' => $response->getBodyAsJson(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithStatusCodeVectors')]
    public function testWithStatusCodeVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorResponse(
            self::vectorJsonResponse($input)->withStatusCode(StatusCode::from($input['newStatus'])),
            'status',
            'headers',
            'body'
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithoutCallbackVectors')]
    public function testWithoutCallbackVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorResponse(
            self::vectorJsonResponse($input)->withoutCallback(),
            'headers',
            'body'
        ));
    }

    public function testTheDefaultEncodingEscapesHtmlAndKeepsSlashes(): void
    {
        $data     = ['html' => '<a href="/b">&\'</a>'];
        $expected = '{"html":"\u003Ca href=\u0022/b\u0022\u003E\u0026\u0027\u003C/a\u003E"}';

        $response = new JsonResponse($data);

        self::assertSame($expected, $response->getBody()->getContents());
        self::assertSame($expected, $response->withJsonAsBody($data)->getBody()->getContents());
        self::assertSame($expected, $response->withCallback('test')->withoutCallback()->getBody()->getContents());
    }
}
