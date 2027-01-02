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

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Http\Server\Middleware\RouteMatched\RequestStructMiddleware;
use Valkyrja\Tests\Fixtures\Http\Struct\IndexedJsonRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\QueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\StatusQueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function basename;

/**
 * Class RequestStructMiddlewareTest.
 */
final class RequestStructMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteMatchedVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.middleware.route-matched.request-struct-middleware.route-matched');
    }

    public function testRouteMatchedNoRequestStruct(): void
    {
        $request = new ServerRequest();
        $route   = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $handler = new RouteMatchedHandler();

        $middleware = new RequestStructMiddleware();

        $responseAfterMiddleware = $middleware->routeMatched(
            request: $request,
            route: $route,
            handler: $handler
        );

        self::assertSame($route, $responseAfterMiddleware);
    }

    public function testRouteDispatchedExtraDataContentTooLarge(): void
    {
        $request = new JsonServerRequest(
            parsedJson: ParsedJsonParamCollection::fromArray([
                1 => 'test',
                2 => 'test2',
                3 => 'test3',
                4 => 'test4',
            ])
        );
        $route   = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            requestStruct: IndexedJsonRequestStructEnum::first
        );
        $handler = new RouteMatchedHandler();

        $middleware = new RequestStructMiddleware();

        $responseAfterMiddleware = $middleware->routeMatched(
            request: $request,
            route: $route,
            handler: $handler
        );

        self::assertInstanceOf(ResponseContract::class, $responseAfterMiddleware);
        self::assertSame(StatusCode::CONTENT_TOO_LARGE, $responseAfterMiddleware->getStatusCode());
    }

    public function testRouteDispatchedBadRequest(): void
    {
        $request = new JsonServerRequest(
            parsedJson: ParsedJsonParamCollection::fromArray([
                1 => 'test',
                2 => 'test2',
                3 => 'test3',
            ])
        );
        $route   = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            requestStruct: IndexedJsonRequestStructEnum::first
        );
        $handler = new RouteMatchedHandler();

        $middleware = new RequestStructMiddleware();

        $responseAfterMiddleware = $middleware->routeMatched(
            request: $request,
            route: $route,
            handler: $handler
        );

        self::assertInstanceOf(ResponseContract::class, $responseAfterMiddleware);
        self::assertSame(StatusCode::BAD_REQUEST, $responseAfterMiddleware->getStatusCode());
    }

    public function testRepeatedFieldAnswersWithTheStatusCodeOfTheException(): void
    {
        $route = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            requestStruct: StatusQueryRequestStructEnum::term
        );

        $response = new RequestStructMiddleware()->routeMatched(
            request: new ServerRequest(query: new QueryParamCollection(['term' => ['a', 'b']])),
            route: $route,
            handler: new RouteMatchedHandler()
        );

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame(StatusCode::UNPROCESSABLE_CONTENT, $response->getStatusCode());
    }

    public function testRouteDispatched(): void
    {
        $request = new JsonServerRequest(
            parsedJson: ParsedJsonParamCollection::fromArray([
                1 => 'test',
                2 => 200,
                3 => 'test3',
            ])
        );
        $route   = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
            requestStruct: IndexedJsonRequestStructEnum::first
        );
        $handler = new RouteMatchedHandler();

        $middleware = new RequestStructMiddleware();

        $responseAfterMiddleware = $middleware->routeMatched(
            request: $request,
            route: $route,
            handler: $handler
        );

        self::assertSame($route, $responseAfterMiddleware);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRouteMatchedVectors')]
    public function testRouteMatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{struct: string|null, query: array<string, non-empty-list<string>>} $input */
            $route = new Route(
                path: '/',
                name: 'route',
                handler: static fn (): Response => new Response(),
                requestStruct: match ($input['struct'] === null ? null : basename($input['struct'])) {
                    null                  => null,
                    'request-struct.json' => QueryRequestStructEnum::first,
                    default               => throw new LogicException("Unknown vector struct fixture {$input['struct']}"),
                },
            );

            $result = new RequestStructMiddleware()->routeMatched(
                new ServerRequest(query: new QueryParamCollection($input['query'])),
                $route,
                new RouteMatchedHandler()
            );

            return [
                'passed' => $result === $route,
                'status' => $result instanceof ResponseContract ? $result->getStatusCode()->value : null,
            ];
        });
    }
}
