<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use Override;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Entry\OpenSwoole\OpenSwooleHttp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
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
use Valkyrja\Tests\Fixtures\Application\Entry\OpenSwoole\OpenSwooleHttpSmokeFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function extension_loaded;

/**
 * Test the OpenSwooleHttp entry point against a fully booted application.
 */
#[RunTestsInSeparateProcesses]
final class OpenSwooleHttpTest extends TestCase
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

        $this->workerApp = OpenSwooleHttp::bootstrap(new HttpConfig(dir: Directory::$basePath));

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

        $response = $this->handleRequest($request);

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame('Swoole route', (string) $response->getBody());
    }

    public function testOnRequestConvertsDispatchesAndEmitsRouteResponse(): void
    {
        OpenSwooleHttpSmokeFixture::reset();

        $data = $this->workerApp->getContainer()->getData();

        $swooleRequest         = new Request();
        $swooleRequest->server = [
            'request_uri'    => '/swoole',
            'request_method' => 'GET',
        ];

        OpenSwooleHttpSmokeFixture::onRequest($this->workerApp, $data, $swooleRequest, new Response());

        self::assertSame(StatusCode::OK->value, OpenSwooleHttpSmokeFixture::$sentStatus);
        self::assertSame('Swoole route', OpenSwooleHttpSmokeFixture::$sentBody);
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
