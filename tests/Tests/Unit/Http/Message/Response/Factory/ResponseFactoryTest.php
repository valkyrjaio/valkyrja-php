<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Response\Factory;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\ContentTypeValue;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Factory\ResponseFactory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;
use function array_map;
use function array_values;
use function json_encode;
use function strtolower;
use function strval;

use const JSON_THROW_ON_ERROR;

final class ResponseFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateResponseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.factory.response-factory.create-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateTextResponseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.factory.response-factory.create-text-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateJsonResponseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.factory.response-factory.create-json-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateJsonpResponseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.factory.response-factory.create-jsonp-response');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateRedirectResponseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.factory.response-factory.create-redirect-response');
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

    public function testCreateResponse(): void
    {
        $responseFactory = new ResponseFactory();

        $default  = $responseFactory->createResponse();
        $response = $responseFactory->createResponse(
            content: $content       = 'test',
            statusCode: $statusCode = StatusCode::CREATED,
            headers: HeaderCollection::fromArray([
                new Header('test', 'foo'),
            ])
        );

        self::assertSame('', $default->getBody()->getContents());
        self::assertSame(StatusCode::OK, $default->getStatusCode());
        self::assertSame([], $default->getHeaders()->getAll());

        self::assertSame($content, $response->getBody()->getContents());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame('foo', $response->getHeaders()->getHeaderLine('test'));
    }

    public function testCreateTextResponse(): void
    {
        $responseFactory = new ResponseFactory();

        $default  = $responseFactory->createTextResponse();
        $response = $responseFactory->createTextResponse(
            content: $content       = 'test',
            statusCode: $statusCode = StatusCode::CREATED,
            headers: HeaderCollection::fromArray([
                new Header('test', 'foo'),
            ])
        );

        self::assertSame('', $default->getBody()->getContents());
        self::assertSame(StatusCode::OK, $default->getStatusCode());
        self::assertSame('text/plain; charset=utf-8', $default->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));

        self::assertSame($content, $response->getBody()->getContents());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame('foo', $response->getHeaders()->getHeaderLine('test'));
        self::assertSame('text/plain; charset=utf-8', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    /**
     * @throws JsonException
     */
    public function testCreateJsonResponse(): void
    {
        $responseFactory = new ResponseFactory();

        $default  = $responseFactory->createJsonResponse();
        $response = $responseFactory->createJsonResponse(
            data: $data             = ['test' => 'bar'],
            statusCode: $statusCode = StatusCode::CREATED,
            headers: HeaderCollection::fromArray([
                new Header('test', 'foo'),
            ])
        );

        self::assertSame('[]', $default->getBody()->getContents());
        self::assertSame(StatusCode::OK, $default->getStatusCode());
        self::assertSame(ContentTypeValue::APPLICATION_JSON, $default->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));

        self::assertSame(json_encode($data, JSON_THROW_ON_ERROR), $response->getBody()->getContents());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame('foo', $response->getHeaders()->getHeaderLine('test'));
        self::assertSame(ContentTypeValue::APPLICATION_JSON, $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    /**
     * @throws JsonException
     */
    public function testCreateJsonpResponse(): void
    {
        $responseFactory = new ResponseFactory();
        $callback        = 'callbackMethod';

        $default  = $responseFactory->createJsonpResponse($callback);
        $response = $responseFactory->createJsonpResponse(
            callback: $callback,
            data: ['test' => 'bar'],
            statusCode: $statusCode = StatusCode::CREATED,
            headers: HeaderCollection::fromArray([
                new Header('test', 'foo'),
            ])
        );

        self::assertSame('/**/callbackMethod([]);', $default->getBody()->getContents());
        self::assertSame(StatusCode::OK, $default->getStatusCode());
        self::assertSame(ContentTypeValue::TEXT_JAVASCRIPT, $default->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));

        self::assertSame('/**/callbackMethod({"test":"bar"});', $response->getBody()->getContents());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame('foo', $response->getHeaders()->getHeaderLine('test'));
        self::assertSame(ContentTypeValue::TEXT_JAVASCRIPT, $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    public function testCreateRedirectResponse(): void
    {
        $responseFactory = new ResponseFactory();

        $default  = $responseFactory->createRedirectResponse();
        $response = $responseFactory->createRedirectResponse(
            uri: $uri               = '/redirect-path',
            statusCode: $statusCode = StatusCode::PERMANENT_REDIRECT,
            headers: HeaderCollection::fromArray([
                new Header('test', 'foo'),
            ])
        );

        self::assertSame(StatusCode::FOUND, $default->getStatusCode());
        self::assertSame('/', $default->getHeaders()->getHeaderLine(HeaderName::LOCATION));

        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame('foo', $response->getHeaders()->getHeaderLine('test'));
        self::assertSame($uri, $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateResponseVectors')]
    public function testCreateResponseVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('content', $input)) {
                $args['content'] = $input['content'];
            }

            return self::projectVectorResponse(new ResponseFactory()->createResponse(...$args), 'status', 'reason', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateTextResponseVectors')]
    public function testCreateTextResponseVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('content', $input)) {
                $args['content'] = $input['content'];
            }

            return self::projectVectorResponse(new ResponseFactory()->createTextResponse(...$args), 'status', 'reason', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateJsonResponseVectors')]
    public function testCreateJsonResponseVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('data', $input)) {
                $args['data'] = $input['data'];
            }

            return self::projectVectorResponse(new ResponseFactory()->createJsonResponse(...$args), 'status', 'reason', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateJsonpResponseVectors')]
    public function testCreateJsonpResponseVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('data', $input)) {
                $args['data'] = $input['data'];
            }

            $args['callback'] = $input['callback'];

            return self::projectVectorResponse(new ResponseFactory()->createJsonpResponse(...$args), 'status', 'reason', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateRedirectResponseVectors')]
    public function testCreateRedirectResponseVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('uri', $input)) {
                $args['uri'] = $input['uri'];
            }

            return self::projectVectorResponse(new ResponseFactory()->createRedirectResponse(...$args), 'status', 'reason', 'headers', 'body');
        });
    }
}
