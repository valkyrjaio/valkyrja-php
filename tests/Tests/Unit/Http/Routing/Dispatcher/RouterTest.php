<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Dispatcher;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Http\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Http\Routing\Processor\Processor;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\SendingResponseMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ThrowableCaughtMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteDispatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteMatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteNotMatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Vector\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Router service.
 */
final class RouterTest extends TestCase
{
    use VectorTrait;

    public static function dispatch(): ResponseContract
    {
        return new Response(statusCode: StatusCode::IM_A_TEAPOT);
    }

    public static function invalidDispatch(): string
    {
        return 'invalid';
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.dispatcher.router.dispatch');
    }

    /**
     * A container that binds each middleware fixture, the same way an application binds its own.
     */
    private static function containerWithMiddleware(): Container
    {
        $container = new Container();

        $container->bindSingleton(RouteMatchedMiddlewareChangedFixture::class, static fn (): RouteMatchedMiddlewareChangedFixture => new RouteMatchedMiddlewareChangedFixture());
        $container->bindSingleton(RouteNotMatchedMiddlewareChangedFixture::class, static fn (): RouteNotMatchedMiddlewareChangedFixture => new RouteNotMatchedMiddlewareChangedFixture());

        return $container;
    }

    public function testNotFound(): void
    {
        $router  = new Router();
        $request = new ServerRequest(
            uri: UriFactory::fromString('/non-existing-route'),
            method: RequestMethod::GET
        );

        $response = $router->dispatch(request: $request);

        self::assertSame(StatusCode::NOT_FOUND, $response->getStatusCode());
        self::assertFalse($response->getHeaders()->has(HeaderName::ALLOW));
    }

    #[TestWith(['/users/{id}', RequestMethod::GET])]
    #[TestWith(['/users/%7Bid%7D', RequestMethod::GET])]
    #[TestWith(['/users/{id}', RequestMethod::POST])]
    public function testTheDeclaredPathOfADynamicRouteIsNotFound(string $path, RequestMethod $requestMethod): void
    {
        $collection = new RouteCollection();
        $collection->add(new Processor()->route(new DynamicRoute(
            path: '/users/{id}',
            name: 'dynamic',
            regex: '',
            parameters: [new Parameter(name: 'id', regex: Regex::NUM)],
            handler: static fn (): ResponseContract => self::dispatch(),
        )));

        $router = new Router(matcher: new Matcher(collection: $collection, container: new Container()));

        $response = $router->dispatch(request: new ServerRequest(
            uri: UriFactory::fromString($path),
            method: $requestMethod
        ));

        self::assertSame(StatusCode::NOT_FOUND, $response->getStatusCode());
        self::assertFalse($response->getHeaders()->has(HeaderName::ALLOW));
    }

