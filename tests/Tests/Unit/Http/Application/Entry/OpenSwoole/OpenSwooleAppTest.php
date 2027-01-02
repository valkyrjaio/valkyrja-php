<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use OpenSwoole\Http\Server;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Throwable;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\SetCookie;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response as FrameworkResponse;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole\OpenSwooleAppFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnreadableContentsStreamFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ClosureMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\SendingResponseMiddlewareChangedFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_column;
use function array_keys;
use function extension_loaded;
use function file_get_contents;
use function ini_set;
use function preg_match_all;
use function substr_count;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Test the OpenSwooleApp entry point.
 *
 * OpenSwoole permits a single server per process, so each test runs in an
 * isolated process.
 */
#[RunTestsInSeparateProcesses]
final class OpenSwooleAppTest extends TestCase
{
    /**
     * @return array<string, array{bool}>
     */
    public static function provideSendingStages(): array
    {
        return [
            'a stage that passes' => [false],
            'a stage that fails'  => [true],
        ];
    }

    protected function setUp(): void
    {
        if (! extension_loaded('openswoole')) {
            self::markTestSkipped('The openswoole extension is not loaded.');
        }

        OpenSwooleAppFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        OpenSwooleAppFixture::$app = $app;
    }

    public function testRunBuildsServerRegistersHandlersAndStarts(): void
    {
        OpenSwooleAppFixture::run(new HttpConfig());

        self::assertTrue(OpenSwooleAppFixture::$serverStarted);
    }

    public function testGetSwooleServerReturnsServer(): void
    {
        self::assertInstanceOf(Server::class, OpenSwooleApp::getSwooleServer());
    }

