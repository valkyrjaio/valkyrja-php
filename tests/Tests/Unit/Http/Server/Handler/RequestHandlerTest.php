<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Handler;

use Exception;
use PHPUnit\Framework\MockObject\Exception as MockObjectException;
use Throwable;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersWithCleanRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\FastCgiRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\LitespeedRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\SessionCloseRequestHandlerFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_get_clean;
use function ob_start;

/**
 * Class RequestHandlerTest.
 */
final class RequestHandlerTest extends TestCase
{
    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandle(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($response, $handledResponse);
        self::assertSame($response, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleWithBeforeMiddleware(): void
    {
        $response  = new Response();
        $response2 = new Response();
        $request   = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            // Router shouldn't be called since the middleware returns a response
            ->expects($this->never())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $beforeHandler = $this->createMock(RequestReceivedHandler::class);
        $beforeHandler
            ->expects($this->once())
            ->method('requestReceived')
            ->with($request)
            ->willReturn($response2);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            requestReceivedHandler: $beforeHandler,
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($response2, $handledResponse);
        self::assertSame($response2, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleWithBeforeMiddlewareReturningRequest(): void
    {
        $response = new Response();
        $request  = new ServerRequest();
        $request2 = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request2)
            ->willReturn($response);

        $beforeHandler = $this->createMock(RequestReceivedHandler::class);
        $beforeHandler
            ->expects($this->once())
            ->method('requestReceived')
            ->with($request)
            ->willReturn($request2);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            requestReceivedHandler: $beforeHandler,
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($response, $handledResponse);
        self::assertSame($response, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleException(): void
    {
        $response  = new Response();
        $request   = new ServerRequest();
        $exception = new HttpResponseException(response: $response);

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willThrowException($exception);

        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->with($request, $response, $exception)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler,
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($response, $handledResponse);
        self::assertSame($response, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleExceptionWithThrowableCaughtMiddleware(): void
    {
        $response  = new Response();
        $response2 = new Response();
        $request   = new ServerRequest();
        $exception = new HttpResponseException(response: $response);

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willThrowException($exception);

        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandler::class);
        $throwableCaughtHandler
            ->expects($this->once())
            ->method('throwableCaught')
            ->with($request, $response, $exception)
            ->willReturn($response2);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: $throwableCaughtHandler
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($response2, $handledResponse);
        self::assertSame($response2, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleExceptionWithDebugOn(): void
    {
        $response  = new Response();
        $exception = new HttpResponseException(response: $response);

        $this->expectException($exception::class);

        $request = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willThrowException($exception);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            debug: true
        );

        $requestHandler->handle($request);
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleExceptionWithHttpExceptionAndNoResponse(): void
    {
        $request = new ServerRequest();

        $exception = new HttpResponseException(message: 'test');

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willThrowException($exception);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($handledResponse, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleExceptionWithRandomException(): void
    {
        $request = new ServerRequest();

        $exception = new Exception(message: 'test');

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willThrowException($exception);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router
        );

        $handledResponse = $requestHandler->handle($request);

        self::assertSame($handledResponse, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testRun(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
        );

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testClosingSession(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new SessionCloseRequestHandlerFixture(
            container: $container,
            router: $router,
        );

        self::assertFalse($requestHandler->hasSessionBeenClosed());

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertTrue($requestHandler->hasSessionBeenClosed());
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testFinishRequestWithFastCgi(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new FastCgiRequestHandlerFixture(
            container: $container,
            router: $router,
        );

        self::assertFalse($requestHandler->hasRequestBeenFinishedWithFastCgi());

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertTrue($requestHandler->hasRequestBeenFinishedWithFastCgi());
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testFinishRequestWithLitespeed(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new LitespeedRequestHandlerFixture(
            container: $container,
            router: $router,
        );

        self::assertFalse($requestHandler->hasRequestBeenFinishedWithLitespeed());

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertTrue($requestHandler->hasRequestBeenFinishedWithLitespeed());
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testFinishRequestByClosingOutputBuffers(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new CloseOutputBuffersRequestHandlerFixture(
            container: $container,
            router: $router,
        );

        self::assertFalse($requestHandler->hasRequestBeenFinishedByClosingOutputBuffers());

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertTrue($requestHandler->hasRequestBeenFinishedByClosingOutputBuffers());
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testFinishRequestByClosingOutputBuffersWithClean(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $container = new Container();

        $requestHandler = new CloseOutputBuffersWithCleanRequestHandlerFixture(
            container: $container,
            router: $router,
        );

        self::assertFalse($requestHandler->hasRequestBeenFinishedByClosingOutputBuffers());

        $requestHandler->run($request);

        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertTrue($requestHandler->hasRequestBeenFinishedByClosingOutputBuffers());
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleTerminateHandler(): void
    {
        $response = new Response();
        $request  = new ServerRequest();

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($response);

        $responseSentHandler = $this->createMock(ResponseSentHandlerContract::class);
        $responseSentHandler
            ->expects($this->once())
            ->method('responseSent')
            ->with($request, $response);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            responseSentHandler: $responseSentHandler,
        );

        ob_start();
        $requestHandler->run($request);
        ob_get_clean();
    }

    /**
     * @throws MockObjectException
     */
    public function testSendRunsTheSendingResponseStage(): void
    {
        $request = new ServerRequest();

        $handledResponse = $this->createMock(ResponseContract::class);
        $handledResponse
            ->expects($this->never())
            ->method('send');

        $sendingResponse = $this->createMock(ResponseContract::class);
        $sendingResponse
            ->expects($this->once())
            ->method('send');

        $sendingResponseHandler = $this->createMock(SendingResponseHandlerContract::class);
        $sendingResponseHandler
            ->expects($this->once())
            ->method('sendingResponse')
            ->with($request, $handledResponse)
            ->willReturn($sendingResponse);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            sendingResponseHandler: $sendingResponseHandler,
        );

        $sentResponse = $requestHandler->send($request, $handledResponse);

        self::assertSame($sendingResponse, $sentResponse);
        self::assertSame($sendingResponse, $container->get(ResponseContract::class));
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testRunTerminatesWithTheSentResponse(): void
    {
        $request = new ServerRequest();

        $handledResponse = $this->createMock(ResponseContract::class);
        $handledResponse
            ->expects($this->never())
            ->method('send');

        $sendingResponse = $this->createMock(ResponseContract::class);
        $sendingResponse
            ->expects($this->once())
            ->method('send');

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->with($request)
            ->willReturn($handledResponse);

        $sendingResponseHandler = $this->createMock(SendingResponseHandlerContract::class);
        $sendingResponseHandler
            ->expects($this->once())
            ->method('sendingResponse')
            ->with($request, $handledResponse)
            ->willReturn($sendingResponse);

        $responseSentHandler = $this->createMock(ResponseSentHandlerContract::class);
        $responseSentHandler
            ->expects($this->once())
            ->method('responseSent')
            ->with($request, $sendingResponse);

        $container = new Container();

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            sendingResponseHandler: $sendingResponseHandler,
            responseSentHandler: $responseSentHandler,
        );

        $requestHandler->run($request);

        self::assertSame($sendingResponse, $container->get(ResponseContract::class));
    }
}
