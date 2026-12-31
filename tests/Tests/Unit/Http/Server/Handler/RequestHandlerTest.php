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
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception as MockObjectException;
use Throwable;
use Valkyrja\Container\Manager\Container;
<<<<<<< HEAD
use Valkyrja\Http\Message\Enum\StatusCode;
=======
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
>>>>>>> d58ec9ae5 ([Server] fix(#1373): Give the default router the container of its handler (#1508))
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ThrowableCaughtHandler;
<<<<<<< HEAD
use Valkyrja\Http\Routing\Collection\RouteCollection;
=======
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
>>>>>>> d58ec9ae5 ([Server] fix(#1373): Give the default router the container of its handler (#1508))
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\ThrowableCaughtMiddlewareThrowingFixture;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersWithCleanRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\FastCgiRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\LitespeedRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\SessionCloseRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_get_clean;
use function ob_start;

/**
 * Class RequestHandlerTest.
 */
final class RequestHandlerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHandleVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.handler.request-handler.handle');
    }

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
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHandleVectors')]
    public function testHandleVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{handler: string, path: string, debug?: bool} $input */
            $container  = new Container();
            $collection = new RouteCollection();
            $collection->add(new Route(
                path: '/',
                name: 'route',
                handler: match ($input['handler']) {
                    'ok'              => static fn (): Response => new Response(),
                    'throws'          => static fn (): never => throw new Exception('The handler failed'),
                    'throws-http-418' => static fn (): never => throw new HttpResponseException(StatusCode::I_AM_A_TEAPOT),
                    default           => throw new LogicException("Unknown vector handler {$input['handler']}"),
                },
            ));

            $requestHandler = new RequestHandler(
                container: $container,
                router: new Router(container: $container, matcher: new Matcher(collection: $collection, container: $container)),
                debug: $input['debug'] ?? false,
            );

            $response = $requestHandler->handle(new ServerRequest(uri: UriFactory::fromString($input['path'])));

            return ['status' => $response->getStatusCode()->value];
        });
    }

    /**
     * @throws MockObjectException
     * @throws Throwable
     */
    public function testHandleKeepsTheErrorResponseWhenTheThrowableCaughtMiddlewareThrows(): void
    {
        ThrowableCaughtMiddlewareThrowingFixture::resetCounter();

        $exception = new HttpResponseException(response: new Response());
        $response  = $exception->getResponse();

        $router = self::createStub(Router::class);
        $router
            ->method('dispatch')
            ->willThrowException($exception);

        $container = new Container();
        $container->bindSingleton(ThrowableCaughtMiddlewareThrowingFixture::class, static fn (): ThrowableCaughtMiddlewareThrowingFixture => new ThrowableCaughtMiddlewareThrowingFixture());

        $requestHandler = new RequestHandler(
            container: $container,
            router: $router,
            throwableCaughtHandler: new ThrowableCaughtHandler($container, ThrowableCaughtMiddlewareThrowingFixture::class),
        );

        self::assertSame($response, $requestHandler->handle(new ServerRequest()));
        self::assertSame($response, $container->get(ResponseContract::class));
        self::assertSame(1, ThrowableCaughtMiddlewareThrowingFixture::getAndResetCounter());
    }

    public function testTheDefaultRouterHoldsTheContainerOfTheHandler(): void
    {
        $container = new Container();
        $response  = new Response();
        $received  = null;

        $route = new Route('/', 'name', handler: static function (ContainerContract $container) use (&$received, $response): ResponseContract {
            $received = $container;

            return $response;
        });

        // The default router holds no route, so the handler dispatches one directly.
        $handler = new class($container) extends RequestHandler {
            public function dispatchRoute(ServerRequestContract $request, RouteContract $route): ResponseContract
            {
                return $this->router->dispatchRoute($request, $route);
            }
        };

        self::assertSame($response, $handler->dispatchRoute(new ServerRequest(), $route));
        self::assertSame($container, $received);
    }
}
