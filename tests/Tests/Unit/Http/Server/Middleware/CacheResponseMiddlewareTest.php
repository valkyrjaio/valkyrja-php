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
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;
use Valkyrja\Support\Time\Time;
use Valkyrja\Tests\Fixtures\Http\Middleware\HostPathPrefixMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\RemovedCacheFileMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\FirstMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function glob;
use function is_file;
use function json_encode;
use function md5;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

final class CacheResponseMiddlewareTest extends TestCase
{
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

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
     * Create a server request from the request spec of a vector.
     *
     * @param array{method: string, path: string} $request The request spec
     */
    private static function createVectorRequest(array $request): ServerRequest
    {
        return new ServerRequest(uri: UriFactory::fromString($request['path']), method: RequestMethod::from($request['method']));
    }

    /**
     * Create an empty cache directory for one vector case.
     *
     * @return non-empty-string
     */
    private static function createVectorCacheDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/valkyrja-vector-cache-' . uniqid('', true);

        mkdir($directory);

        return $directory;
    }

    /**
     * Remove the cache directory of one vector case.
     */
    private static function removeVectorCacheDirectory(string $directory): void
    {
        foreach (glob($directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($directory);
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

        $responseSentHandler->responseSent($request, $response);

        // Ensure the initial request doesn't get any cached response
        self::assertInstanceOf(RequestContract::class, $beforeResponse);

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
        self::assertInstanceOf(RequestContract::class, $beforeResponseWithBadCache);

        $responseSentHandler = new ResponseSentHandler($container);
        $responseSentHandler->add(CacheResponseMiddleware::class);

        $responseSentHandler->responseSent($request, $response);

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
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest();
        $response = new EmptyResponse();

        $beforeResponse = $middleware->requestReceived($request, $beforeHandler);

        $middleware->responseSent($request, $response, $responseSentHandler);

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

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/response-test'));
        $response = Response::create('Test content', StatusCode::OK);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/empty-response-test'));
        $response = new EmptyResponse();

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(EmptyResponse::class, $cachedResponse);
        self::assertSame(StatusCode::NO_CONTENT, $cachedResponse->getStatusCode());

        @unlink($this->getCachePathForRequest($request));
    }

    public function testHtmlResponseClassWorks(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $htmlContent = '<html lang="en"><body><h1>Test</h1></body></html>';
        $request     = new ServerRequest(uri: new Uri(path: '/html-response-test'));
        $response    = new HtmlResponse($htmlContent, StatusCode::OK);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $jsonData = ['key' => 'value', 'nested' => ['foo' => 'bar']];
        $request  = new ServerRequest(uri: new Uri(path: '/json-response-test'));
        $response = new JsonResponse($jsonData, StatusCode::OK);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $redirectUri = new Uri(path: '/redirect-destination');
        $request     = new ServerRequest(uri: new Uri(path: '/redirect-response-test'));
        $response    = new RedirectResponse($redirectUri, StatusCode::FOUND);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $textContent = 'Plain text content';
        $request     = new ServerRequest(uri: new Uri(path: '/text-response-test'));
        $response    = new TextResponse($textContent, StatusCode::OK);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $xmlContent = '<?xml version="1.0"?><root><item>Test</item></root>';
        $request    = new ServerRequest(uri: new Uri(path: '/xml-response-test'));
        $response   = new XmlResponse($xmlContent, StatusCode::OK);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $headers  = HeaderCollection::fromArray([new Header('X-Custom-Header', 'custom-value')]);
        $request  = new ServerRequest(uri: new Uri(path: '/headers-response-test'));
        $response = Response::create('Content with headers', StatusCode::OK, $headers);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(Response::class, $cachedResponse);
        self::assertSame('custom-value', $cachedResponse->getHeaders()->getHeaderLine('X-Custom-Header'));

        @unlink($this->getCachePathForRequest($request));
    }

    public function testServerErrorResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/error-response-test'));
        $response = Response::create('Server Error', StatusCode::INTERNAL_SERVER_ERROR);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        // Server error responses should not be returned from cache
        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testBadGatewayResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/bad-gateway-test'));
        $response = Response::create('Bad Gateway', StatusCode::BAD_GATEWAY);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testServiceUnavailableResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/service-unavailable-test'));
        $response = Response::create('Service Unavailable', StatusCode::SERVICE_UNAVAILABLE);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testGatewayTimeoutResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/gateway-timeout-test'));
        $response = Response::create('Gateway Timeout', StatusCode::GATEWAY_TIMEOUT);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function testNotImplementedResponseIsNotCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/not-implemented-test'));
        $response = Response::create('Not Implemented', StatusCode::NOT_IMPLEMENTED);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        self::assertInstanceOf(RequestContract::class, $cachedResponse);

        @unlink($this->getCachePathForRequest($request));
    }

    public function test4xxResponsesAreCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/not-found-test'));
        $response = Response::create('Not Found', StatusCode::NOT_FOUND);

        $middleware->responseSent($request, $response, $responseSentHandler);

        $cachedResponse = $middleware->requestReceived($request, $beforeHandler);

        // 4xx responses should be cached
        self::assertInstanceOf(ResponseContract::class, $cachedResponse);
        self::assertSame(StatusCode::NOT_FOUND, $cachedResponse->getStatusCode());

        @unlink($this->getCachePathForRequest($request));
    }

    public function test2xxResponsesAreCached(): void
    {
        $middleware          = new CacheResponseMiddleware($this->filePath);
        $beforeHandler       = new RequestReceivedHandler();
        $responseSentHandler = new ResponseSentHandler();

        $request  = new ServerRequest(uri: new Uri(path: '/created-test'));
        $response = Response::create('Created', StatusCode::CREATED);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $redirectUri = new Uri(path: '/destination');
        $request     = new ServerRequest(uri: new Uri(path: '/redirect-cached-test'));
        $response    = new RedirectResponse($redirectUri, StatusCode::MOVED_PERMANENTLY);

        $middleware->responseSent($request, $response, $responseSentHandler);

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
        $responseSentHandler = new ResponseSentHandler();

        $request = new ServerRequest(uri: new Uri(path: '/invalid-utf8-body'));
        // An invalid UTF-8 body makes JSON serialization throw; the failure must be swallowed.
        $response = Response::create("\xB1\x31");

        $middleware->responseSent($request, $response, $responseSentHandler);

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
            /** @var array{request: array{method: string, path: string}, cached: array{request: array{method: string, path: string}, status: int}|null, debug?: bool} $input */
            $directory  = self::createVectorCacheDirectory();
            $middleware = new CacheResponseMiddleware($directory, $input['debug'] ?? false);

            try {
                if ($input['cached'] !== null) {
                    $middleware->responseSent(
                        self::createVectorRequest($input['cached']['request']),
                        new Response(statusCode: StatusCode::from($input['cached']['status'])),
                        new ResponseSentHandler()
                    );
                }

                $result = $middleware->requestReceived(self::createVectorRequest($input['request']), new RequestReceivedHandler());
            } finally {
                self::removeVectorCacheDirectory($directory);
            }

            $served = $result instanceof ResponseContract;

            return [
                'served' => $served,
                'status' => $served ? $result->getStatusCode()->value : null,
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideResponseSentVectors')]
    public function testResponseSentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{request: array{method: string, path: string}, status: int} $input */
            $directory = self::createVectorCacheDirectory();
            $recorder  = new MiddlewareRunRecorderFixture();

            try {
                new CacheResponseMiddleware($directory)->responseSent(
                    self::createVectorRequest($input['request']),
                    new Response(statusCode: StatusCode::from($input['status'])),
                    new ResponseSentHandler(self::createVectorMiddlewareContainer($recorder), FirstMiddlewareFixture::class)
                );
            } finally {
                self::removeVectorCacheDirectory($directory);
            }

            return ['nextRan' => $recorder->ran !== []];
        });
    }

    public function testAReplayedResponseIsNotStoredForThePathThatArrived(): void
    {
        $plain    = new ServerRequest(uri: new Uri(host: 'www.example.com', path: '/replay-test'));
        $tenant   = $plain->withUri($plain->getUri()->withHost(HostPathPrefixMiddlewareFixture::HOST));
        $prefixed = new ServerRequest(uri: new Uri(path: HostPathPrefixMiddlewareFixture::PREFIX . '/replay-test'));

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

    public function testAClockThatRunsBehindTheFileGivesAnAgeOfZero(): void
    {
        self::assertSame('0', $this->getAgeAfter(-60));
    }

    public function testAFileThatIsRemovedAfterTheLoadGivesAnAgeOfZero(): void
    {
        $middleware = new RemovedCacheFileMiddlewareFixture($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/removed-file-test'));

        $middleware->responseSent($request, new TextResponse('Stored'), new ResponseSentHandler());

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

        $middleware->responseSent($request, $response, new ResponseSentHandler());

        $result = $middleware->requestReceived($request, new RequestReceivedHandler());

        @unlink($this->getCachePathForRequest($request));

        self::assertSame($request, $result);
    }

    public function testEachValueOfAHeaderIsKept(): void
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/header-values-test'));
        $header     = new Header('Link', '</a.css>; rel=preload', '</b.css>; rel=preload');

        $middleware->responseSent(
            $request,
            new TextResponse('Linked', headers: new HeaderCollection($header)),
            new ResponseSentHandler()
        );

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

        self::assertSame($request, $middleware->requestReceived($request, new RequestReceivedHandler()));
        self::assertFileDoesNotExist($filePath);
    }

    /**
     * Store a response, and get the Age header of the replay after a number of seconds.
     */
    protected function getAgeAfter(int $seconds): string
    {
        $middleware = new CacheResponseMiddleware($this->filePath);
        $request    = new ServerRequest(uri: new Uri(path: '/age-test'));

        $middleware->responseSent($request, new TextResponse('Aged'), new ResponseSentHandler());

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

        $responseSentHandler->responseSent($request, $response);

        self::assertSame(1, ResponseSentMiddlewareFixture::getAndResetCounter());
    }

    /**
     * Get the cache path for a request.
     */
    protected function getCachePathForRequest(ServerRequest $request): string
    {
        return $this->filePath . '/' . md5($request->getUri()->getPath() . $request->getMethod()->value);
    }
}
