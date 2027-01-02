<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Middleware;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Request\Contract\RequestContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\EmptyResponse;
use Valkyrja\Http\Message\Response\HtmlResponse;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Message\Response\RedirectResponse;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Response\XmlResponse;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;
use Valkyrja\Support\Time\Time;
use Valkyrja\Tests\Fixtures\Http\Middleware\HeadersFromPhpCacheMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\HostPathPrefixMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ObservedWriteCacheMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\PartialWriteCacheMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\RemovedCacheFileMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\CacheResponseVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\FirstMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_diff_key;
use function array_flip;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function glob;
use function hash;
use function implode;
use function is_file;
use function json_encode;
use function mkdir;
use function rmdir;
use function unlink;

/**
 * @phpstan-import-type VectorRequest from CacheResponseVectorTrait
 * @phpstan-import-type VectorEntry from CacheResponseVectorTrait
 */
final class CacheResponseMiddlewareTest extends TestCase
{
    use CacheResponseVectorTrait;
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

    /**
     * @var non-empty-string
     */
    private const string KEY_ATTRIBUTE = 'valkyrja.http.responseCacheKey';

    /**
     * @var non-empty-string
     */
    protected string $filePath;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRequestReceivedVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.middleware.cache-response-middleware.request-received');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideResponseSentVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.middleware.cache-response-middleware.response-sent');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidCachedHeaderProvider(): array
    {
        return [
            'no array'             => ['Link'],
            'no name'              => [['values' => ['a']]],
            'no values'            => [['name' => 'Link', 'value' => 'a, b']],
            'a name of a number'   => [['name' => 1, 'values' => ['a']]],
            'an empty name'        => [['name' => '', 'values' => ['a']]],
            'values with one text' => [['name' => 'Link', 'values' => 'a']],
        ];
    }

    /**
     * @return array<string, array{ServerRequest}>
     */
    public static function uncacheableRequestProvider(): array
    {
        $uri = new Uri(host: 'www.example.com', path: '/uncacheable-request-test');

        return [
            'POST'                    => [new ServerRequest(uri: $uri, method: RequestMethod::POST)],
            'PUT'                     => [new ServerRequest(uri: $uri, method: RequestMethod::PUT)],
            'DELETE'                  => [new ServerRequest(uri: $uri, method: RequestMethod::DELETE)],
            'OPTIONS'                 => [new ServerRequest(uri: $uri, method: RequestMethod::OPTIONS)],
            'an Authorization header' => [new ServerRequest(uri: $uri, headers: new HeaderCollection(new Header('Authorization', 'Bearer token')))],
            'a cookie'                => [new ServerRequest(uri: $uri, cookies: CookieParamCollection::fromArray(['session' => ['visitor-one']]))],
        ];
    }

    /**
     * @return array<string, array{ResponseContract}>
     */
    public static function uncacheableResponseProvider(): array
    {
        $withHeader = static fn (string $name, string ...$values): ResponseContract => new TextResponse('Text', headers: new HeaderCollection(new Header($name, ...$values)));

        return [
            'a 206'                             => [new TextResponse('Te', StatusCode::PARTIAL_CONTENT)],
            'a 304'                             => [new Response(statusCode: StatusCode::NOT_MODIFIED)],
            'a 400'                             => [new TextResponse('Bad', StatusCode::BAD_REQUEST)],
            'a 404'                             => [new TextResponse('Not found', StatusCode::NOT_FOUND)],
            'a Set-Cookie header'               => [$withHeader('Set-Cookie', 'session=visitor-one')],
            'a Vary header'                     => [$withHeader('Vary', 'Accept-Language')],
            'no-store'                          => [$withHeader('Cache-Control', 'no-store')],
            'no-cache'                          => [$withHeader('Cache-Control', 'no-cache')],
            'private'                           => [$withHeader('Cache-Control', 'private')],
            'a directive in upper case'         => [$withHeader('Cache-Control', 'NO-STORE')],
            'a directive with a value'          => [$withHeader('Cache-Control', 'private="X-Name"')],
            'a directive after another'         => [$withHeader('Cache-Control', 'max-age=60, no-store')],
            'a directive in a value of its own' => [$withHeader('Cache-Control', 'max-age=60', 'no-store')],
            'a body that is not valid UTF-8'    => [new Response()->withBody(self::createStream("\x89PNG\r\n\x1a\n\xff"))],
            'a header that is not valid UTF-8'  => [$withHeader('X-Name', "caf\xe9")],
        ];
    }

    /**
     * @return array<string, array{Uri, RequestMethod}>
     */
    public static function otherKeyProvider(): array
    {
        $uri = self::createKeyUri();

        return [
            'another method'             => [$uri, RequestMethod::HEAD],
            'another scheme'             => [$uri->withScheme(Scheme::HTTP), RequestMethod::GET],
            'another host'               => [$uri->withHost('tenant.example.com'), RequestMethod::GET],
            'another port'               => [$uri->withPort(8443), RequestMethod::GET],
            'another path'               => [$uri->withPath('/other'), RequestMethod::GET],
            'another query'              => [$uri->withQuery('a=1&b=3'), RequestMethod::GET],
            'the query in another order' => [$uri->withQuery('b=2&a=1'), RequestMethod::GET],
        ];
    }

    /**
     * @return array<string, array{list<string>, bool}>
     */
    public static function headersFromPhpProvider(): array
    {
        return [
            'no header'                     => [[], true],
            'no cookie'                     => [['X-Powered-By: PHP', 'X-Note: Set-Cookie: a=1'], true],
            'a cookie'                      => [['Set-Cookie: session=one; path=/'], false],
            'a cookie after another header' => [['X-Powered-By: PHP', 'Set-Cookie: session=one'], false],
            'a cookie in lower case'        => [['set-cookie: session=one'], false],
        ];
    }

    /**
     * Get the result of a request-received vector for a response that the cache served.
     *
     * @return array<string, mixed>
     */
    private static function projectServedResponse(ResponseContract $response): array
    {
        $hasAge = $response->getHeaders()->has(HeaderName::AGE);

        return [
            'served' => true,
            'status' => $response->getStatusCode()->value,
            'hasAge' => $hasAge,
            'age'    => $hasAge ? self::roundDownToAMinute((int) $response->getHeaders()->getHeaderLine(HeaderName::AGE)) : null,
        ];
    }

    /**
     * Get the result of a request-received vector for a request that goes on.
     *
     * @return array<string, mixed>
     */
    private static function projectPassedOnRequest(ServerRequestContract $request): array
    {
        $attributes = $request->getAttributes()->getAll();
        $hasKey     = isset($attributes[self::KEY_ATTRIBUTE]);

        unset($attributes[self::KEY_ATTRIBUTE]);

        return [
            'served'     => false,
            'status'     => null,
            'hasAge'     => false,
            'age'        => null,
            'hasKey'     => $hasKey,
            'attributes' => $attributes,
        ];
    }

    /**
     * Get the request that the write half receives in a response-sent vector.
     *
     * @param array{request: VectorRequest, readHalf?: bool, changes?: array{scheme?: string, host?: string, port?: int<0, max>, path?: string, query?: string}, ...} $input The input of the case
     */
    private static function getRequestForTheWriteHalf(CacheResponseMiddleware $middleware, array $input): ServerRequestContract
    {
        $request = self::createVectorRequest($input['request']);

        if (($input['readHalf'] ?? true) === true) {
            $request = $middleware->requestReceived($request, new RequestReceivedHandler());

            self::assertInstanceOf(ServerRequestContract::class, $request);
        }

        $changes = $input['changes'] ?? [];

        if ($changes === []) {
            return $request;
        }

        // The uri is the only part that a case changes, and a change of another part must not pass unseen
        self::assertSame([], array_diff_key($changes, array_flip(['scheme', 'host', 'port', 'path', 'query'])));

        return $request->withUri(self::createVectorUri([...$input['request'], ...$changes]));
    }

    private static function createKeyUri(): Uri
    {
        return new Uri(scheme: Scheme::HTTPS, host: 'www.example.com', path: '/key-test', query: 'a=1&b=2');
    }

    private static function createStream(string $contents): Stream
    {
        $stream = new Stream();
        $stream->write($contents);

        return $stream;
    }

    /**
     * Create the JSON of a stored text response.
     */
    private static function createEntry(string $body, StatusCode $statusCode = StatusCode::OK): string
    {
        return (string) json_encode([
            'class'        => TextResponse::class,
            'statusCode'   => $statusCode->value,
            'reasonPhrase' => $statusCode->asPhrase(),
            'headers'      => [],
            'body'         => $body,
        ]);
    }

    /**
     * Run both halves of the middleware for a request that the cache does not answer.
     */
    private static function storeResponse(
        CacheResponseMiddleware $middleware,
        ServerRequestContract $request,
        ResponseContract $response
    ): ServerRequestContract {
        $passedOn = $middleware->requestReceived($request, new RequestReceivedHandler());

        self::assertInstanceOf(ServerRequestContract::class, $passedOn);

        $middleware->responseSent($passedOn, $response, new ResponseSentHandler());

        return $passedOn;
    }

    /**
     * Get the cache key that a request must have.
     */
    private static function getCacheKey(ServerRequestContract $request): string
    {
        $uri = $request->getUri();

        return implode("\n", [
            $request->getMethod()->value,
            $uri->getScheme()->value,
            $uri->getHostPort(),
            $uri->getPath(),
            $uri->getQuery(),
        ]);
    }

    protected function setUp(): void
    {
        $this->filePath = Directory::storagePath('app');
    }

    public function testThroughHandler(): void
    {
        $container  = new Container();

        $container->bind(CacheResponseMiddleware::class, fn () => new CacheResponseMiddleware($this->filePath));

        $beforeHandler = new RequestReceivedHandler($container);
        $beforeHandler->add(CacheResponseMiddleware::class);
        $responseSentHandler = new ResponseSentHandler($container);
        $responseSentHandler->add(CacheResponseMiddleware::class);

        $request  = new ServerRequest();
        $response = new EmptyResponse();

        $beforeResponse = $beforeHandler->requestReceived($request);

        // Ensure the initial request doesn't get any cached response
        self::assertInstanceOf(ServerRequestContract::class, $beforeResponse);

        $responseSentHandler->responseSent($beforeResponse, $response);

        $beforeHandler = new RequestReceivedHandler($container);
        $beforeHandler->add(CacheResponseMiddleware::class);

        $beforeResponseAfterResponseSent = $beforeHandler->requestReceived($request);

        // Test that a subsequent request gets a response from cache
        self::assertInstanceOf(ResponseContract::class, $beforeResponseAfterResponseSent);

        // Write a bad cache
        file_put_contents($this->getCachePathForRequest($request), '<?php return new \stdClass();');

        $beforeHandler = new RequestReceivedHandler($container);
        $beforeHandler->add(CacheResponseMiddleware::class);

        $beforeResponseWithBadCache = $beforeHandler->requestReceived($request);

        // Test that a subsequent request gets a request when the cached response is not valid
        self::assertInstanceOf(ServerRequestContract::class, $beforeResponseWithBadCache);

        $responseSentHandler = new ResponseSentHandler($container);
        $responseSentHandler->add(CacheResponseMiddleware::class);

        $responseSentHandler->responseSent($beforeResponseWithBadCache, $response);

        $beforeHandler = new RequestReceivedHandler($container);
        $beforeHandler->add(CacheResponseMiddleware::class);

        $beforeResponseAfterResponseSentAfterBadCache = $beforeHandler->requestReceived($request);

        // Test that cache got reset successfully
        self::assertInstanceOf(ResponseContract::class, $beforeResponseAfterResponseSentAfterBadCache);

        // Freeze time to a time much later than ttl
        Time::freeze(Time::get() + 1801);

        $beforeHandler = new RequestReceivedHandler($container);
        $beforeHandler->add(CacheResponseMiddleware::class);

        $beforeResponseAfterTtlExpired = $beforeHandler->requestReceived($request);

        // Ensure the initial request doesn't get any cached response
        self::assertInstanceOf(RequestContract::class, $beforeResponseAfterTtlExpired);

        // Unfreeze for future tests
        Time::unfreeze();

        @unlink($this->getCachePathForRequest($request));
    }

    public function testDirectly(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest();
        $response = new EmptyResponse();

        $beforeResponse = $middleware->requestReceived($request, $beforeHandler);

        self::storeResponse($middleware, $request, $response);

        // Ensure the initial request doesn't get any cached response
        self::assertInstanceOf(RequestContract::class, $beforeResponse);

        $beforeHandler = new RequestReceivedHandler();

        $beforeResponseAfterResponseSent = $middleware->requestReceived($request, $beforeHandler);

        // Test that a subsequent request gets a response from cache
        self::assertInstanceOf(ResponseContract::class, $beforeResponseAfterResponseSent);

        // Write a bad cache
        file_put_contents($this->getCachePathForRequest($request), '<?php return new \stdClass();');

        $beforeHandler = new RequestReceivedHandler();

        $beforeResponseWithBadCache = $middleware->requestReceived($request, $beforeHandler);

        // Test that a subsequent request gets a request when the cached response is not valid
        self::assertInstanceOf(RequestContract::class, $beforeResponseWithBadCache);

        self::storeResponse($middleware, $request, $response);

        $beforeResponseAfterResponseSentAfterBadCache = $middleware->requestReceived($request, $beforeHandler);

        // Test that cache got reset successfully
        self::assertInstanceOf(ResponseContract::class, $beforeResponseAfterResponseSentAfterBadCache);

        // Freeze time to a time much later than ttl
        Time::freeze(Time::get() + 1801);

        $beforeResponseAfterTtlExpired = $middleware->requestReceived($request, $beforeHandler);

        // Ensure the initial request doesn't get any cached response
        self::assertInstanceOf(RequestContract::class, $beforeResponseAfterTtlExpired);

        // Unfreeze for future tests
        Time::unfreeze();

        @unlink($this->getCachePathForRequest($request));
    }

    public function testResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/response-test'));
        $response = Response::create('Test content', StatusCode::OK);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(Response::class, $cachedResponse);
        self::assertSame(StatusCode::OK, $cachedResponse->getStatusCode());
        self::assertSame('Test content', (string) $cachedResponse->getBody());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testEmptyResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/empty-response-test'));
        $response = new EmptyResponse();

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(EmptyResponse::class, $cachedResponse);
        self::assertSame(StatusCode::NO_CONTENT, $cachedResponse->getStatusCode());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testHtmlResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $htmlContent = '<html lang="en"><body><h1>Test</h1></body></html>';
        $request     = new ServerRequest(uri: new Uri(path: '/html-response-test'));
        $response    = new HtmlResponse($htmlContent, StatusCode::OK);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(HtmlResponse::class, $cachedResponse);
        self::assertSame(StatusCode::OK, $cachedResponse->getStatusCode());
        self::assertSame($htmlContent, (string) $cachedResponse->getBody());

        @unlink($this->getCachePathForRequest($request));
    }

    /**
     * @throws JsonException
     */
    public function testJsonResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $jsonData = ['key' => 'value', 'nested' => ['foo' => 'bar']];
        $request  = new ServerRequest(uri: new Uri(path: '/json-response-test'));
        $response = new JsonResponse($jsonData, StatusCode::OK);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(JsonResponse::class, $cachedResponse);
        self::assertSame(StatusCode::OK, $cachedResponse->getStatusCode());
        self::assertSame($jsonData, $cachedResponse->getBodyAsJson());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testRedirectResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $redirectUri = new Uri(path: '/redirect-destination');
        $request     = new ServerRequest(uri: new Uri(path: '/redirect-response-test'));
        $response    = new RedirectResponse($redirectUri, StatusCode::FOUND);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RedirectResponse::class, $cachedResponse);
        self::assertSame(StatusCode::FOUND, $cachedResponse->getStatusCode());
        self::assertSame('/redirect-destination', $cachedResponse->getUri()->getPath());
        self::assertSame('/redirect-destination', $cachedResponse->getHeaders()->getHeaderLine(HeaderName::LOCATION));

        @unlink($this->getCachePathForRequest($request));
    }

    public function testTextResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $textContent = 'Plain text content';
        $request     = new ServerRequest(uri: new Uri(path: '/text-response-test'));
        $response    = new TextResponse($textContent, StatusCode::OK);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(TextResponse::class, $cachedResponse);
        self::assertSame(StatusCode::OK, $cachedResponse->getStatusCode());
        self::assertSame($textContent, (string) $cachedResponse->getBody());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testXmlResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $xmlContent = '<?xml version="1.0"?><root><item>Test</item></root>';
        $request    = new ServerRequest(uri: new Uri(path: '/xml-response-test'));
        $response   = new XmlResponse($xmlContent, StatusCode::OK);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(XmlResponse::class, $cachedResponse);
        self::assertSame(StatusCode::OK, $cachedResponse->getStatusCode());
        self::assertSame($xmlContent, (string) $cachedResponse->getBody());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testResponseWithHeaders(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $headers  = HeaderCollection::fromArray([new Header('X-Custom-Header', 'custom-value')]);
        $request  = new ServerRequest(uri: new Uri(path: '/headers-response-test'));
        $response = Response::create('Content with headers', StatusCode::OK, $headers);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(Response::class, $cachedResponse);
        self::assertSame('custom-value', $cachedResponse->getHeaders()->getHeaderLine('X-Custom-Header'));

        @unlink($this->getCachePathForRequest($request));
    }

    public function testServerErrorResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/error-response-test'));
        $response = Response::create('Server Error', StatusCode::INTERNAL_SERVER_ERROR);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        // Server error responses should not be returned from cache
        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testBadGatewayResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/bad-gateway-test'));
        $response = Response::create('Bad Gateway', StatusCode::BAD_GATEWAY);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testServiceUnavailableResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/service-unavailable-test'));
        $response = Response::create('Service Unavailable', StatusCode::SERVICE_UNAVAILABLE);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testGatewayTimeoutResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/gateway-timeout-test'));
        $response = Response::create('Gateway Timeout', StatusCode::GATEWAY_TIMEOUT);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testNotImplementedResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/not-implemented-test'));
        $response = Response::create('Not Implemented', StatusCode::NOT_IMPLEMENTED);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function test2xxResponsesAreCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/created-test'));
        $response = Response::create('Created', StatusCode::CREATED);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        // 2xx responses should be cached
        self::assertInstanceOf(ResponseContract::class, $cachedResponse);
        self::assertSame(StatusCode::CREATED, $cachedResponse->getStatusCode());

        @unlink($this->getCachePathForRequest($request));
    }

    public function test3xxResponsesAreCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();

        $redirectUri = new Uri(path: '/destination');
        $request     = new ServerRequest(uri: new Uri(path: '/redirect-cached-test'));
        $response    = new RedirectResponse($redirectUri, StatusCode::MOVED_PERMANENTLY);

        self::storeResponse($middleware, $request, $response);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        // 3xx responses should be cached
        self::assertInstanceOf(ResponseContract::class, $cachedResponse);
        self::assertSame(StatusCode::MOVED_PERMANENTLY, $cachedResponse->getStatusCode());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testExceptionCausedByCacheFileShouldReturnRequest(): void
    {
        $middleware    = new CacheResponseMiddleware($this->filePath);
        $beforeHandler = new RequestReceivedHandler();

        $request = new ServerRequest();

        // Write a bad cache
        file_put_contents($this->getCachePathForRequest($request), '<?php throw new \Exception();');

        $beforeResponseWithBadCache = $middleware->requestReceived($request, $beforeHandler);

        // Test that a subsequent request gets a request when the cached response is not valid
        self::assertInstanceOf(RequestContract::class, $beforeResponseWithBadCache);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testEmptyCacheFileReturnsRequest(): void
    {
        $middleware    = new CacheResponseMiddleware($this->filePath);
        $beforeHandler = new RequestReceivedHandler();

        $request = new ServerRequest(uri: new Uri(path: '/empty-cache-file'));

        // An empty cache file should be treated as a miss and removed.
        file_put_contents($this->getCachePathForRequest($request), '');

        $result = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $result);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testInvalidJsonStructureReturnsRequest(): void
    {
        $middleware    = new CacheResponseMiddleware($this->filePath);
        $beforeHandler = new RequestReceivedHandler();

        $request = new ServerRequest(uri: new Uri(path: '/invalid-json-structure'));

        // Valid JSON, but missing the required keys — must be rejected and removed.
        file_put_contents($this->getCachePathForRequest($request), '{}');

        $result = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $result);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testCacheWriteFailureIsIgnored(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);

        $request = new ServerRequest(uri: new Uri(path: '/invalid-utf8-body'));
        // An invalid UTF-8 body makes JSON serialization throw; the failure must be swallowed.
        $response = Response::create("\xB1\x31");

        self::storeResponse($middleware, $request, $response);

        // The cache write failed silently — no cache file was created.
        self::assertFalse(is_file($this->getCachePathForRequest($request)));
    }

    public function testTheChainContinuesAfterAServerErrorIsNotCached(): void
    {
        $request = new ServerRequest(uri: new Uri(path: '/chain-after-server-error-test'));

        $this->assertTheNextMiddlewareRuns($request, Response::create('Server Error', StatusCode::INTERNAL_SERVER_ERROR));

        self::assertFalse(is_file($this->getCachePathForRequest($request)));
    }

    public function testTheChainContinuesWhenTheResponseIsAlreadyCached(): void
    {
        $request = new ServerRequest(uri: new Uri(path: '/chain-after-existing-cache-test'));

        file_put_contents($this->getCachePathForRequest($request), 'existing');

        $this->assertTheNextMiddlewareRuns($request, new EmptyResponse());

        self::assertSame('existing', file_get_contents($this->getCachePathForRequest($request)));

        @unlink($this->getCachePathForRequest($request));
    }

    public function testTheChainContinuesAfterTheResponseIsCached(): void
    {
        $request = new ServerRequest(uri: new Uri(path: '/chain-after-new-cache-test'));

        $this->assertTheNextMiddlewareRuns($request, new EmptyResponse());

        self::assertTrue(is_file($this->getCachePathForRequest($request)));

        @unlink($this->getCachePathForRequest($request));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRequestReceivedVectors')]
    public function testRequestReceivedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{request: VectorRequest, cached: VectorEntry|null, debug?: bool} $input */
            $directory = self::createVectorCacheDirectory();

            try {
                self::storeVectorEntry($directory, $input['cached']);

                $result = new CacheResponseMiddleware($directory, $input['debug'] ?? false)
                    ->requestReceived(self::createVectorRequest($input['request']), new RequestReceivedHandler());

                return [
                    ...($result instanceof ResponseContract
                        ? self::projectServedResponse($result)
                        : self::projectPassedOnRequest($result)),
                    'entryExists' => self::getVectorCacheFiles($directory) !== [],
                    'entryAge'    => self::getVectorEntryAge($directory),
                ];
            } finally {
                self::removeVectorCacheDirectory($directory);
            }
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideResponseSentVectors')]
    public function testResponseSentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{request: VectorRequest, readHalf?: bool, changes?: array{scheme?: string, host?: string, port?: int<0, max>, path?: string, query?: string}, cached?: VectorEntry, debug?: bool, status: int, headers?: array<string, string>, body?: string|array{hex: string}} $input */
            $directory  = self::createVectorCacheDirectory();
            $recorder   = new MiddlewareRunRecorderFixture();
            $middleware = new CacheResponseMiddleware($directory, $input['debug'] ?? false);

            try {
                $request = self::getRequestForTheWriteHalf($middleware, $input);

                self::storeVectorEntry($directory, $input['cached'] ?? null);

                $middleware->responseSent(
                    $request,
                    self::createVectorResponse($input),
                    new ResponseSentHandler(self::createVectorMiddlewareContainer($recorder), FirstMiddlewareFixture::class)
                );

                // The read half below removes an entry that it refuses, so this comes first
                $stored = self::getVectorCacheFiles($directory) !== [];
                $served = new CacheResponseMiddleware($directory)
                    ->requestReceived(self::createVectorRequest($input['request']), new RequestReceivedHandler());

                return [
                    'nextRan'   => $recorder->ran !== [],
                    'stored'    => $stored,
                    'entryBody' => $served instanceof ResponseContract ? (string) $served->getBody() : null,
                ];
            } finally {
                self::removeVectorCacheDirectory($directory);
            }
        });
    }

    public function testAReplayedResponseIsNotStoredForThePathThatArrived(): void
    {
        $plain    = new ServerRequest(uri: new Uri(host: 'www.example.com', path: '/replay-test'));
        $tenant   = $plain->withUri($plain->getUri()->withHost(HostPathPrefixMiddlewareFixture::HOST));
        $prefixed = $tenant->withUri($tenant->getUri()->withPath(HostPathPrefixMiddlewareFixture::PREFIX . '/replay-test'));

        $first  = $this->getResponseFromTheWholeRun($tenant);
        $second = $this->getResponseFromTheWholeRun($tenant);

        // The plain host must get its own page, and not the page of the tenant
        self::assertSame('/replay-test', (string) $this->getResponseFromTheWholeRun($plain)->getBody());

        // The second response of the tenant is the one that the cache replays
        self::assertSame('/tenant/replay-test', (string) $second->getBody());
        self::assertFalse($first->getHeaders()->has(HeaderName::AGE));
        self::assertTrue($second->getHeaders()->has(HeaderName::AGE));

        @unlink($this->getCachePathForRequest($prefixed));
        @unlink($this->getCachePathForRequest($plain));
    }

    public function testAReplayedResponseHasTheSecondsSinceItWasStored(): void
    {
        self::assertSame('60', $this->getAgeAfter(60));
    }

    public function testAnEntryIsReplayedUntilItIsOlderThan1800Seconds(): void
    {
        self::assertSame('1800', $this->getAgeAfter(1800));
    }

    public function testAClockThatRunsBehindTheFileGivesAnAgeOfZero(): void
    {
        self::assertSame('0', $this->getAgeAfter(-60));
    }

    public function testAFileThatIsRemovedAfterTheLoadGivesAnAgeOfZero(): void
    {
        $middleware = new RemovedCacheFileMiddlewareFixture($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/removed-file-test'));

        self::storeResponse($middleware, $request, new TextResponse('Stored'));

        $response = $middleware->requestReceived($request, new RequestReceivedHandler());

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame('Stored', (string) $response->getBody());
        self::assertSame('0', $response->getHeaders()->getHeaderLine(HeaderName::AGE));
    }

    public function testAResponseThatSetsACookieIsNotStored(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/cookie-test'));
        $response   = new TextResponse('The page of visitor one')->withCookie(new Cookie('session', 'visitor-one'));

        self::storeResponse($middleware, $request, $response);

        $result = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertNotInstanceOf(ResponseContract::class, $result);
    }

    /**
     * @param list<string> $headers
     */
    #[DataProvider('headersFromPhpProvider')]
    public function testACookieThatPhpSendsKeepsTheResponseOutOfTheCache(array $headers, bool $isStored): void
    {
        $middleware = new HeadersFromPhpCacheMiddlewareFixture($this->filePath, $headers);
        $request    = new ServerRequest(uri: new Uri(path: '/cookie-from-php-test'));
        $path       = $this->getCachePathForRequest($request);

        self::storeResponse($middleware, $request, new TextResponse('A page'));

        $isFile = is_file($path);

        @unlink($path);

        self::assertSame($isStored, $isFile);
    }

    public function testEachValueOfAHeaderIsKept(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/header-values-test'));
        $header     = new Header('Link', '</a.css>; rel=preload', '</b.css>; rel=preload');

        self::storeResponse($middleware, $request, new TextResponse('Linked', headers: new HeaderCollection($header)));

        $response = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame(
            ['</a.css>; rel=preload', '</b.css>; rel=preload'],
            $response->getHeaders()->get('Link')->getValues()
        );
    }

    #[DataProvider('invalidCachedHeaderProvider')]
    public function testAnEntryWithAnInvalidHeaderIsNotReplayed(mixed $header): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/invalid-header-test'));
        $filePath   = $this->getCachePathForRequest($request);

        file_put_contents($filePath, (string) json_encode([
            'class'        => TextResponse::class,
            'statusCode'   => 200,
            'reasonPhrase' => 'OK',
            'headers'      => [$header],
            'body'         => 'Text',
        ]));

        self::assertNotInstanceOf(ResponseContract::class, $middleware->requestReceived($request, new RequestReceivedHandler()));
        self::assertFileDoesNotExist($filePath);
    }

    #[DataProvider('uncacheableRequestProvider')]
    public function testARequestThatIsNotCacheableIsNeitherStoredNorAnswered(ServerRequest $request): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $filePath   = $this->getCachePathForRequest($request);

        self::assertSame($request, self::storeResponse($middleware, $request, new TextResponse('The page of visitor one')));
        self::assertFileDoesNotExist($filePath);

        // An entry with the key of the request answers it neither
        file_put_contents($filePath, self::createEntry('The page of visitor one'));

        $result = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($filePath);

        self::assertSame($request, $result);
    }

    #[DataProvider('uncacheableResponseProvider')]
    public function testAResponseThatIsNotCacheableIsNotStored(ResponseContract $response): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/uncacheable-response-test'));

        self::storeResponse($middleware, $request, $response);

        self::assertFileDoesNotExist($this->getCachePathForRequest($request));
    }

    public function testAResponseWithOtherDirectivesIsStored(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/public-response-test'));
        $header     = new Header('Cache-Control', 'public, max-age=60');

        self::storeResponse($middleware, $request, new TextResponse('Public', headers: new HeaderCollection($header)));

        $response = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $response);
    }

    public function testAnEntryThatTheResponseRuleRefusesIsRemoved(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/refused-entry-test'));
        $filePath   = $this->getCachePathForRequest($request);

        file_put_contents($filePath, self::createEntry('Not found', StatusCode::NOT_FOUND));

        self::assertNotInstanceOf(ResponseContract::class, $middleware->requestReceived($request, new RequestReceivedHandler()));
        self::assertFileDoesNotExist($filePath);
    }

    #[DataProvider('otherKeyProvider')]
    public function testEachPartOfTheKeyHasAnEntryOfItsOwn(Uri $uri, RequestMethod $method): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: self::createKeyUri());

        self::storeResponse($middleware, $request, new TextResponse('The first'));

        $same  = $middleware->requestReceived($request, new RequestReceivedHandler());
        $other = $middleware->requestReceived(new ServerRequest(uri: $uri, method: $method), new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $same);
        self::assertNotInstanceOf(ResponseContract::class, $other);
    }

    public function testARangeOrAConditionalRequestGetsTheWholeStoredResponse(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/whole-response-test'));
        $headers    = new HeaderCollection(new Header('Range', 'bytes=0-1'), new Header('If-None-Match', '"tag"'));

        self::storeResponse($middleware, $request, new TextResponse('The whole text'));

        $response = $middleware->requestReceived($request->withHeaders($headers), new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame('The whole text', (string) $response->getBody());
    }

    public function testTheReadHalfAddsTheKeyAndKeepsTheOtherAttributes(): void
    {
        $request = new ServerRequest(
            uri: self::createKeyUri(),
            attributes: AttributeParamCollection::fromArray(['locale' => 'en'])
        );

        foreach ([false, true] as $debug) {
            $result = new CacheResponseMiddleware($this->filePath, $debug)->requestReceived($request, new RequestReceivedHandler());

            self::assertInstanceOf(ServerRequestContract::class, $result);
            self::assertSame(
                ['locale' => 'en', self::KEY_ATTRIBUTE => "GET\nhttps\nwww.example.com\n/key-test\na=1&b=2"],
                $result->getAttributes()->getAll()
            );
        }
    }

    public function testTheWholeBodyIsStoredAfterItWasRead(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/read-body-test'));
        $response   = new TextResponse('The whole body');

        $response->getBody()->getContents();

        self::storeResponse($middleware, $request, $response);

        $replayed = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $replayed);
        self::assertSame('The whole body', $replayed->getBody()->getContents());
    }

    public function testAResponseWithoutTheKeyOfItsOwnRequestIsNotStored(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $arrived    = new ServerRequest(uri: self::createKeyUri());
        $passedOn   = $middleware->requestReceived($arrived, new RequestReceivedHandler());

        self::assertInstanceOf(ServerRequestContract::class, $passedOn);

        // A later middleware of the stage changed the host
        $changed = $passedOn->withUri(self::createKeyUri()->withHost('tenant.example.com'));

        foreach ([$arrived, $changed] as $request) {
            $middleware->responseSent($request, new TextResponse('Text'), new ResponseSentHandler());

            self::assertFileDoesNotExist($this->getCachePathForRequest($request));
        }
    }

    public function testAFailedWriteReportsNoError(): void
    {
        $directory = $this->filePath . '/no-such-directory';
        $request   = new ServerRequest(uri: new Uri(path: '/failed-write-test'));

        self::storeResponse(new CacheResponseMiddleware($directory), $request, new TextResponse('Text'));

        self::assertDirectoryDoesNotExist($directory);
    }

    public function testAPartialWriteLeavesNoEntry(): void
    {
        $request = new ServerRequest(uri: new Uri(path: '/partial-write-test'));

        self::storeResponse(new PartialWriteCacheMiddlewareFixture($this->filePath), $request, new TextResponse('Text'));

        self::assertSame([], glob($this->getCachePathForRequest($request) . '*'));
    }

    public function testAFailedRenameLeavesNoTemporaryFile(): void
    {
        $request = new ServerRequest(uri: new Uri(path: '/failed-rename-test'));
        $path    = $this->getCachePathForRequest($request);
        // A file cannot replace a directory
        mkdir($path);

        self::storeResponse(new CacheResponseMiddleware($this->filePath), $request, new TextResponse('Text'));

        $files = glob($path . '*');
        rmdir($path);

        self::assertSame([$path], $files);
    }

    public function testAnEntryIsNotVisibleBeforeItsWriteIsComplete(): void
    {
        $middleware = new ObservedWriteCacheMiddlewareFixture($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/observed-write-test'));
        $path       = $this->getCachePathForRequest($request);

        self::storeResponse($middleware, $request, new TextResponse('Text'));

        $files = glob($path . '*');
        @unlink($path);

        self::assertFalse($middleware->isVisibleDuringWrite);
        self::assertSame([$path], $files);
    }

    public function testEachWriteHasATemporaryFileOfItsOwnBesideTheEntry(): void
    {
        $middleware = new ObservedWriteCacheMiddlewareFixture($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/temporary-file-test'));
        $path       = $this->getCachePathForRequest($request);

        self::storeResponse($middleware, $request, new TextResponse('Text'));
        unlink($path);
        self::storeResponse($middleware, $request, new TextResponse('Text'));
        unlink($path);

        [$first, $second] = $middleware->writtenPaths;

        // Two processes can store the same entry at the same time
        self::assertNotSame($first, $second);
        // A rename to another directory can copy the file, and a reader then meets a part of it
        self::assertSame(dirname($path), dirname($first));
        self::assertSame(dirname($path), dirname($second));
    }

    /**
     * Store a response, and get the Age header of the replay after a number of seconds.
     */
    protected function getAgeAfter(int $seconds): string
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/age-test'));

        self::storeResponse($middleware, $request, new TextResponse('Aged'));

        Time::freeze((int) filemtime($this->getCachePathForRequest($request)) + $seconds);

        $response = $middleware->requestReceived($request, new RequestReceivedHandler());

        Time::unfreeze();

        @unlink($this->getCachePathForRequest($request));

        self::assertInstanceOf(ResponseContract::class, $response);

        return $response->getHeaders()->getHeaderLine(HeaderName::AGE);
    }

    /**
     * Handle and terminate a request, where the router answers with the path that it received.
     */
    protected function getResponseFromTheWholeRun(ServerRequestContract $request): ResponseContract
    {
        $container = new Container();
        $container->bind(CacheResponseMiddleware::class, fn () => new CacheResponseMiddleware($this->filePath));
        $container->bind(HostPathPrefixMiddlewareFixture::class, static fn () => new HostPathPrefixMiddlewareFixture());

        $requestReceivedHandler = new RequestReceivedHandler($container);
        $requestReceivedHandler->add(HostPathPrefixMiddlewareFixture::class, CacheResponseMiddleware::class);
        $responseSentHandler = new ResponseSentHandler($container);
        $responseSentHandler->add(CacheResponseMiddleware::class);

        $router = self::createStub(RouterContract::class);
        $router->method('dispatch')->willReturnCallback(
            static fn (ServerRequestContract $request): ResponseContract => new TextResponse($request->getUri()->getPath())
        );

        $handler = new RequestHandler(
            container: $container,
            router: $router,
            requestReceivedHandler: $requestReceivedHandler,
            responseSentHandler: $responseSentHandler,
        );

        $response = $handler->handle($request);
        $handler->terminate($request, $response);

        return $response;
    }

    protected function assertTheNextMiddlewareRuns(ServerRequest $request, ResponseContract $response): void
    {
        $container = new Container();

        $container->bind(CacheResponseMiddleware::class, fn () => new CacheResponseMiddleware($this->filePath));
        $container->bind(ResponseSentMiddlewareFixture::class, static fn () => new ResponseSentMiddlewareFixture());

        $responseSentHandler = new ResponseSentHandler($container);
        $responseSentHandler->add(CacheResponseMiddleware::class);
        $responseSentHandler->add(ResponseSentMiddlewareFixture::class);

        ResponseSentMiddlewareFixture::resetCounter();

        $attributes = $request->getAttributes()->withAdded([self::KEY_ATTRIBUTE => self::getCacheKey($request)]);

        $responseSentHandler->responseSent($request->withAttributes($attributes), $response);

        self::assertSame(1, ResponseSentMiddlewareFixture::getAndResetCounter());
    }

    /**
     * Get the cache path for a request.
     */
    protected function getCachePathForRequest(ServerRequestContract $request): string
    {
        return $this->filePath . '/' . hash('sha256', self::getCacheKey($request));
    }
}
