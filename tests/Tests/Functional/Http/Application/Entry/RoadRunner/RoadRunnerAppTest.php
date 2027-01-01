<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\RoadRunner;

use Override;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Spiral\RoadRunner\WorkerInterface;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp;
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
<<<<<<< HEAD:tests/Tests/Functional/Http/Application/Entry/RoadRunner/RoadRunnerAppTest.php
use Valkyrja\Tests\Fixtures\Http\Application\Entry\RoadRunner\RoadRunnerAppSmokeFixture;
=======
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Tests\Fixtures\Application\Entry\RoadRunner\RoadRunnerHttpSmokeFixture;
>>>>>>> 3ca966b29 ([Http] fix: Give the later stages the request that was dispatched (#1556)):tests/Tests/Functional/Application/Entry/RoadRunner/RoadRunnerHttpTest.php
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the RoadRunnerApp entry point against a fully booted application.
 */
#[RunTestsInSeparateProcesses]
final class RoadRunnerAppTest extends TestCase
{
    private ApplicationContract $workerApp;

    /**
     * The route handler.
     */
    public static function handleRoute(): TextResponse
    {
        return new TextResponse('RoadRunner route');
    }

    #[Override]
    protected function setUp(): void
    {
        $this->workerApp = RoadRunnerApp::bootstrap(new HttpConfig(dir: Directory::$basePath));

        $collection = $this->workerApp->getContainer()->getSingleton(RouteCollectionContract::class);

        $collection->add(
            new Route(
                path: '/roadrunner',
                name: 'roadrunner',
                handler: [self::class, 'handleRoute']
            )
        );
    }

    public function testHandleRoadRunnerRequestDispatchesAndReturnsResponse(): void
    {
        $request = RequestFactory::fromGlobals(
            server: [
                'REQUEST_URI'    => '/roadrunner',
                'REQUEST_METHOD' => 'GET',
            ]
        );

<<<<<<< HEAD:tests/Tests/Functional/Http/Application/Entry/RoadRunner/RoadRunnerAppTest.php
        $response = RoadRunnerApp::handleRoadRunnerRequest($this->workerApp, $data, $request);
=======
        $response = $this->handleRequest($request);
>>>>>>> 3ca966b29 ([Http] fix: Give the later stages the request that was dispatched (#1556)):tests/Tests/Functional/Application/Entry/RoadRunner/RoadRunnerHttpTest.php

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame('RoadRunner route', (string) $response->getBody());
    }

    public function testRunLoopServesRequestAndRespondsToWorker(): void
    {
        RoadRunnerAppSmokeFixture::reset();

        RoadRunnerAppSmokeFixture::$app      = $this->workerApp;
        RoadRunnerAppSmokeFixture::$worker   = new HttpWorker(self::createStub(WorkerInterface::class));
        RoadRunnerAppSmokeFixture::$requests = [
            new Request(method: 'GET', uri: 'http://localhost/roadrunner'),
            null,
        ];

        RoadRunnerAppSmokeFixture::run(new HttpConfig());

        self::assertSame(StatusCode::OK->value, RoadRunnerAppSmokeFixture::$sentStatus);
        self::assertSame('RoadRunner route', RoadRunnerAppSmokeFixture::$sentBody);
    }

    public function testTheLaterStagesGetTheRequestThatWasDispatched(): void
    {
        $request = RequestFactory::fromGlobals(
            server: [
                'REQUEST_URI'    => '/roadrunner',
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

    public function testTheSendingResponseStageGetsTheRequestThatArrivedWhenTheHandlerBindsNone(): void
    {
        $request  = RequestFactory::fromGlobals(server: ['REQUEST_URI' => '/roadrunner', 'REQUEST_METHOD' => 'GET']);
        $response = new TextResponse('test');

        $handler = self::createStub(RequestHandlerContract::class);
        $handler->method('handle')->willReturn($response);

        $sendingResponse = $this->createMock(SendingResponseHandlerContract::class);
        $sendingResponse
            ->expects($this->once())
            ->method('sendingResponse')
            ->with(self::identicalTo($request), $response)
            ->willReturn($response);

        $container = $this->workerApp->getContainer();
        $container->setSingleton(RequestHandlerContract::class, $handler);
        $container->setSingleton(SendingResponseHandlerContract::class, $sendingResponse);

        self::assertSame($response, $this->handleRequest($request));
    }

    private function handleRequest(ServerRequestContract $request): ResponseContract
    {
        return RoadRunnerHttp::handleRoadRunnerRequest($this->workerApp, $this->workerApp->getContainer()->getData(), $request);
    }
}
