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

use Closure;
use Exception;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\MockObject\Exception as MockObjectException;
use RuntimeException;
use Throwable;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Middleware\Handler\SendingResponseHandler;
use Valkyrja\Http\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Routing\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Http\Routing\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Http\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\ThrowableCaughtMiddlewareThrowingFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\StageRequestMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\CloseOutputBuffersWithCleanRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\DeliveryRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\FastCgiRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\LitespeedRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\OutputBuffersRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Server\SessionCloseRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Struct\QueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;
use function count;
use function ob_get_clean;
use function ob_start;
use function preg_match_all;
use function session_start;
use function session_status;

use const PHP_OUTPUT_HANDLER_CLEANABLE;
use const PHP_OUTPUT_HANDLER_FLUSHABLE;
use const PHP_OUTPUT_HANDLER_REMOVABLE;
use const PHP_OUTPUT_HANDLER_STDFLAGS;
use const PHP_SESSION_ACTIVE;
use const PHP_SESSION_NONE;

/**
 * Class RequestHandlerTest.
 */
final class RequestHandlerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{bool}>
     */
    public static function provideFailingSteps(): array
    {
        return [
            'the SendingResponse stage' => [true],
            'the delivery'              => [false],
        ];
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHandleVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.handler.request-handler.handle');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRunVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.handler.request-handler.run');
    }

    /**
     * @return array<string, array{bool, int, list<array{del?: int, flags?: int}>, list<string>}>
     */
    public static function provideOutputBuffers(): array
    {
        $open = ['flags' => PHP_OUTPUT_HANDLER_STDFLAGS];

        return [
            'flush closes each buffer'               => [true, 0, [$open, $open], ['flush', 'flush']],
            'clean closes each buffer'               => [false, 0, [$open, $open], ['clean', 'clean']],
            'flush stops at a buffer that must stay' => [true, 0, [$open, ['flags' => PHP_OUTPUT_HANDLER_FLUSHABLE], $open, $open], ['flush', 'flush']],
            'flush needs a buffer that can flush'    => [true, 0, [['flags' => PHP_OUTPUT_HANDLER_REMOVABLE | PHP_OUTPUT_HANDLER_CLEANABLE]], []],
            'clean needs a buffer that can clean'    => [false, 0, [['flags' => PHP_OUTPUT_HANDLER_REMOVABLE | PHP_OUTPUT_HANDLER_FLUSHABLE]], []],
            'no buffer'                              => [true, 0, [], []],
            'a buffer without flags closes'          => [true, 0, [[]], ['flush']],
            'del closes a buffer that must stay'     => [true, 0, [['del' => 1, 'flags' => 0]], ['flush']],
            'del keeps a buffer that can close'      => [true, 0, [['del' => 0, ...$open]], []],
            'flush stops at the target level'        => [true, 1, [$open, $open, $open], ['flush', 'flush']],
        ];
    }

    /**
     * Get the value of each cookie on the response.
     *
     * @return list<string>
     */
    private static function getCookieValues(ResponseContract $response): array
    {
        preg_match_all('/collected=([^;,]*)/', $response->getHeaders()->getHeaderLine('Set-Cookie'), $matches);

        return $matches[1];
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
    public function testARepeatedFieldOfAStructGivesABadRequestWithoutTheMiddleware(): void
    {
        $request = new ServerRequest(query: new QueryParamCollection(['first' => ['a', 'b']]));

        $router = self::createStub(Router::class);
        $router
            ->method('dispatch')
            ->willReturnCallback(static function (ServerRequestContract $request): ResponseContract {
                QueryRequestStructEnum::getDataFromRequest($request);

                return new Response();
            });

        $response = new RequestHandler(container: new Container(), router: $router)->handle($request);

        self::assertSame(StatusCode::BAD_REQUEST, $response->getStatusCode());
    }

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
                    'throws-http-418' => static fn (): never => throw new HttpResponseException(StatusCode::IM_A_TEAPOT),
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
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRunVectors')]
    public function testRunVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{arrival: string, route: string} $input */
            $stages     = StageRequestMiddlewareFixture::class;
            $middleware = new StageRequestMiddlewareFixture($input['arrival']);
            $container  = new Container();
            $collection = new RouteCollection();

            $container->setSingleton($stages, $middleware);

            if ($input['route'] !== 'missing') {
                $collection->add(new Route(
                    path: '/',
                    name: 'route',
                    handler: match ($input['route']) {
                        'answers' => static fn (): Response => new Response(),
                        'throws'  => static fn (): never => throw new Exception('The handler failed'),
                        default   => throw new LogicException("Unknown vector route {$input['route']}"),
                    },
                ));
            }

            $throwableCaughtHandler = new ThrowableCaughtHandler($container, $stages);
            $sendingResponseHandler = new SendingResponseHandler($container, $stages);
            $responseSentHandler    = new ResponseSentHandler($container, $stages);

            $router = new Router(
                container: $container,
                matcher: new Matcher(collection: $collection, container: $container),
                throwableCaughtHandler: $throwableCaughtHandler,
                routeMatchedHandler: new RouteMatchedHandler($container, $stages),
                routeNotMatchedHandler: new RouteNotMatchedHandler($container, $stages),
                routeDispatchedHandler: new RouteDispatchedHandler($container, $stages),
                sendingResponseHandler: $sendingResponseHandler,
                responseSentHandler: $responseSentHandler,
            );

            $requestHandler = new DeliveryRequestHandlerFixture(
                $container,
                $router,
                new RequestReceivedHandler($container, $stages),
                $throwableCaughtHandler,
                $sendingResponseHandler,
                $responseSentHandler,
            );

            $requestHandler->run(new ServerRequest(uri: UriFactory::fromString('/')));

            return $middleware->received;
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

    /**
     * @throws Throwable
     */
    public function testTheLaterStagesGetTheRequestThatWasDispatched(): void
    {
        $request  = new ServerRequest();
        $replaced = new ServerRequest();
        $seen     = [];

        $handler = $this->handlerThatRecordsTheStages($seen, static fn (): Response => new Response(), $replaced);

        $handler->run($request);

        self::assertSame(['SendingResponse', 'ResponseSent'], array_keys($seen));
        self::assertSame($replaced, $seen['SendingResponse']);
        self::assertSame($replaced, $seen['ResponseSent']);
    }

    /**
     * @throws Throwable
     */
    public function testTheThrowableCaughtStageGetsTheRequestThatWasDispatched(): void
    {
        $request  = new ServerRequest();
        $replaced = new ServerRequest();
        $seen     = [];

        $handler = $this->handlerThatRecordsTheStages($seen, static fn (): Response => throw new Exception('test'), $replaced);

        $handler->run($request);

        self::assertSame(['ThrowableCaught', 'SendingResponse', 'ResponseSent'], array_keys($seen));
        self::assertSame($replaced, $seen['ThrowableCaught']);
        self::assertSame($replaced, $seen['SendingResponse']);
        self::assertSame($replaced, $seen['ResponseSent']);
    }

    /**
     * @throws Throwable
     */
    public function testTheLaterStagesGetTheRequestThatArrivedWhenNothingWasDispatched(): void
    {
        $request = new ServerRequest();
        $seen    = [];

        $handler = $this->handlerThatRecordsTheStages($seen, static fn (): Response => throw new Exception('test'), new Response());

        $handler->run($request);

        self::assertSame(['SendingResponse', 'ResponseSent'], array_keys($seen));
        self::assertSame($request, $seen['SendingResponse']);
        self::assertSame($request, $seen['ResponseSent']);
    }

    public function testTerminateWithoutHandleGetsTheGivenRequest(): void
    {
        $request = new ServerRequest();
        $seen    = [];

        $handler = $this->handlerThatRecordsTheStages($seen, static fn (): Response => new Response(), $request);

        $handler->terminate($request, new Response());

        self::assertSame(['ResponseSent' => $request], $seen);
    }

    /**
     * @param list<array{del?: int, flags?: int}> $buffers  The open buffers, the innermost one last
     * @param list<string>                        $expected How each buffer was closed
     */
    #[DataProvider('provideOutputBuffers')]
    public function testCloseOutputBuffersClosesEachBufferThatCanClose(bool $flush, int $targetLevel, array $buffers, array $expected): void
    {
        $handler = new OutputBuffersRequestHandlerFixture($buffers);

        $handler->close($targetLevel, $flush);

        self::assertSame($expected, $handler->closed);
    }

    /**
     * @throws Throwable
     */
    public function testSendFlushesEachOutputBufferOnAWebServer(): void
    {
        $open    = ['flags' => PHP_OUTPUT_HANDLER_STDFLAGS];
        $handler = new OutputBuffersRequestHandlerFixture([$open, $open]);

        $handler->send(new Response());

        self::assertSame(['flush', 'flush'], $handler->closed);
    }

    /**
     * @throws Throwable
     */
    public function testEachStageFindsItsRequestInTheContainer(): void
    {
        $container = new Container();
        $request   = new ServerRequest();
        $replaced  = new ServerRequest();
        $seen      = [];

        $requestReceived = self::createStub(RequestReceivedHandler::class);
        $requestReceived->method('requestReceived')->willReturnCallback(
            static function () use ($container, $replaced, &$seen): ServerRequestContract {
                $seen[] = $container->getSingleton(ServerRequestContract::class);

                return $replaced;
            }
        );

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback(
            static function () use ($container, &$seen): ResponseContract {
                $seen[] = $container->getSingleton(ServerRequestContract::class);

                return new Response();
            }
        );

        new RequestHandler($container, $router, $requestReceived)->handle($request);

        self::assertCount(2, $seen);
        self::assertSame($request, $seen[0]);
        self::assertSame($replaced, $seen[1]);
    }

    /**
     * @throws Throwable
     */
    public function testRunKeepsTheResponseThatItSendsInTheContainer(): void
    {
        $container = new Container();
        $sent      = new Response();

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturn(new Response());

        $sendingResponse = self::createStub(SendingResponseHandler::class);
        $sendingResponse->method('sendingResponse')->willReturn($sent);

        new RequestHandler($container, $router, sendingResponseHandler: $sendingResponse)->run(new ServerRequest());

        self::assertSame($sent, $container->getSingleton(ResponseContract::class));
    }

    /**
     * @throws Throwable
     */
    public function testRunAddsTheCollectedCookiesAfterTheSendingResponseStage(): void
    {
        $container = new Container();
        $counts    = [];
        $sent      = null;

        $requestReceived = self::createStub(RequestReceivedHandler::class);
        $requestReceived->method('requestReceived')->willReturnCallback(
            static function (ServerRequestContract $request) use ($container): ServerRequestContract {
                $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('collected', 'one'));

                return $request;
            }
        );

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturn(new Response()->withCookie(new Cookie('collected', 'two')));

        $sendingResponse = self::createStub(SendingResponseHandler::class);
        $sendingResponse->method('sendingResponse')->willReturnCallback(
            static function (ServerRequestContract $request, ResponseContract $response) use ($container, &$counts): ResponseContract {
                $counts[] = count(self::getCookieValues($response));
                $counts[] = count($container->getSingleton(ResponseCookieCollectionContract::class)->getAll());

                return $response;
            }
        );

        $responseSent = self::createStub(ResponseSentHandler::class);
        $responseSent->method('responseSent')->willReturnCallback(
            static function (ServerRequestContract $request, ResponseContract $response) use (&$sent): void {
                $sent = $response;
            }
        );

        new RequestHandler($container, $router, $requestReceived, sendingResponseHandler: $sendingResponse, responseSentHandler: $responseSent)
            ->run(new ServerRequest());

        self::assertSame([1, 1], $counts);
        self::assertInstanceOf(ResponseContract::class, $sent);
        self::assertSame($sent, $container->getSingleton(ResponseContract::class));
        // The collected cookie comes last, so a client keeps that one
        self::assertSame(['two', 'one'], self::getCookieValues($sent));
    }

    /**
     * @throws Throwable
     */
    public function testEachRequestGetsAnEmptyCookieCollection(): void
    {
        $container = new Container();
        $router    = self::createStub(Router::class);
        $router->method('dispatch')->willReturn(new Response());

        $handler = new RequestHandler($container, $router);

        $handler->handle(new ServerRequest());
        $first = $container->getSingleton(ResponseCookieCollectionContract::class);
        $first->add(new Cookie('visitor', 'one'));

        $handler->handle(new ServerRequest());
        $second = $container->getSingleton(ResponseCookieCollectionContract::class);

        self::assertNotSame($first, $second);
        self::assertSame([], $second->getAll());
    }

    #[DataProvider('provideFailingSteps')]
    public function testRunTerminatesOnceAfterAFailure(bool $stageFails): void
    {
        $container = new Container();
        $failure   = new RuntimeException('The step failed');
        $sent      = [];
        $caught    = null;

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback(static function () use ($container): ResponseContract {
            $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('collected', 'one'));

            return new Response();
        });

        $sendingResponse = self::createStub(SendingResponseHandler::class);
        $sendingResponse->method('sendingResponse')->willReturnCallback(
            static fn (ServerRequestContract $request, ResponseContract $response): ResponseContract => $stageFails ? throw $failure : $response
        );

        $responseSent = self::createStub(ResponseSentHandler::class);
        $responseSent->method('responseSent')->willReturnCallback(
            static function (ServerRequestContract $request, ResponseContract $response) use (&$sent): void {
                $sent[] = self::getCookieValues($response);
            }
        );

        $handler = new DeliveryRequestHandlerFixture($container, $router, sendingResponseHandler: $sendingResponse, responseSentHandler: $responseSent);

        $handler->failure = $failure;

        try {
            $handler->run(new ServerRequest());
        } catch (RuntimeException $exception) {
            $caught = $exception;
        }

        self::assertSame($failure, $caught);
        self::assertSame([['one']], $sent);
        self::assertSame($stageFails, $handler->sent === null);
    }

    /**
     * @throws Throwable
     */
    public function testRunKeepsTheResponseWhenTheContainerHoldsNoCookieCollection(): void
    {
        $response = new Response();
        $sent     = null;

        $container = self::createStub(ContainerContract::class);
        $container->method('isSingleton')->willReturn(false);

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturn($response);

        $responseSent = self::createStub(ResponseSentHandler::class);
        $responseSent->method('responseSent')->willReturnCallback(
            static function (ServerRequestContract $request, ResponseContract $response) use (&$sent): void {
                $sent = $response;
            }
        );

        new RequestHandler($container, $router, responseSentHandler: $responseSent)->run(new ServerRequest());

        self::assertSame($response, $sent);
    }

    /**
     * @throws Throwable
     */
    public function testAnErrorResponseNamesTheErrorWithoutItsDetails(): void
    {
        $router = self::createStub(Router::class);
        $router->method('dispatch')->willThrowException(new Exception('a secret'));

        $response = new RequestHandler(router: $router)->handle(new ServerRequest());

        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR, $response->getStatusCode());
        self::assertSame('Unknown Server Error Occurred', $response->getBody()->getContents());
    }

    /**
     * @throws Throwable
     */
    public function testAnHttpErrorResponseGivesTheTraceCode(): void
    {
        $exception = new HttpResponseException(StatusCode::IM_A_TEAPOT, 'a secret');

        $router = self::createStub(Router::class);
        $router->method('dispatch')->willThrowException($exception);

        $response = new RequestHandler(router: $router)->handle(new ServerRequest());

        self::assertSame(StatusCode::IM_A_TEAPOT, $response->getStatusCode());
        self::assertSame('Unknown Server Error Occurred - ' . $exception->getTraceCode(), $response->getBody()->getContents());
    }

    #[RunInSeparateProcess]
    public function testSendClosesAnOpenSession(): void
    {
        session_start(['use_cookies' => 0, 'cache_limiter' => '']);

        self::assertSame(PHP_SESSION_ACTIVE, session_status());

        new RequestHandler()->send(new Response());

        self::assertSame(PHP_SESSION_NONE, session_status());
    }

    public function testSendClosesNoSessionWhenNoneStarted(): void
    {
        $handler = new class extends RequestHandler {
            public bool $closed = false;

            #[Override]
            protected function closeSession(): void
            {
                $this->closed = true;
            }
        };

        $handler->send(new Response());

        self::assertFalse($handler->closed);
    }

    /**
     * Get a request handler whose stage handlers record the request that they receive.
     *
     * @param array<string, ServerRequestContract> $seen     The request that each stage received
     * @param Closure():Response                   $dispatch What the router does
     * @param ServerRequest|Response               $received What the RequestReceived stage returns
     */
    private function handlerThatRecordsTheStages(array &$seen, Closure $dispatch, ServerRequest|Response $received): RequestHandler
    {
        $router = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback($dispatch);

        $requestReceived = self::createStub(RequestReceivedHandler::class);
        $requestReceived->method('requestReceived')->willReturn($received);

        $record = static function (string $stage) use (&$seen): Closure {
            return static function (ServerRequestContract $request) use (&$seen, $stage): ResponseContract {
                $seen[$stage] = $request;

                return new Response();
            };
        };

        $throwableCaught = self::createStub(ThrowableCaughtHandler::class);
        $throwableCaught->method('throwableCaught')->willReturnCallback($record('ThrowableCaught'));

        $sendingResponse = self::createStub(SendingResponseHandler::class);
        $sendingResponse->method('sendingResponse')->willReturnCallback($record('SendingResponse'));

        $responseSent = self::createStub(ResponseSentHandlerContract::class);
        $responseSent->method('responseSent')->willReturnCallback(
            static function (ServerRequestContract $request) use (&$seen): void {
                $seen['ResponseSent'] = $request;
            }
        );

        return new RequestHandler(
            router: $router,
            requestReceivedHandler: $requestReceived,
            throwableCaughtHandler: $throwableCaught,
            sendingResponseHandler: $sendingResponse,
            responseSentHandler: $responseSent,
        );
    }
}
