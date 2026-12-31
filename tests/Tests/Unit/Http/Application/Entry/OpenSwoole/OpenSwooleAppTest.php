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
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole\OpenSwooleAppFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_column;
use function extension_loaded;

/**
 * Test the OpenSwooleApp entry point.
 *
 * OpenSwoole permits a single server per process, so each test runs in an
 * isolated process.
 */
#[RunTestsInSeparateProcesses]
final class OpenSwooleAppTest extends TestCase
{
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
        $swooleRequest->cookie = ['session' => 'abc'];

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

    public function testOnStartDoesNotThrow(): void
    {
        $this->expectNotToPerformAssertions();

        OpenSwooleApp::onStart(OpenSwooleApp::getSwooleServer());
    }
}
