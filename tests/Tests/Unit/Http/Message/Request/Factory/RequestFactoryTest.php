<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Request\Factory;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Factory\CookieFactory;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidMethodException;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Throwable\Exception\HttpMessageInvalidProtocolVersionException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;
use function explode;
use function in_array;
use function str_replace;
use function strtolower;
use function strtoupper;
use function strval;

final class RequestFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromGlobalsVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.factory.request-factory.from-globals');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromRawRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.factory.request-factory.from-raw-request');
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
     * Build a request from the server variables, and project each part that a vector names.
     *
     * @param array<string, string> $server The server variables
     *
     * @return array<string, mixed>
     */
    private static function projectVectorServer(array $server): array
    {
        // The factory reads the Cookie header only when no cookies are passed, so clear the global it would fall back to.
        $cookies = $_COOKIE;
        $_COOKIE = [];

        try {
            $request = RequestFactory::fromGlobals(server: $server, query: [], body: [], files: []);
        } finally {
            $_COOKIE = $cookies;
        }

        $uri = $request->getUri();

        return [
            'method'        => $request->getMethod()->value,
            'protocol'      => $request->getProtocolVersion()->value,
            'requestTarget' => $request->getRequestTarget(),
            'uri'           => $uri->__toString(),
            'scheme'        => $uri->getScheme()->value,
            'host'          => $uri->getHost(),
            'port'          => $uri->getPort(),
            'path'          => $uri->getPath(),
            'query'         => $uri->getQuery(),
            'fragment'      => $uri->getFragment(),
            'headers'       => self::projectVectorHeaders($request->getHeaders()),
            'cookies'       => $request->getCookieParams()->getAll(),
            'serverParams'  => $request->getServerParams()->getAll(),
            'xhr'           => $request->isXmlHttpRequest(),
        ];
    }

    /**
     * Get the server variables that a server sets for a raw request.
     *
     * @param array{method: string, target: string, protocol: string, secure: bool, headers: list<array{string, string}>} $input The raw request
     *
     * @return array<string, string>
     */
    private static function vectorServerVariables(array $input): array
    {
        $server = [
            'REQUEST_METHOD'  => $input['method'],
            'REQUEST_URI'     => $input['target'],
            'QUERY_STRING'    => explode('?', $input['target'], 2)[1] ?? '',
            'SERVER_PROTOCOL' => $input['protocol'],
        ];

        if ($input['secure']) {
            $server['HTTPS'] = 'on';
        }

        foreach ($input['headers'] as [$name, $value]) {
            $variable = strtoupper(str_replace('-', '_', $name));

            $server[in_array($variable, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $variable : "HTTP_$variable"] = $value;
        }

        return $server;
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

    public function testFromGlobal(): void
    {
        $server               = $_SERVER;
        $_SERVER['HTTP_HOST'] = 'example.com';

        try {
            $request = RequestFactory::fromGlobals();
        } finally {
            $_SERVER = $server;
        }

        self::assertNotEmpty($request->getServerParams()->getAll());
        self::assertNotEmpty($request->getHeaders()->getAll());
        self::assertEmpty($request->getQueryParams()->getAll());
        self::assertEmpty($request->getParsedBody()->getAll());
        self::assertEmpty($request->getUploadedFiles()->getAll());
        self::assertEmpty($request->getBody()->getContents());
        self::assertSame(expected: ProtocolVersion::V1_1, actual: $request->getProtocolVersion());
        self::assertSame(expected: RequestMethod::GET, actual: $request->getMethod());
    }

    public function testProtocolVersion(): void
    {
        $default  = RequestFactory::fromGlobals();
        $v1       = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => '1.0']);
        $v1_1     = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => '1.1']);
        $v2       = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => '2']);
        $v3       = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => '3']);
        $httpV1   = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/1.0']);
        $httpV1_1 = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/1.1']);
        $httpV2   = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/2']);
        $httpV3   = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/3']);
        $httpV2_0 = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/2.0']);
        $httpV3_0 = RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/3.0']);

        self::assertSame(expected: ProtocolVersion::V1_1, actual: $default->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V1, actual: $v1->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V1_1, actual: $v1_1->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V2, actual: $v2->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V3, actual: $v3->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V1, actual: $httpV1->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V1_1, actual: $httpV1_1->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V2, actual: $httpV2->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V3, actual: $httpV3->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V2, actual: $httpV2_0->getProtocolVersion());
        self::assertSame(expected: ProtocolVersion::V3, actual: $httpV3_0->getProtocolVersion());
    }

    public function testRequestMethod(): void
    {
        $default = RequestFactory::fromGlobals();
        $head    = RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => RequestMethod::HEAD->value]);
        $post    = RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => RequestMethod::POST->value]);
        $patch   = RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => RequestMethod::PATCH->value]);
        $delete  = RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => RequestMethod::DELETE->value]);

        self::assertSame(expected: RequestMethod::GET, actual: $default->getMethod());
        self::assertSame(expected: RequestMethod::HEAD, actual: $head->getMethod());
        self::assertSame(expected: RequestMethod::POST, actual: $post->getMethod());
        self::assertSame(expected: RequestMethod::PATCH, actual: $patch->getMethod());
        self::assertSame(expected: RequestMethod::DELETE, actual: $delete->getMethod());
    }

    public function testTheQueryComesFromTheRawQueryString(): void
    {
        $request = RequestFactory::fromGlobals(
            server: ['QUERY_STRING' => 'id=42&id=43&filter[tag]=a&a.b=c']
        );

        self::assertSame(
            expected: ['id' => ['42', '43'], 'filter[tag]' => ['a'], 'a.b' => ['c']],
            actual: $request->getQueryParams()->getAll()
        );
    }

    public function testASuppliedQueryArrayTakesPrecedenceOverTheRawQueryString(): void
    {
        $request = RequestFactory::fromGlobals(
            server: ['QUERY_STRING' => 'id=42'],
            query: ['page' => '2']
        );

        self::assertSame(expected: ['page' => ['2']], actual: $request->getQueryParams()->getAll());
    }

    public function testAUrlEncodedFormComesFromTheRawBody(): void
    {
        $stream = new Stream();
        $stream->write('id=42&id=43&filter%5Btag%5D=a+b');

        $request = RequestFactory::fromGlobals(
            server: ['CONTENT_TYPE' => 'Application/X-WWW-Form-Urlencoded; charset=UTF-8'],
            body: ['ignored' => 'value'],
            stream: $stream
        );

        self::assertSame(
            expected: ['id' => ['42', '43'], 'filter[tag]' => ['a b']],
            actual: $request->getParsedBody()->getAll()
        );
        self::assertSame(expected: $stream, actual: $request->getBody());
        // The body is left at its start, so a later reader sees every byte.
        self::assertSame(expected: 'id=42&id=43&filter%5Btag%5D=a+b', actual: $request->getBody()->getContents());
    }

    public function testAnotherContentTypeTakesTheFormFromTheBodyArray(): void
    {
        $stream = new Stream();
        $stream->write('ignored=raw');

        $request = RequestFactory::fromGlobals(
            server: ['CONTENT_TYPE' => 'multipart/form-data; boundary=x'],
            body: ['title' => 'hello'],
            stream: $stream
        );

        self::assertSame(expected: ['title' => ['hello']], actual: $request->getParsedBody()->getAll());
    }

    public function testARepeatedCookieNameKeepsEveryValue(): void
    {
        $request = RequestFactory::fromGlobals(
            server: ['HTTP_COOKIE' => 'sid=first; theme=dark; sid=second']
        );

        self::assertSame(expected: ['first', 'second'], actual: $request->getCookieParams()->getValues('sid'));
    }

    public function testCookies(): void
    {
        $cookies  = ['cookie' => 'value', 'cookie2' => 'value2'];
        $cookies2 = ['HTTP_COOKIE' => CookieFactory::convertCookieArrayToHeaderString($cookies)];

        $default           = RequestFactory::fromGlobals();
        $cookiesFromHeader = RequestFactory::fromGlobals(
            server: $cookies2
        );
        $cookiesPassedIn   = RequestFactory::fromGlobals(cookies: $cookies);

        self::assertEmpty($default->getCookieParams()->getAll());
        self::assertSame(expected: ['cookie' => ['value'], 'cookie2' => ['value2']], actual: $cookiesFromHeader->getCookieParams()->getAll());
        self::assertSame(expected: 'value', actual: $cookiesFromHeader->getCookieParams()->get(key: 'cookie'));
        self::assertSame(expected: 'value2', actual: $cookiesFromHeader->getCookieParams()->get(key: 'cookie2'));
        self::assertSame(expected: ['cookie' => ['value'], 'cookie2' => ['value2']], actual: $cookiesPassedIn->getCookieParams()->getAll());
        self::assertSame(expected: 'value', actual: $cookiesPassedIn->getCookieParams()->get(key: 'cookie'));
        self::assertSame(expected: 'value2', actual: $cookiesPassedIn->getCookieParams()->get(key: 'cookie2'));
    }

    public function testFiles(): void
    {
        [$uploadedFile, $uploadedFile2] = $this->getUploadedFiles();

        $default       = RequestFactory::fromGlobals();
        $filesPassedIn = RequestFactory::fromGlobals(files: [$uploadedFile, $uploadedFile2]);

        self::assertEmpty($default->getUploadedFiles()->getAll());
        self::assertCount(expectedCount: 2, haystack: $filesPassedIn->getUploadedFiles()->getAll());
        self::assertInstanceOf(
            expected: UploadedFile::class,
            actual: $uploadedFileFromGlobal = $filesPassedIn->getUploadedFiles()->get(0)
        );
        self::assertInstanceOf(
            expected: UploadedFile::class,
            actual: $uploadedFileFromGlobal2 = $filesPassedIn->getUploadedFiles()->get(1)
        );
        self::assertSame(
            expected: $uploadedFile->getStream()->__toString(),
            actual: $uploadedFileFromGlobal->getStream()->__toString()
        );
        self::assertSame(
            expected: $uploadedFile2->getStream()->__toString(),
            actual: $uploadedFileFromGlobal2->getStream()->__toString()
        );
        self::assertSame(
            expected: $uploadedFile->getSize(),
            actual: $uploadedFileFromGlobal->getSize()
        );
        self::assertSame(
            expected: $uploadedFile2->getSize(),
            actual: $uploadedFileFromGlobal2->getSize()
        );
        self::assertSame(
            expected: $uploadedFile->getError(),
            actual: $uploadedFileFromGlobal->getError()
        );
        self::assertSame(
            expected: $uploadedFile2->getError(),
            actual: $uploadedFileFromGlobal2->getError()
        );
        self::assertSame(
            expected: $uploadedFile->getClientFilename(),
            actual: $uploadedFileFromGlobal->getClientFilename()
        );
        self::assertSame(
            expected: $uploadedFile2->getClientFilename(),
            actual: $uploadedFileFromGlobal2->getClientFilename()
        );
        self::assertSame(
            expected: $uploadedFile->getClientMediaType(),
            actual: $uploadedFileFromGlobal->getClientMediaType()
        );
        self::assertSame(
            expected: $uploadedFile2->getClientMediaType(),
            actual: $uploadedFileFromGlobal2->getClientMediaType()
        );
    }

    public function testProtocolVersionInvalidValue(): void
    {
        $this->expectException(HttpMessageInvalidProtocolVersionException::class);

        RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => 'HTTP/invalid']);
    }

    public function testJsonFromGlobals(): void
    {
        $request = RequestFactory::jsonFromGlobals();

        self::assertInstanceOf(
            expected: JsonServerRequest::class,
            actual: $request
        );
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideFromGlobalsVectors')]
    public function testFromGlobalsVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorServer($input['server']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideFromRawRequestVectors')]
    public function testFromRawRequestVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorServer(self::vectorServerVariables($input)));
    }

    public function testFromGlobalsKeepsTheReceivedHostInTheServerParams(): void
    {
        $request = RequestFactory::fromGlobals(
            server: ['REQUEST_URI' => 'http://shop.example/cart', 'HTTP_HOST' => 'other.example'],
            query: [],
            body: [],
            cookies: [],
            files: []
        );

        self::assertSame('shop.example', $request->getHeaders()->getHeaderLine('Host'));
        self::assertSame('other.example', $request->getServerParams()->get('HTTP_HOST'));
    }

    public function testFromGlobalsAddsNoServerParamForTheDefaultMethod(): void
    {
        $request = RequestFactory::fromGlobals(server: []);

        self::assertSame(RequestMethod::GET, $request->getMethod());
        self::assertSame([], $request->getServerParams()->getAll());
    }

    public function testFromGlobalsRejectsAnUnknownMethod(): void
    {
        $this->expectException(HttpRequestInvalidMethodException::class);
        $this->expectExceptionMessage('Invalid request method `PROPFIND` provided');

        RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => 'PROPFIND']);
    }

    public function testFromGlobalsRejectsTheMethodThatOnlyARouteCanName(): void
    {
        $this->expectException(HttpRequestInvalidMethodException::class);
        $this->expectExceptionMessage('Invalid request method `ANY` provided');

        RequestFactory::fromGlobals(server: ['REQUEST_METHOD' => 'ANY']);
    }

    #[TestWith(['XHTTP/1.1'])]
    #[TestWith(['HTTP/1.1x'])]
    public function testProtocolVersionWithOtherTextIsInvalid(string $protocol): void
    {
        $this->expectException(HttpMessageInvalidProtocolVersionException::class);

        RequestFactory::fromGlobals(server: ['SERVER_PROTOCOL' => $protocol]);
    }

    public function testJsonFromGlobalsRunsAnOverrideOfGetRequestMethod(): void
    {
        $factory = new class extends RequestFactory {
            #[Override]
            public static function getRequestMethod(string $method): RequestMethod
            {
                return RequestMethod::PATCH;
            }
        };

        $request = $factory::jsonFromGlobals(server: ['REQUEST_METHOD' => 'GET'], query: [], body: [], cookies: [], files: []);

        self::assertSame(RequestMethod::PATCH, $request->getMethod());
    }

    protected function getUploadedFiles(): array
    {
        $stream = new Stream();
        $stream->write(string: 'test');
        $stream->rewind();

        $stream2 = new Stream();
        $stream2->write(string: 'test2');
        $stream2->rewind();

        $uploadedFile = new UploadedFile(
            stream: $stream,
            uploadError: UploadError::OK,
            size: 1,
            fileName: 'test',
            mediaType: 'txt',
        );

        $uploadedFile2 = new UploadedFile(
            stream: $stream2,
            uploadError: UploadError::OK,
            size: 2,
            fileName: 'test2',
            mediaType: 'txt',
        );

        return [$uploadedFile, $uploadedFile2];
    }
}