    public function testNotFoundWithRouteNotMatchedMiddleware(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();

        $routeNotMatchedHandler = new RouteNotMatchedHandler(self::containerWithMiddleware());
        $routeNotMatchedHandler->add(RouteNotMatchedMiddlewareChangedFixture::class);

        $router  = new Router(routeNotMatchedHandler: $routeNotMatchedHandler);
        $request = new ServerRequest(
            uri: UriFactory::fromString('/non-existing-route'),
            method: RequestMethod::GET
        );

        $router->dispatch(request: $request);

        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getAndResetCounter());
    }

    public function testMethodNotAllowed(): void
    {
        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(matcher: $matcher);
        $request    = new ServerRequest(
            uri: UriFactory::fromString('/'),
            method: RequestMethod::POST
        );

        $route = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $collection->add($route);

        $response = $router->dispatch(request: $request);

        self::assertSame(StatusCode::METHOD_NOT_ALLOWED, $response->getStatusCode());
        self::assertSame('GET, HEAD', $response->getHeaders()->getHeaderLine(HeaderName::ALLOW));
    }

    public function testMethodNotAllowedAllowHeaderListsEveryMatchingMethod(): void
    {
        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(matcher: $matcher);
        $request    = new ServerRequest(
            uri: UriFactory::fromString('/users/5'),
            method: RequestMethod::POST
        );

        $collection->add(new Route(
            path: '/users/5',
            name: 'static',
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::PATCH],
        ));
        $collection->add(new Processor()->route(new DynamicRoute(
            path: '/users/{id}',
            name: 'dynamic',
            regex: '',
            parameters: [new Parameter(name: 'id', regex: Regex::NUM)],
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::DELETE, RequestMethod::GET],
        )));

        $response = $router->dispatch(request: $request);

        self::assertSame(StatusCode::METHOD_NOT_ALLOWED, $response->getStatusCode());
        self::assertSame('GET, DELETE, PATCH', $response->getHeaders()->getHeaderLine(HeaderName::ALLOW));
    }

    public function testMethodNotAllowedRouteNotMatchedMiddleware(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();

        $routeNotMatchedHandler = new RouteNotMatchedHandler(self::containerWithMiddleware());
        $routeNotMatchedHandler->add(RouteNotMatchedMiddlewareChangedFixture::class);

        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(matcher: $matcher, routeNotMatchedHandler: $routeNotMatchedHandler);
        $request    = new ServerRequest(
            uri: UriFactory::fromString('/'),
            method: RequestMethod::POST
        );

        $route = new Route(
            path: '/',
            name: 'route',
            handler: [self::class, 'dispatch'],
        );
        $collection->add($route);

        $router->dispatch(request: $request);

        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getAndResetCounter());
    }

    public function testResponseAfterRouteMatchedMiddleware(): void
    {
        RouteMatchedMiddlewareChangedFixture::resetCounter();

        $routeNotMatchedHandler = new RouteMatchedHandler(self::containerWithMiddleware());
        $routeNotMatchedHandler->add(RouteMatchedMiddlewareChangedFixture::class);

        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(matcher: $matcher, routeMatchedHandler: $routeNotMatchedHandler);
        $request    = new ServerRequest(
            uri: UriFactory::fromString('/'),
            method: RequestMethod::GET
        );

        $route = new Route(
            path: '/',
            name: 'route',
            handler: [self::class, 'dispatch'],
        );
        $collection->add($route);

        $router->dispatch(request: $request);

        self::assertSame(1, RouteMatchedMiddlewareChangedFixture::getAndResetCounter());
    }

    public function testResponseAfterRouteMatchedMiddlewareFromRoute(): void
    {
        RouteMatchedMiddlewareChangedFixture::resetCounter();

        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(
            routeMatchedHandler: new RouteMatchedHandler(self::containerWithMiddleware()),
            matcher: $matcher
        );
        $request = new ServerRequest(
            uri: UriFactory::fromString('/'),
            method: RequestMethod::GET
        );

        $route = new Route(
            path: '/',
            name: 'route',
            handler: [self::class, 'dispatch'],
            routeMatchedMiddleware: [RouteMatchedMiddlewareChangedFixture::class]
        );
        $collection->add($route);

        $router->dispatch(request: $request);

        self::assertSame(1, RouteMatchedMiddlewareChangedFixture::getAndResetCounter());
    }

    public function testResponseAfterRouteDispatched(): void
    {
        $collection = new RouteCollection();
        $matcher    = new Matcher(collection: $collection, container: new Container());
        $router     = new Router(matcher: $matcher);
        $request    = new ServerRequest(
            uri: UriFactory::fromString('/'),
            method: RequestMethod::GET
        );

        $route = new Route(
            path: '/',
            name: 'route',
            handler: [self::class, 'dispatch'],
        );
        $collection->add($route);

        $response = $router->dispatch(request: $request);

        self::assertSame(StatusCode::IM_A_TEAPOT, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchVectors')]
    public function testDispatchVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input     = RouteVectorFixture::map($input);
            $container = RouteVectorFixture::container(true);
            $router    = new Router(
                container: $container,
                matcher: new Matcher(
                    collection: RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes'])),
                    container: $container
                )
            );

            $response = $router->dispatch(new ServerRequest(
                uri: UriFactory::fromString((string) $input['path']),
                method: RequestMethod::from((string) $input['method'])
            ));

            return [
                'status'         => $response->getStatusCode()->value,
                'route'          => $container->has(RouteContract::class) ? $container->getSingleton(RouteContract::class)->getName() : null,
                'hasAllowHeader' => $response->getHeaders()->has('Allow'),
            ];
        });
    }

    public function testDispatchRouteGivesTheMiddlewareOfTheRouteToEachLaterStage(): void
    {
        $routeDispatchedHandler = $this->createMock(RouteDispatchedHandlerContract::class);
        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandlerContract::class);
        $sendingResponseHandler = $this->createMock(SendingResponseHandlerContract::class);
        $responseSentHandler    = $this->createMock(ResponseSentHandlerContract::class);

        $routeDispatchedHandler->expects($this->once())->method('add')->with(RouteDispatchedMiddlewareFixture::class);
        $throwableCaughtHandler->expects($this->once())->method('add')->with(ThrowableCaughtMiddlewareFixture::class);
        $sendingResponseHandler->expects($this->once())->method('add')->with(SendingResponseMiddlewareFixture::class);
        $responseSentHandler->expects($this->once())->method('add')->with(ResponseSentMiddlewareFixture::class);

        $router = new Router(
            throwableCaughtHandler: $throwableCaughtHandler,
            routeDispatchedHandler: $routeDispatchedHandler,
            sendingResponseHandler: $sendingResponseHandler,
            responseSentHandler: $responseSentHandler,
        );

        $router->dispatchRoute(
            request: new ServerRequest(),
            route: new Route(
                path: '/',
                name: 'route',
                handler: [self::class, 'dispatch'],
                routeDispatchedMiddleware: [RouteDispatchedMiddlewareFixture::class],
                throwableCaughtMiddleware: [ThrowableCaughtMiddlewareFixture::class],
                sendingResponseMiddleware: [SendingResponseMiddlewareFixture::class],
                responseSentMiddleware: [ResponseSentMiddlewareFixture::class],
            )
        );
    }

    public function testTheContainerHoldsTheRouteForTheMiddlewareAndForTheHandler(): void
    {
        $container        = new Container();
        $forTheMiddleware = null;
        $forTheHandler    = null;

        $route = new Route(
            path: '/',
            name: 'route',
            handler: static function (ContainerContract $container) use (&$forTheHandler): ResponseContract {
                $forTheHandler = $container->getSingleton(RouteContract::class);

                return self::dispatch();
            },
        );
        $changedRoute = $route->withName('changed');

        $routeMatchedHandler = self::createStub(RouteMatchedHandlerContract::class);
        $routeMatchedHandler->method('routeMatched')->willReturnCallback(
            static function () use ($container, $changedRoute, &$forTheMiddleware): RouteContract {
                $forTheMiddleware = $container->getSingleton(RouteContract::class);

                return $changedRoute;
            }
        );

        new Router(container: $container, routeMatchedHandler: $routeMatchedHandler)
            ->dispatchRoute(request: new ServerRequest(), route: $route);

        self::assertSame($route, $forTheMiddleware);
        self::assertSame($changedRoute, $forTheHandler);
    }
}
