<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use Override;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole\OpenSwooleAppSmokeFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function extension_loaded;

/**
 * Test the OpenSwooleApp entry point against a fully booted application.
 */
#[RunTestsInSeparateProcesses]
final class OpenSwooleAppTest extends TestCase
{
    private ApplicationContract $workerApp;

    /**
     * The route handler.
     */
    public static function handleRoute(): TextResponse
    {
        return new TextResponse('Swoole route');
    }

    #[Override]
    protected function setUp(): void
    {
        if (! extension_loaded('openswoole')) {
            self::markTestSkipped('The openswoole extension is not loaded.');
        }

        $this->workerApp = OpenSwooleApp::bootstrap(new HttpConfig(dir: Directory::$basePath));

        $collection = $this->workerApp->getContainer()->getSingleton(RouteCollectionContract::class);

        $collection->add(
            new Route(
                path: '/swoole',
                name: 'swoole',
                handler: [self::class, 'handleRoute']
            )
        );
    }

    public function testHandleSwooleRequestDispatchesAndReturnsResponse(): void
    {
        $request = RequestFactory::fromGlobals(
            server: [
                'REQUEST_URI'    => '/swoole',
                'REQUEST_METHOD' => 'GET',
            ]
        );

<<<<<<< HEAD:tests/Tests/Functional/Http/Application/Entry/OpenSwoole/OpenSwooleAppTest.php
        $response = OpenSwooleApp::handleSwooleRequest($this->workerApp, $data, $request);
=======
        $response = $this->handleRequest($request);
>>>>>>> 3ca966b29 ([Http] fix: Give the later stages the request that was dispatched (#1556)):tests/Tests/Functional/Application/Entry/OpenSwoole/OpenSwooleHttpTest.php

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame('Swoole route', (string) $response->getBody());
    }

    public function testOnRequestConvertsDispatchesAndEmitsRouteResponse(): void
    {
        OpenSwooleAppSmokeFixture::reset();

        $data = $this->workerApp->getContainer()->getData();

        $swooleRequest         = new Request();
        $swooleRequest->server = [
            'request_uri'    => '/swoole',
            'request_method' => 'GET',
        ];

        OpenSwooleAppSmokeFixture::onRequest($this->workerApp, $data, $swooleRequest, new Response());

        self::assertSame(StatusCode::OK->value, OpenSwooleAppSmokeFixture::$sentStatus);
        self::assertSame('Swoole route', OpenSwooleAppSmokeFixture::$sentBody);
    }

    public function testTheLaterStagesGetTheRequestThatWasDispatched(): void
    {
        $request = RequestFactory::fromGlobals(
            server: [
                'REQUEST_URI'    => '/swoole',
                'REQUEST_METHOD' => 'GET',
            ]
        );
        $replaced = clone $request;
        $seen     = [];

        $requestReceived = self::createStub(RequestReceivedHandlerContract::class);
        $requestReceived->method('requestReceived')->willReturn($replaced);

        $sendingResponse = self::createStub(SendingResponseHandlerContract::class);
        $sendingResponse->method('sendingResponse')->willReturnCallback(
            static function (ServerRequestContract $request, ResponseContract $response) use (&$seen): ResponseContract {
                $seen[] = $request;

                return $response;
            }
        );

        $responseSent = self::createStub(ResponseSentHandlerContract::class);
        $responseSent->method('responseSent')->willReturnCallback(
            static function (ServerRequestContract $request) use (&$seen): void {
                $seen[] = $request;
            }
        );

        $container = $this->workerApp->getContainer();
        $container->setSingleton(RequestReceivedHandlerContract::class, $requestReceived);
        $container->setSingleton(SendingResponseHandlerContract::class, $sendingResponse);
        $container->setSingleton(ResponseSentHandlerContract::class, $responseSent);

        $this->handleRequest($request);

        self::assertSame([$replaced, $replaced], $seen);
    }

    private function handleRequest(ServerRequestContract $request): ResponseContract
    {
        return OpenSwooleHttp::handleSwooleRequest($this->workerApp, $this->workerApp->getContainer()->getData(), $request);
    }
}
