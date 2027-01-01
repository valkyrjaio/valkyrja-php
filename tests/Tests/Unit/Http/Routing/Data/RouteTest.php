<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingNoRequestStructException;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingNoResponseStructException;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\SendingResponseMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\SendingResponseMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ThrowableCaughtMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ThrowableCaughtMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteDispatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteDispatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteMatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteMatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Vector\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedJsonRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedParsedBodyRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedResponseStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ResponseStructEnum;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Route service.
 */
final class RouteTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetRequestStructVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.get-request-struct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetResponseStructVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.get-response-struct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasRequestMethodVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.has-request-method');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedPathVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedRequestMethodsVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-request-methods');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithPathVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithRequestMethodsVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-request-methods');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedRouteMatchedMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-route-matched-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithRouteMatchedMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-route-matched-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedRouteDispatchedMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-route-dispatched-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithRouteDispatchedMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-route-dispatched-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedThrowableCaughtMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-throwable-caught-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithThrowableCaughtMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-throwable-caught-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedSendingResponseMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-sending-response-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithSendingResponseMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-sending-response-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedResponseSentMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-added-response-sent-middleware');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithResponseSentMiddlewareVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.route.with-response-sent-middleware');
    }

    public function testDefaultValues(): void
    {
        $path = '/';
        $name = 'route';

        $route = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
        );

        self::assertSame($path, $route->getPath());
        self::assertSame($name, $route->getName());
        self::assertSame([RequestMethod::HEAD, RequestMethod::GET], $route->getRequestMethods());
        self::assertEmpty($route->getRouteMatchedMiddleware());
        self::assertEmpty($route->getRouteDispatchedMiddleware());
        self::assertEmpty($route->getThrowableCaughtMiddleware());
        self::assertEmpty($route->getSendingResponseMiddleware());
        self::assertEmpty($route->getResponseSentMiddleware());
        self::assertFalse($route->hasRequestStruct());
        self::assertFalse($route->hasResponseStruct());
    }

    public function testConstructor(): void
    {
        $path                        = '/';
        $name                        = 'route';
        $handler                     = static fn (): null => null;
        $methods                     = [RequestMethod::HEAD, RequestMethod::POST];
        $routeMatchedMiddleware      = [RouteMatchedMiddlewareFixture::class];
        $routeDispatchedMiddleware   = [RouteDispatchedMiddlewareFixture::class];
        $throwableCaughtMiddleware   = [ThrowableCaughtMiddlewareFixture::class];
        $sendingResponseMiddleware   = [SendingResponseMiddlewareFixture::class];
        $responseSentMiddleware      = [ResponseSentMiddlewareFixture::class];
        $requestStruct               = IndexedJsonRequestStructEnum::first;
        $responseStruct              = ResponseStructEnum::first;

        $route = new Route(
            path: $path,
            name: $name,
            handler: $handler,
            requestMethods: $methods,
            routeMatchedMiddleware: $routeMatchedMiddleware,
            routeDispatchedMiddleware: $routeDispatchedMiddleware,
            throwableCaughtMiddleware: $throwableCaughtMiddleware,
            sendingResponseMiddleware: $sendingResponseMiddleware,
            responseSentMiddleware: $responseSentMiddleware,
            requestStruct: $requestStruct,
            responseStruct: $responseStruct,
        );

        self::assertSame($path, $route->getPath());
        self::assertSame($name, $route->getName());
        self::assertSame($handler, $route->getHandler());
        self::assertSame($methods, $route->getRequestMethods());
        self::assertSame($routeMatchedMiddleware, $route->getRouteMatchedMiddleware());
        self::assertSame($routeDispatchedMiddleware, $route->getRouteDispatchedMiddleware());
        self::assertSame($throwableCaughtMiddleware, $route->getThrowableCaughtMiddleware());
        self::assertSame($sendingResponseMiddleware, $route->getSendingResponseMiddleware());
        self::assertSame($responseSentMiddleware, $route->getResponseSentMiddleware());
        self::assertSame($requestStruct, $route->getRequestStruct());
        self::assertSame($responseStruct, $route->getResponseStruct());
    }

    public function testPath(): void
    {
        $path  = '/';
        $path2 = '/another';
        $name  = 'route';

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
        );
        $route2 = $route->withPath($path2);
        $route3 = $route->withAddedPath('version');
        $route4 = $route2->withAddedPath('/more');
        $route5 = $route->withPath($path2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route2, $route4);
        self::assertNotSame($route, $route5);
        self::assertNotSame($route2, $route5);
        self::assertSame($path, $route->getPath());
        self::assertSame($path2, $route2->getPath());
        self::assertSame('/version', $route3->getPath());
        self::assertSame("$path2/more", $route4->getPath());
        self::assertSame($path2, $route5->getPath());
    }

    public function testPathOfZeroIsKept(): void
    {
        $route = new Route(
            path: '/0',
            name: 'route',
            handler: static fn (): null => null,
        );

        self::assertSame('/0', $route->withPath('0')->getPath());
        self::assertSame('/0/0', $route->withAddedPath('/0/')->getPath());
        self::assertSame('/api/0', $route->withPath('/api')->withAddedPath('0')->getPath());
        self::assertSame('/0', $route->withPath('/')->withAddedPath('0')->getPath());
    }

    public function testName(): void
    {
        $path  = '/';
        $name  = 'route';
        $name2 = 'route2';

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
        );
        $route2 = $route->withName($name2);
        $route3 = $route->withAddedName('.version');
        $route4 = $route2->withAddedName('.more');
        $route5 = $route->withName($name2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route2, $route4);
        self::assertNotSame($route, $route5);
        self::assertNotSame($route2, $route5);
        self::assertSame($name, $route->getName());
        self::assertSame($name2, $route2->getName());
        self::assertSame("$name.version", $route3->getName());
        self::assertSame("$name2.more", $route4->getName());
        self::assertSame($name2, $route5->getName());
    }

    public function testHandler(): void
    {
        $path = '/';
        $name = 'route';

        $handler  = static fn (): null => null;
        $handler2 = static fn (): string => 'test2';
        $handler3 = static fn (): string => 'test3';

        $route  = new Route(path: $path, name: $name, handler: $handler);
        $route2 = $route->withHandler($handler2);
        $route3 = $route2->withHandler($handler3);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route2, $route3);
        self::assertSame($handler, $route->getHandler());
        self::assertSame($handler2, $route2->getHandler());
        self::assertSame($handler3, $route3->getHandler());
    }

    public function testRequestMethods(): void
    {
        $path           = '/';
        $name           = 'route';
        $defaultMethods = [RequestMethod::HEAD, RequestMethod::GET];
        $methods        = [RequestMethod::GET, RequestMethod::POST];
        $methods2       = [RequestMethod::PUT, RequestMethod::POST];

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
        );
        $route2 = $route->withRequestMethods(...$methods);
        $route3 = $route->withRequestMethods(...$methods2);
        $route4 = $route->withRequestMethods(RequestMethod::DELETE);
        $route5 = $route->withAddedRequestMethods(RequestMethod::DELETE);
        $route6 = $route->withAddedRequestMethods(...$methods);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route, $route4);
        self::assertNotSame($route, $route5);
        self::assertNotSame($route, $route6);
        self::assertTrue($route->hasRequestMethod(RequestMethod::HEAD));
        self::assertTrue($route->hasRequestMethod(RequestMethod::GET));
        self::assertFalse($route->hasRequestMethod(RequestMethod::POST));
        self::assertFalse($route->hasRequestMethod(RequestMethod::PUT));
        self::assertFalse($route->hasRequestMethod(RequestMethod::DELETE));
        self::assertFalse($route->hasRequestMethod(RequestMethod::OPTIONS));
        self::assertFalse($route->hasRequestMethod(RequestMethod::TRACE));
        self::assertFalse($route->hasRequestMethod(RequestMethod::CONNECT));
        self::assertFalse($route->hasRequestMethod(RequestMethod::PATCH));
        self::assertTrue($route2->hasRequestMethod(RequestMethod::POST));
        self::assertTrue($route2->hasRequestMethod(RequestMethod::GET));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::HEAD));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::PUT));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::DELETE));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::OPTIONS));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::TRACE));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::CONNECT));
        self::assertFalse($route2->hasRequestMethod(RequestMethod::PATCH));
        self::assertSame($defaultMethods, $route->getRequestMethods());
        self::assertSame($methods, $route2->getRequestMethods());
        self::assertSame($methods2, $route3->getRequestMethods());
        self::assertSame([RequestMethod::DELETE], $route4->getRequestMethods());
        self::assertSame([RequestMethod::HEAD, RequestMethod::GET, RequestMethod::DELETE], $route5->getRequestMethods());
        self::assertSame([RequestMethod::HEAD, RequestMethod::GET, RequestMethod::POST], $route6->getRequestMethods());
    }

    public function testRouteMatchedMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = RouteMatchedMiddlewareFixture::class;
        $middleware2 = RouteMatchedMiddlewareChangedFixture::class;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            routeMatchedMiddleware: [$middleware]
        );
        $route2 = $route->withRouteMatchedMiddleware($middleware2);
        $route3 = $route->withAddedRouteMatchedMiddleware($middleware2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertSame([$middleware], $route->getRouteMatchedMiddleware());
        self::assertSame([$middleware2], $route2->getRouteMatchedMiddleware());
        self::assertSame([$middleware, $middleware2], $route3->getRouteMatchedMiddleware());
    }

    public function testRouteDispatchedMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = RouteDispatchedMiddlewareFixture::class;
        $middleware2 = RouteDispatchedMiddlewareChangedFixture::class;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            routeDispatchedMiddleware: [$middleware]
        );
        $route2 = $route->withRouteDispatchedMiddleware($middleware2);
        $route3 = $route->withAddedRouteDispatchedMiddleware($middleware2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertSame([$middleware], $route->getRouteDispatchedMiddleware());
        self::assertSame([$middleware2], $route2->getRouteDispatchedMiddleware());
        self::assertSame([$middleware, $middleware2], $route3->getRouteDispatchedMiddleware());
    }

    public function testThrowableCaughtMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = ThrowableCaughtMiddlewareFixture::class;
        $middleware2 = ThrowableCaughtMiddlewareChangedFixture::class;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            throwableCaughtMiddleware: [$middleware]
        );
        $route2 = $route->withThrowableCaughtMiddleware($middleware2);
        $route3 = $route->withAddedThrowableCaughtMiddleware($middleware2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertSame([$middleware], $route->getThrowableCaughtMiddleware());
        self::assertSame([$middleware2], $route2->getThrowableCaughtMiddleware());
        self::assertSame([$middleware, $middleware2], $route3->getThrowableCaughtMiddleware());
    }

    public function testSendingResponseMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = SendingResponseMiddlewareFixture::class;
        $middleware2 = SendingResponseMiddlewareChangedFixture::class;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            sendingResponseMiddleware: [$middleware]
        );
        $route2 = $route->withSendingResponseMiddleware($middleware2);
        $route3 = $route->withAddedSendingResponseMiddleware($middleware2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertSame([$middleware], $route->getSendingResponseMiddleware());
        self::assertSame([$middleware2], $route2->getSendingResponseMiddleware());
        self::assertSame([$middleware, $middleware2], $route3->getSendingResponseMiddleware());
    }

    public function testResponseSentMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = ResponseSentMiddlewareFixture::class;
        $middleware2 = ResponseSentMiddlewareChangedFixture::class;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            responseSentMiddleware: [$middleware]
        );
        $route2 = $route->withResponseSentMiddleware($middleware2);
        $route3 = $route->withAddedResponseSentMiddleware($middleware2);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertSame([$middleware], $route->getResponseSentMiddleware());
        self::assertSame([$middleware2], $route2->getResponseSentMiddleware());
        self::assertSame([$middleware, $middleware2], $route3->getResponseSentMiddleware());
    }

    public function testRequestStruct(): void
    {
        $path = '/';
        $name = 'route';

        $requestStruct  = IndexedJsonRequestStructEnum::first;
        $requestStruct2 = IndexedParsedBodyRequestStructEnum::first;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            requestStruct: $requestStruct
        );
        $route2 = $route->withRequestStruct($requestStruct2);

        self::assertNotSame($route, $route2);
        self::assertSame($requestStruct, $route->getRequestStruct());
        self::assertSame($requestStruct2, $route2->getRequestStruct());
    }

    public function testResponseStruct(): void
    {
        $path = '/';
        $name = 'route';

        $responseStruct  = ResponseStructEnum::first;
        $responseStruct2 = IndexedResponseStructEnum::first;

        $route  = new Route(
            path: $path,
            name: $name,
            handler: static fn (): null => null,
            responseStruct: $responseStruct
        );
        $route2 = $route->withResponseStruct($responseStruct2);

        self::assertNotSame($route, $route2);
        self::assertSame($responseStruct, $route->getResponseStruct());
        self::assertSame($responseStruct2, $route2->getResponseStruct());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route($input);

            return [
                'path'                      => $route->getPath(),
                'name'                      => $route->getName(),
                'methods'                   => RouteVectorFixture::methodNames($route->getRequestMethods()),
                'routeMatchedMiddleware'    => RouteVectorFixture::middlewareIds($route->getRouteMatchedMiddleware()),
                'routeDispatchedMiddleware' => RouteVectorFixture::middlewareIds($route->getRouteDispatchedMiddleware()),
                'throwableCaughtMiddleware' => RouteVectorFixture::middlewareIds($route->getThrowableCaughtMiddleware()),
                'sendingResponseMiddleware' => RouteVectorFixture::middlewareIds($route->getSendingResponseMiddleware()),
                'responseSentMiddleware'    => RouteVectorFixture::middlewareIds($route->getResponseSentMiddleware()),
                'hasRequestStruct'          => $route->hasRequestStruct(),
                'hasResponseStruct'         => $route->hasResponseStruct(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetRequestStructVectors')]
    public function testGetRequestStructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::structId($route->getRequestStruct());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetResponseStructVectors')]
    public function testGetResponseStructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::structId($route->getResponseStruct());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasRequestMethodVectors')]
    public function testHasRequestMethodVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return $route->hasRequestMethod(RequestMethod::from((string) $input['method']));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedNameVectors')]
    public function testWithAddedNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return $route->withAddedName((string) $input['name'])->getName();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedPathVectors')]
    public function testWithAddedPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return $route->withAddedPath((string) $input['path'])->getPath();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedRequestMethodsVectors')]
    public function testWithAddedRequestMethodsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::methodNames(
                $route->withAddedRequestMethods(...RouteVectorFixture::methods($input['methods']))->getRequestMethods()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithNameVectors')]
    public function testWithNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return $route->withName((string) $input['name'])->getName();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithPathVectors')]
    public function testWithPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return $route->withPath((string) $input['path'])->getPath();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithRequestMethodsVectors')]
    public function testWithRequestMethodsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::methodNames(
                $route->withRequestMethods(...RouteVectorFixture::methods($input['methods']))->getRequestMethods()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedRouteMatchedMiddlewareVectors')]
    public function testWithAddedRouteMatchedMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withAddedRouteMatchedMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getRouteMatchedMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithRouteMatchedMiddlewareVectors')]
    public function testWithRouteMatchedMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withRouteMatchedMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getRouteMatchedMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedRouteDispatchedMiddlewareVectors')]
    public function testWithAddedRouteDispatchedMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withAddedRouteDispatchedMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getRouteDispatchedMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithRouteDispatchedMiddlewareVectors')]
    public function testWithRouteDispatchedMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withRouteDispatchedMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getRouteDispatchedMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedThrowableCaughtMiddlewareVectors')]
    public function testWithAddedThrowableCaughtMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withAddedThrowableCaughtMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getThrowableCaughtMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithThrowableCaughtMiddlewareVectors')]
    public function testWithThrowableCaughtMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withThrowableCaughtMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getThrowableCaughtMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedSendingResponseMiddlewareVectors')]
    public function testWithAddedSendingResponseMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withAddedSendingResponseMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getSendingResponseMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithSendingResponseMiddlewareVectors')]
    public function testWithSendingResponseMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withSendingResponseMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getSendingResponseMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedResponseSentMiddlewareVectors')]
    public function testWithAddedResponseSentMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withAddedResponseSentMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getResponseSentMiddleware()
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithResponseSentMiddlewareVectors')]
    public function testWithResponseSentMiddlewareVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, mixed> $input */
            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            return RouteVectorFixture::middlewareIds(
                $route->withResponseSentMiddleware(...RouteVectorFixture::middlewareClasses($input['middleware']))->getResponseSentMiddleware()
            );
        });
    }

    public function testGetRequestStructThrowsWithoutAStruct(): void
    {
        $this->expectException(HttpRoutingNoRequestStructException::class);

        new Route(path: '/', name: 'route', handler: static fn (): null => null)->getRequestStruct();
    }

    public function testGetResponseStructThrowsWithoutAStruct(): void
    {
        $this->expectException(HttpRoutingNoResponseStructException::class);

        new Route(path: '/', name: 'route', handler: static fn (): null => null)->getResponseStruct();
    }
}
