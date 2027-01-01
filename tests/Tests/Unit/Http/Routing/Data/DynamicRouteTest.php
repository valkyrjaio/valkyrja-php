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
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\ParameterContract;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidRouteParameterException;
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

use function array_map;
use function array_values;

/**
 * Test the DynamicRoute service.
 */
final class DynamicRouteTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetParameterVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.dynamic-route.get-parameter');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasParameterVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.dynamic-route.has-parameter');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithAddedParametersVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.dynamic-route.with-added-parameters');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithParametersVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.dynamic-route.with-parameters');
    }

    public function testDefaultValues(): void
    {
        $path = '/';
        $name = 'route';

        $route = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
            handler: $handler = static fn (): null => null,
        );

        self::assertSame($path, $route->getPath());
        self::assertSame($name, $route->getName());
        self::assertSame($handler, $route->getHandler());
        self::assertSame([RequestMethod::HEAD, RequestMethod::GET], $route->getRequestMethods());
        self::assertSame('', $route->getRegex());
        self::assertEmpty($route->getParameters());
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
        $regex                       = 'regex';
        $parameters                  = [new Parameter(name: 'test', regex: Regex::ALPHA)];
        $routeMatchedMiddleware      = [RouteMatchedMiddlewareFixture::class];
        $routeDispatchedMiddleware   = [RouteDispatchedMiddlewareFixture::class];
        $throwableCaughtMiddleware   = [ThrowableCaughtMiddlewareFixture::class];
        $sendingResponseMiddleware   = [SendingResponseMiddlewareFixture::class];
        $responseSentMiddleware      = [ResponseSentMiddlewareFixture::class];
        $requestStruct               = IndexedJsonRequestStructEnum::first;
        $responseStruct              = ResponseStructEnum::first;

        $route = new DynamicRoute(
            path: $path,
            name: $name,
            regex: $regex,
            parameters: $parameters,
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
        self::assertSame($regex, $route->getRegex());
        self::assertSame($parameters, $route->getParameters());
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

    public function testName(): void
    {
        $path  = '/';
        $name  = 'route';
        $name2 = 'route2';

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

    public function testRegex(): void
    {
        $path   = '/';
        $name   = 'route';
        $regex  = 'regex';
        $regex2 = 'regex2';

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: $regex,
            parameters: [],
            handler: static fn (): null => null,
        );
        $route2 = $route->withRegex($regex2);
        $route3 = $route->withRegex($regex2);
        $route4 = $route2->withRegex($regex);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route2, $route3);
        self::assertNotSame($route2, $route4);
        self::assertNotSame($route, $route4);
        self::assertSame($regex, $route->getRegex());
        self::assertSame($regex2, $route2->getRegex());
        self::assertSame($regex2, $route3->getRegex());
        self::assertSame($regex, $route4->getRegex());
    }

    public function testHandler(): void
    {
        $path = '/';
        $name = 'route';

        $handler  = static fn (): null => null;
        $handler2 = static fn (): string => 'test2';
        $handler3 = static fn (): string => 'test3';

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
            handler: $handler
        );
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

    public function testParameters(): void
    {
        $path = '/';
        $name = 'route';

        $parameter  = new Parameter(name: 'test1', regex: Regex::ALPHA);
        $parameter2 = new Parameter(name: 'test2', regex: Regex::ALPHA);
        $parameter3 = new Parameter(name: 'test3', regex: Regex::ALPHA);
        $parameter4 = new Parameter(name: 'test4', regex: Regex::ALPHA);

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [$parameter],
            handler: static fn (): null => null,
        );
        $route2 = $route->withParameters($parameter2);
        $route3 = $route->withParameters($parameter3);
        $route4 = $route->withAddedParameters($parameter2);
        $route5 = $route->withAddedParameters($parameter3, $parameter4);

        self::assertNotSame($route, $route2);
        self::assertNotSame($route, $route3);
        self::assertNotSame($route, $route4);
        self::assertNotSame($route, $route5);
        self::assertSame([$parameter], $route->getParameters());
        self::assertSame([$parameter2], $route2->getParameters());
        self::assertSame([$parameter3], $route3->getParameters());
        self::assertSame([$parameter, $parameter2], $route4->getParameters());
        self::assertSame([$parameter, $parameter3, $parameter4], $route5->getParameters());
    }

    public function testGetParameterAndHasParameter(): void
    {
        $path = '/';
        $name = 'route';

        $parameter  = new Parameter(name: 'test1', regex: Regex::ALPHA);
        $parameter2 = new Parameter(name: 'test2', regex: Regex::ALPHA);

        $route = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [$parameter, $parameter2],
            handler: static fn (): null => null,
        );

        self::assertTrue($route->hasParameter('test1'));
        self::assertTrue($route->hasParameter('test2'));
        self::assertFalse($route->hasParameter('nonexistent'));
        self::assertSame($parameter, $route->getParameter('test1'));
        self::assertSame($parameter2, $route->getParameter('test2'));
    }

    public function testGetParameterThrowsForMissingParameter(): void
    {
        $this->expectException(HttpRoutingInvalidRouteParameterException::class);

        $route = new DynamicRoute(
            path: '/',
            name: 'route',
            regex: '',
            parameters: [],
            handler: static fn (): null => null,
        );

        $route->getParameter('nonexistent');
    }

    public function testRouteMatchedMiddleware(): void
    {
        $path = '/';
        $name = 'route';

        $middleware  = RouteMatchedMiddlewareFixture::class;
        $middleware2 = RouteMatchedMiddlewareChangedFixture::class;

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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

        $route  = new DynamicRoute(
            path: $path,
            name: $name,
            regex: '',
            parameters: [],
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
    #[DataProvider('provideGetParameterVectors')]
    public function testGetParameterVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = RouteVectorFixture::map($input);

            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            self::assertInstanceOf(DynamicRouteContract::class, $route);

            $parameter = $route->getParameter((string) $input['name']);

            return [
                'name'  => $parameter->getName(),
                'regex' => RouteVectorFixture::regexName($parameter->getRegex()),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasParameterVectors')]
    public function testHasParameterVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = RouteVectorFixture::map($input);

            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            self::assertInstanceOf(DynamicRouteContract::class, $route);

            return $route->hasParameter((string) $input['name']);
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithAddedParametersVectors')]
    public function testWithAddedParametersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = RouteVectorFixture::map($input);

            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            self::assertInstanceOf(DynamicRouteContract::class, $route);

            return array_values(array_map(
                static fn (ParameterContract $parameter): string => $parameter->getName(),
                $route->withAddedParameters(...RouteVectorFixture::parameters(RouteVectorFixture::maps($input['parameters'])))->getParameters()
            ));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithParametersVectors')]
    public function testWithParametersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = RouteVectorFixture::map($input);

            $route = RouteVectorFixture::route(RouteVectorFixture::map($input['route']));

            self::assertInstanceOf(DynamicRouteContract::class, $route);

            return array_values(array_map(
                static fn (ParameterContract $parameter): string => $parameter->getName(),
                $route->withParameters(...RouteVectorFixture::parameters(RouteVectorFixture::maps($input['parameters'])))->getParameters()
            ));
        });
    }
}
