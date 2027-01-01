<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Middleware\RouteMatched;

use JsonException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\JsonResponseContract;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Http\Server\Middleware\RouteMatched\ResponseStructMiddleware;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedResponseStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ResponseStructEnum;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

/**
 * Class ResponseStructMiddlewareTest.
 */
final class ResponseStructMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteDispatchedVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.middleware.route-matched.response-struct-middleware.route-dispatched');
    }

    public function testRouteDispatchedNoResponseStruct(): void
    {
        $request  = new ServerRequest();
        $response = new JsonResponse();
        $route    = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $handler  = new RouteDispatchedHandler();

        $middleware = new ResponseStructMiddleware();

        $responseAfterMiddleware = $middleware->routeDispatched(
            request: $request,
            response: $response,
            route: $route,
            handler: $handler
        );

        self::assertSame($response, $responseAfterMiddleware);
    }

    public function testRouteDispatchedNotJsonResponse(): void
    {
        $request  = new ServerRequest();
        $response = new Response();
        $route    = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            responseStruct: IndexedResponseStructEnum::first
        );
        $handler  = new RouteDispatchedHandler();

        $middleware = new ResponseStructMiddleware();

        $responseAfterMiddleware = $middleware->routeDispatched(
            request: $request,
            response: $response,
            route: $route,
            handler: $handler
        );

        self::assertSame($response, $responseAfterMiddleware);
    }

    /**
     * @throws JsonException
     */
    public function testRouteDispatched(): void
    {
        $request  = new ServerRequest();
        $response = new JsonResponse(data: ['first' => 'test', 'second' => 'test2', 'third' => 'test3']);
        $route    = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            responseStruct: IndexedResponseStructEnum::first
        );
        $handler  = new RouteDispatchedHandler();

        $middleware = new ResponseStructMiddleware();

        $responseAfterMiddleware = $middleware->routeDispatched(
            request: $request,
            response: $response,
            route: $route,
            handler: $handler
        );

        self::assertNotSame($response, $responseAfterMiddleware);
        self::assertInstanceOf(JsonResponse::class, $responseAfterMiddleware);
        self::assertSame([1 => 'test', 2 => 'test2', 3 => 'test3'], $responseAfterMiddleware->getBodyAsJson());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRouteDispatchedVectors')]
    public function testRouteDispatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array{struct: string|null, json?: array<string, mixed>, text?: string} $input */
            $route = new Route(
                path: '/',
                name: 'route',
                handler: static fn (): Response => new Response(),
                responseStruct: match ($input['struct'] === null ? null : basename($input['struct'])) {
                    null                   => null,
                    'response-struct.json' => ResponseStructEnum::first,
                    default                => throw new LogicException("Unknown vector struct fixture {$input['struct']}"),
                },
            );

            $response = isset($input['json']) ? new JsonResponse($input['json']) : new TextResponse($input['text'] ?? '');
            $result   = new ResponseStructMiddleware()->routeDispatched(new ServerRequest(), $response, $route, new RouteDispatchedHandler());

            return $result instanceof JsonResponseContract ? $result->getBodyAsJson() : $result->getBody()->__toString();
        });
    }
}
