<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use OpenSwoole\Http\Server;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Entry\OpenSwoole\OpenSwooleHttp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\SetCookie;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Response as FrameworkResponse;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Fixtures\Application\Entry\OpenSwoole\OpenSwooleHttpFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_column;
use function extension_loaded;

/**
 * Test the OpenSwooleHttp entry point.
 *
 * OpenSwoole permits a single server per process, so each test runs in an
 * isolated process.
 */
#[RunTestsInSeparateProcesses]
final class OpenSwooleHttpTest extends TestCase
{
    protected function setUp(): void
    {
        if (! extension_loaded('openswoole')) {
            self::markTestSkipped('The openswoole extension is not loaded.');
        }

        OpenSwooleHttpFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        OpenSwooleHttpFixture::$app = $app;
    }

    public function testRunBuildsServerRegistersHandlersAndStarts(): void
    {
        OpenSwooleHttpFixture::run(new HttpConfig());

        self::assertTrue(OpenSwooleHttpFixture::$serverStarted);
    }

    public function testGetSwooleServerReturnsServer(): void
    {
        self::assertInstanceOf(Server::class, OpenSwooleHttp::getSwooleServer());
    }

    public function testGetRequestHandlerConvertsHandlesAndEmits(): void
    {
        OpenSwooleHttpFixture::$frameworkResponse = new TextResponse('Body', StatusCode::ACCEPTED);

        $handler = OpenSwooleHttpFixture::getRequestHandler(OpenSwooleHttpFixture::$app, new ContainerData());

        $handler(new Request(), new Response());

        self::assertSame(1, OpenSwooleHttpFixture::$handleSwooleRequestCallCount);
        self::assertSame(StatusCode::ACCEPTED->value, OpenSwooleHttpFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame('Body', OpenSwooleHttpFixture::$sentBody);
    }

    public function testGetRequestFromSwooleRequestBuildsServerRequest(): void
    {
        OpenSwooleHttpFixture::$rawContent = 'payload';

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
        $swooleRequest->cookie = ['session' => 'abc'];

        $request = OpenSwooleHttpFixture::getRequestFromSwooleRequest($swooleRequest);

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

    public function testEmitSwooleResponseWritesStatusHeadersAndBody(): void
    {
        $response = new TextResponse('Hello Swoole', StatusCode::ACCEPTED);

        OpenSwooleHttpFixture::emitSwooleResponse($response, new Response());

        self::assertSame(StatusCode::ACCEPTED->value, OpenSwooleHttpFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame($response->getReasonPhrase(), OpenSwooleHttpFixture::$sentStatus['reasonPhrase'] ?? null);
        self::assertSame('Hello Swoole', OpenSwooleHttpFixture::$sentBody);
        self::assertNotSame([], OpenSwooleHttpFixture::$sentHeaders);

        $headerNames = array_column(OpenSwooleHttpFixture::$sentHeaders, 'name');

        self::assertContains('Content-Type', $headerNames);
    }

    public function testOnStartDoesNotThrow(): void
    {
        $this->expectNotToPerformAssertions();

        OpenSwooleHttp::onStart(OpenSwooleHttp::getSwooleServer());
    }

    public function testARequestThatIsNotValidGetsA400(): void
    {
        $swooleRequest         = new Request();
        $swooleRequest->header = ['host' => 'a:99999'];

        OpenSwooleHttpFixture::onRequest(OpenSwooleHttpFixture::$app, new ContainerData(), $swooleRequest, new Response());

        self::assertSame(0, OpenSwooleHttpFixture::$handleSwooleRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, OpenSwooleHttpFixture::$sentStatus['statusCode'] ?? null);
        self::assertSame([], OpenSwooleHttpFixture::$sentHeaders);
        self::assertSame('', OpenSwooleHttpFixture::$sentBody);
    }

    public function testAnErrorThatIsNotAboutTheRequestStillShows(): void
    {
        OpenSwooleHttpFixture::$rawContentThrowable = $throwable = new RuntimeException('Failure');

        $this->expectExceptionObject($throwable);

        OpenSwooleHttpFixture::onRequest(OpenSwooleHttpFixture::$app, new ContainerData(), new Request(), new Response());
    }

    public function testEmitSwooleResponseSendsTheWholeBodyAfterAWrite(): void
    {
        $body = new Stream();
        $body->write('test');

        OpenSwooleHttpFixture::emitSwooleResponse(new FrameworkResponse($body), new Response());

        self::assertSame('test', OpenSwooleHttpFixture::$sentBody);
    }

    public function testEmitSwooleResponseSendsTheRestOfABodyThatCannotSeek(): void
    {
        $body = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $body->read(1);

        OpenSwooleHttpFixture::emitSwooleResponse(new FrameworkResponse($body), new Response());

        self::assertSame('est', OpenSwooleHttpFixture::$sentBody);
    }

    public function testEmitSwooleResponseSendsEachCookieOnALineOfItsOwn(): void
    {
        $headers = new HeaderCollection(
            new Header('Vary', 'Accept', 'Origin'),
            new SetCookie(new Cookie('a', '1'), new Cookie('b', '2')),
            new Header('X-Last', 'last'),
        );

        OpenSwooleHttpFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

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
            OpenSwooleHttpFixture::$sentHeaders
        );
    }

    public function testEmitSwooleResponseSendsOneCookieAsOneHeader(): void
    {
        $headers = new HeaderCollection(new SetCookie(new Cookie('a', '1')));

        OpenSwooleHttpFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame(
            [['name' => 'Set-Cookie', 'value' => 'a=1; path=/; httponly; samesite=lax']],
            OpenSwooleHttpFixture::$sentHeaders
        );
    }

    public function testASetCookieHeaderInAnotherCaseIsSplitToo(): void
    {
        $headers = new HeaderCollection(new Header('set-cookie', 'a=1', 'b=2'));

        OpenSwooleHttpFixture::emitSwooleResponse(new TextResponse('body')->withHeaders($headers), new Response());

        self::assertSame([['name' => 'set-cookie', 'value' => ['a=1', 'b=2']]], OpenSwooleHttpFixture::$sentHeaders);
    }
}