    public function testGetRequestHandlerConvertsHandlesAndEmits(): void
    {
        OpenSwooleAppFixture::$frameworkResponse = new TextResponse('Body', StatusCode::ACCEPTED);

        $handler = OpenSwooleAppFixture::getRequestHandler(OpenSwooleAppFixture::$app, new ContainerData());

        $handler(new Request(), new Response());

        self::assertSame(1, OpenSwooleAppFixture::$handleSwooleRequestCallCount);
        self::assertSame(StatusCode::ACCEPTED->value, OpenSwooleAppFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame('Body', OpenSwooleAppFixture::$sentBody);
    }

    public function testGetRequestFromSwooleRequestBuildsServerRequest(): void
    {
        OpenSwooleAppFixture::$rawContent = 'payload';

        $swooleRequest         = new Request();
        $swooleRequest->server = [
            'request_method'  => 'POST',
            'request_uri'     => '/users',
            'query_string'    => 'page=2&page=3&a.b=c',
            'server_protocol' => 'HTTP/1.1',
        ];
        $swooleRequest->header = [
            'host'           => 'example.com',
            'content-type'   => 'application/json',
            'content-length' => '7',
            'x-custom'       => 'val',
            'cookie'         => 'session=abc; session=def',
        ];
        $swooleRequest->get    = ['page' => '2'];
        $swooleRequest->post   = ['name' => 'Jane'];

        $request = OpenSwooleAppFixture::getRequestFromSwooleRequest($swooleRequest);

        self::assertInstanceOf(ServerRequestContract::class, $request);
        self::assertSame('payload', (string) $request->getBody());
        self::assertSame(RequestMethod::POST, $request->getMethod());
        self::assertSame('/users', $request->getUri()->getPath());
        self::assertSame('application/json', $request->getHeaders()->getHeaderLine('content-type'));
        self::assertSame('val', $request->getHeaders()->getHeaderLine('x-custom'));
        self::assertSame('example.com', $request->getHeaders()->getHeaderLine('host'));
        // The query comes from the raw query string, and the cookies from the raw Cookie header.
        self::assertSame(['page' => ['2', '3'], 'a.b' => ['c']], $request->getQueryParams()->getAll());
        self::assertSame(['session' => ['abc', 'def']], $request->getCookieParams()->getAll());
        self::assertSame(['name' => ['Jane']], $request->getParsedBody()->getAll());
    }

    public function testGetRequestFromSwooleRequestReadsTheParsedCookiesWithoutTheHeader(): void
    {
        $swooleRequest         = new Request();
        $swooleRequest->cookie = ['session' => 'a b+c;d=%"', 'a.b' => 'e', '7' => ''];

        $request = OpenSwooleAppFixture::getRequestFromSwooleRequest($swooleRequest);

        self::assertSame(['session' => ['a b+c;d=%"'], 'a.b' => ['e'], 7 => ['']], $request->getCookieParams()->getAll());
    }

    public function testGetRequestFromSwooleRequestPrefersTheCookieHeader(): void
    {
        $swooleRequest         = new Request();
        $swooleRequest->header = ['cookie' => 'session=one; session=two'];
        $swooleRequest->cookie = ['session' => 'two'];

        $request = OpenSwooleAppFixture::getRequestFromSwooleRequest($swooleRequest);

        self::assertSame(['session' => ['one', 'two']], $request->getCookieParams()->getAll());
    }

    public function testEmitSwooleResponseWritesStatusHeadersAndBody(): void
    {
        $response = new TextResponse('Hello Swoole', StatusCode::ACCEPTED);

        OpenSwooleAppFixture::emitSwooleResponse($response, new Response());

        self::assertSame(StatusCode::ACCEPTED->value, OpenSwooleAppFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame($response->getReasonPhrase(), OpenSwooleAppFixture::$sentStatus['reasonPhrase'] ?? null);
        self::assertSame('Hello Swoole', OpenSwooleAppFixture::$sentBody);
        self::assertNotSame([], OpenSwooleAppFixture::$sentHeaders);

        $headerNames = array_column(OpenSwooleAppFixture::$sentHeaders, 'name');

        self::assertContains('Content-Type', $headerNames);
    }

    public function testEmitSwooleResponseSendsEachCookieOnALineOfItsOwn(): void
    {
        $headers = new HeaderCollection(
            new Header('Vary', 'Accept', 'Origin'),
            new SetCookie(new Cookie('a', '1'), new Cookie('b', '2')),
            new Header('X-Last', 'last'),
        );

        OpenSwooleAppFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame(
            [
                ['name' => 'Vary', 'value' => 'Accept, Origin'],
                [
                    'name'  => 'Set-Cookie',
                    'value' => [
                        'a=1; path=/; httponly; samesite=lax',
                        'b=2; path=/; httponly; samesite=lax',
                    ],
                ],
                ['name' => 'X-Last', 'value' => 'last'],
            ],
            OpenSwooleAppFixture::$sentHeaders
        );
    }

    public function testEmitSwooleResponseSendsOneCookieAsOneHeader(): void
    {
        $headers = new HeaderCollection(new SetCookie(new Cookie('a', '1')));

        OpenSwooleAppFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame(
            [['name' => 'Set-Cookie', 'value' => 'a=1; path=/; httponly; samesite=lax']],
            OpenSwooleAppFixture::$sentHeaders
        );
    }

    public function testASetCookieHeaderInAnotherCaseIsSplitToo(): void
    {
        $headers = new HeaderCollection(new Header('set-cookie', 'a=1', 'b=2'));

        OpenSwooleAppFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame([['name' => 'set-cookie', 'value' => ['a=1', 'b=2']]], OpenSwooleAppFixture::$sentHeaders);
    }

    public function testOnlyACookieHeaderIsSplit(): void
    {
        $headers = new HeaderCollection(
            new Header('Cache-Control', 'no-store', 'private', 'max-age=0'),
            new Header('Last-Modified', 'Fri, 01 Jan 2027 00:00:00 GMT'),
            new Header('X-Empty'),
            new Header('Set-Cookie'),
        );

        OpenSwooleAppFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame(
            [
                ['name' => 'Cache-Control', 'value' => 'no-store, private, max-age=0'],
                ['name' => 'Last-Modified', 'value' => 'Fri, 01 Jan 2027 00:00:00 GMT'],
                ['name' => 'X-Empty', 'value' => ''],
                ['name' => 'Set-Cookie', 'value' => ''],
            ],
            OpenSwooleAppFixture::$sentHeaders
        );
    }

    public function testASubclassCanOverrideTheEmitOfOneHeader(): void
    {
        OpenSwooleAppFixture::$skippedHeader = 'X-First';

        $headers = new HeaderCollection(new Header('X-First', '1'), new Header('X-Second', '2'));

        OpenSwooleAppFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame([['name' => 'X-Second', 'value' => '2']], OpenSwooleAppFixture::$sentHeaders);
    }

    public function testOnStartDoesNotThrow(): void
    {
        $this->expectNotToPerformAssertions();

        OpenSwooleApp::onStart(OpenSwooleApp::getSwooleServer());
    }

    /**
     * @throws Throwable
     */
    public function testEachResponseHoldsTheCookiesThatItsRequestCollected(): void
    {
        $app       = OpenSwooleApp::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $container = $app->getContainer();
        $visitor   = 0;

        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container) use (&$visitor): ResponseContract {
                $visitor++;
                $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('visitor', "$visitor"));

                return new FrameworkResponse();
            },
        ));

        $data = $container->getData();

        foreach (['1', '2'] as $expected) {
            $response = OpenSwooleApp::handleSwooleRequest($app, $data, new ServerRequest());

            self::assertSame(1, preg_match_all('/visitor=(\d)/', $response->getHeaders()->getHeaderLine('Set-Cookie'), $matches));
            self::assertSame([$expected], $matches[1]);
        }

        self::assertFalse($container->isSingleton(ResponseCookieCollectionContract::class));
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideSendingStages')]
    public function testTheLastStageGetsTheCollectedCookies(bool $fails): void
    {
        $app       = OpenSwooleApp::bootstrap(new HttpConfig(
            dir: Directory::$basePath,
            sendingResponseMiddleware: [ClosureMiddlewareFixture::class],
            responseSentMiddleware: [ClosureMiddlewareFixture::class],
        ));
        $container = $app->getContainer();
        $last      = null;
        $failure   = new RuntimeException('The stage failed');

        $container->setSingleton(ClosureMiddlewareFixture::class, new ClosureMiddlewareFixture(
            received: static fn (): null => null,
            sending: static fn (): null => $fails ? throw $failure : null,
            sent: static function (ResponseContract $response) use (&$last): void {
                $last = $response;
            },
        ));
        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container): ResponseContract {
                $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('visitor', '1'));

                return new FrameworkResponse();
            },
        ));

        $caught = null;

        try {
            OpenSwooleApp::handleSwooleRequest($app, $container->getData(), new ServerRequest());
        } catch (RuntimeException $exception) {
            $caught = $exception;
        }

        self::assertSame($fails ? $failure : null, $caught);
        self::assertInstanceOf(ResponseContract::class, $last);
        self::assertSame(1, preg_match_all('/visitor=1/', $last->getHeaders()->getHeaderLine('Set-Cookie')));
    }

    /**
     * @throws Throwable
     */
    public function testAHandlerWithoutACookieCollectionKeepsItsResponse(): void
    {
        $response = new FrameworkResponse();
        $handler  = self::createStub(RequestHandlerContract::class);
        $handler->method('handle')->willReturn($response);

        $app       = OpenSwooleApp::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $container = $app->getContainer();
        $container->setSingleton(RequestHandlerContract::class, $handler);

        self::assertSame($response, OpenSwooleApp::handleSwooleRequest($app, $container->getData(), new ServerRequest()));
    }

    /**
     * @throws Throwable
     */
    public function testHandleSwooleRequestGivesEachRequestItsOwnContainer(): void
    {
        $app = OpenSwooleApp::bootstrap(new HttpConfig(
            dir: Directory::$basePath,
            sendingResponseMiddleware: [SendingResponseMiddlewareChangedFixture::class],
            responseSentMiddleware: [ResponseSentMiddlewareFixture::class],
        ));
        $container = $app->getContainer();
        $container->bind(SendingResponseMiddlewareChangedFixture::class, static fn (): SendingResponseMiddlewareChangedFixture => new SendingResponseMiddlewareChangedFixture());
        $container->bind(ResponseSentMiddlewareFixture::class, static fn (): ResponseSentMiddlewareFixture => new ResponseSentMiddlewareFixture());
        ResponseSentMiddlewareFixture::resetCounter();

        $children = [];
        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container) use (&$children): ResponseContract {
                $children[] = $container;

                return new FrameworkResponse();
            },
        ));

        $data = $container->getData();

        OpenSwooleApp::handleSwooleRequest($app, $data, new ServerRequest());
        $response = OpenSwooleApp::handleSwooleRequest($app, $data, new ServerRequest());

        self::assertCount(2, $children);
        self::assertNotSame($children[0], $children[1]);

        $child = $children[1];

        self::assertNotSame($container, $child);
        self::assertSame($child, $child->getSingleton(ContainerContract::class));
        self::assertNotSame($app, $child->getSingleton(ApplicationContract::class));
        // The SendingResponse stage replaced the response of the route
        self::assertSame($response, $child->getSingleton(ResponseContract::class));
        self::assertSame(2, ResponseSentMiddlewareFixture::getAndResetCounter());
    }

    public function testRunStartsTheServerWithARequestHandler(): void
    {
        OpenSwooleAppFixture::run(new HttpConfig());

        self::assertNotNull(OpenSwooleAppFixture::$server);
        self::assertSame('127.0.0.1', OpenSwooleAppFixture::$server->host);
        self::assertSame(9501, OpenSwooleAppFixture::$server->port);
        self::assertIsCallable(OpenSwooleAppFixture::$server->getCallback('request'));
        self::assertFalse(OpenSwooleAppFixture::$server->setting['http_parse_cookie'] ?? null);
    }

    public function testTheServerCallsTheStartHandlerOfTheEntry(): void
    {
        $callbacks = [];

        $server = self::createStub(Server::class);
        $server->method('on')->willReturnCallback(
            static function (string $event, callable $callback) use (&$callbacks): bool {
                $callbacks[$event] = $callback;

                return true;
            }
        );

        OpenSwooleAppFixture::registerHandlers($server, self::createStub(ApplicationContract::class), new ContainerData());

        self::assertSame([OpenSwooleAppFixture::class, 'onStart'], $callbacks['start'] ?? null);
    }

    public function testTheRequestHoldsTheFilesTheHeadersAndTheBody(): void
    {
        OpenSwooleAppFixture::$rawContent = 'payload';

        $swooleRequest         = new Request();
        $swooleRequest->header = ['x-custom' => 'val'];
        $swooleRequest->files  = [
            'avatar' => ['name' => 'a.png', 'type' => 'image/png', 'tmp_name' => '/tmp/a', 'error' => 0, 'size' => 3],
        ];

        $request = OpenSwooleAppFixture::getRequestFromSwooleRequest($swooleRequest);

        self::assertSame(['avatar'], array_keys($request->getUploadedFiles()->getAll()));
        self::assertSame('val', $request->getServerParams()->get('HTTP_X_CUSTOM'));
        self::assertSame('payload', $request->getBody()->getContents());
    }

    public function testEmitSwooleResponseSendsTheWholeBody(): void
    {
        $response = new TextResponse('Hello Swoole');

        // Middleware can read the body before the send
        $response->getBody()->getContents();

        OpenSwooleAppFixture::emitSwooleResponse($response, new Response());

        self::assertSame('Hello Swoole', OpenSwooleAppFixture::$sentBody);
    }

    public function testARequestThatIsNotValidGetsA400(): void
    {
        $swooleRequest         = new Request();
        $swooleRequest->header = ['host' => 'a:99999'];

        OpenSwooleAppFixture::onRequest(OpenSwooleAppFixture::$app, new ContainerData(), $swooleRequest, new Response());

        self::assertSame(0, OpenSwooleAppFixture::$handleSwooleRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, OpenSwooleAppFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame([], OpenSwooleAppFixture::$sentHeaders);
        self::assertSame('', OpenSwooleAppFixture::$sentBody);
    }

    public function testAnErrorIsLoggedAndGetsA500(): void
    {
        OpenSwooleAppFixture::$rawContentThrowable = new RuntimeException('Failure');

        $log = $this->getErrorLogOfARequest();

        self::assertSame(1, substr_count($log, 'RuntimeException: Failure'));
        self::assertSame(['statusCode' => 500, 'reasonPhrase' => 'Internal Server Error'], OpenSwooleAppFixture::$sentStatus);
        self::assertSame([], OpenSwooleAppFixture::$sentHeaders);
        self::assertSame('', OpenSwooleAppFixture::$sentBody);
    }

    public function testAnErrorInTheDeliveryDiscardsTheHeadersOfTheResponse(): void
    {
        OpenSwooleAppFixture::$frameworkResponse = new FrameworkResponse(
            body: new UnreadableContentsStreamFixture(),
            headers: new HeaderCollection(new Header('X-Page', 'one'))
        );

        $log = $this->getErrorLogOfARequest();

        self::assertSame(1, substr_count($log, 'RuntimeException: Read failure.'));
        self::assertSame(500, OpenSwooleAppFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame([], OpenSwooleAppFixture::$sentHeaders);
        self::assertSame('', OpenSwooleAppFixture::$sentBody);
    }

    public function testAnErrorRemovesTheHeadersAndTheCookiesThatOpenSwooleHolds(): void
    {
        OpenSwooleAppFixture::$rawContentThrowable = new RuntimeException('Failure');

        $response         = new Response();
        $response->header = ['X-Page' => 'one', 'X-User' => 'one'];
        $response->cookie = ['user=one', 'theme=dark'];

        $this->getErrorLogOfARequest($response);

        self::assertSame([], $response->header);
        self::assertSame([], $response->cookie);
    }

    public function testAnErrorAfterTheResponseEndedIsOnlyLogged(): void
    {
        OpenSwooleAppFixture::$rawContentThrowable = new RuntimeException('Failure');
        OpenSwooleAppFixture::$responseEnded       = true;

        $log = $this->getErrorLogOfARequest();

        self::assertSame(1, substr_count($log, 'RuntimeException: Failure'));
        self::assertNull(OpenSwooleAppFixture::$sentStatus);
        self::assertNull(OpenSwooleAppFixture::$sentBody);
    }

    public function testAnErrorIsLoggedWhenTheAnswerFailsToo(): void
    {
        OpenSwooleAppFixture::$rawContentThrowable = new RuntimeException('Failure');
        OpenSwooleAppFixture::$statusThrowable     = new RuntimeException('Status failure');

        $file     = (string) tempnam(sys_get_temp_dir(), 'openswoole');
        $previous = (string) ini_set('error_log', $file);

        try {
            OpenSwooleAppFixture::onRequest(OpenSwooleAppFixture::$app, new ContainerData(), new Request(), new Response());

            self::fail('The failure of the answer did not show');
        } catch (RuntimeException $exception) {
            self::assertSame('Status failure', $exception->getMessage());
            self::assertStringContainsString('RuntimeException: Failure', (string) file_get_contents($file));
        } finally {
            ini_set('error_log', $previous);
            unlink($file);
        }
    }

    public function testEmitSwooleResponseSendsTheWholeBodyAfterAWrite(): void
    {
        $body = new Stream();
        $body->write('test');

        OpenSwooleAppFixture::emitSwooleResponse(new FrameworkResponse($body), new Response());

        self::assertSame('test', OpenSwooleAppFixture::$sentBody);
    }

    public function testEmitSwooleResponseSendsTheRestOfABodyThatCannotSeek(): void
    {
        $body = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $body->read(1);

        OpenSwooleAppFixture::emitSwooleResponse(new FrameworkResponse($body), new Response());

        self::assertSame('est', OpenSwooleAppFixture::$sentBody);
    }

    /**
     * Handle one request, and get what the entry wrote to the error log of PHP.
     */
    private function getErrorLogOfARequest(Response $response = new Response()): string
    {
        $file     = (string) tempnam(sys_get_temp_dir(), 'openswoole');
        $previous = (string) ini_set('error_log', $file);

        try {
            OpenSwooleAppFixture::onRequest(OpenSwooleAppFixture::$app, new ContainerData(), new Request(), $response);

            return (string) file_get_contents($file);
        } finally {
            ini_set('error_log', $previous);
            unlink($file);
        }
    }
}
