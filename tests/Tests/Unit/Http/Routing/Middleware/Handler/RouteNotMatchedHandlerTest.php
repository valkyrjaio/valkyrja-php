<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Middleware\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\Handler\RouteNotMatchedHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteNotMatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteNotMatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Http\Middleware\Handler\HandlerTestCase;

/**
 * Test the route not matched handler.
 */
final class RouteNotMatchedHandlerTest extends HandlerTestCase
{
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteNotMatchedVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.middleware.handler.route-not-matched-handler.route-not-matched');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $routeNotMatchedHandler = new RouteNotMatchedHandlerFixture($this->container);

        $routeNotMatched = $routeNotMatchedHandler->routeNotMatched($this->request, $this->response);

        self::assertSame($this->response, $routeNotMatched);

        self::assertSame(1, $routeNotMatchedHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture($this->container);

        $handler->add(RouteNotMatchedMiddlewareChangedFixture::class);
        $routeNotMatched = $handler->routeNotMatched($this->request, $this->response);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getCounter());
        self::assertNotSame($this->response, $routeNotMatched);
        self::assertInstanceOf(Response::class, $routeNotMatched);
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();
        RouteNotMatchedMiddlewareFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture(
            $this->container,
            RouteNotMatchedMiddlewareFixture::class
        );

        $handler->add(RouteNotMatchedMiddlewareChangedFixture::class);
        $routeNotMatched = $handler->routeNotMatched($this->request, $this->response);

        // One time for each middleware and not once for the last iteration that checks for null nextMiddleware because
        // the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getCounter());
        self::assertSame(1, RouteNotMatchedMiddlewareFixture::getCounter());
        self::assertNotSame($this->response, $routeNotMatched);
        self::assertInstanceOf(Response::class, $routeNotMatched);
    }

    /**
     * Test the routeNotMatched method.
     */
    public function testRouteNotMatched(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();
        RouteNotMatchedMiddlewareFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture(
            $this->container,
            RouteNotMatchedMiddlewareFixture::class,
            RouteNotMatchedMiddlewareFixture::class
        );

        $routeNotMatched = $handler->routeNotMatched($this->request, $this->response);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, RouteNotMatchedMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, RouteNotMatchedMiddlewareFixture::getAndResetCounter());
        self::assertSame($this->response, $routeNotMatched);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRouteNotMatchedVectors')]
    public function testRouteNotMatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{middleware: list<string>, added: list<list<string>>} $input */
            $recorder = new MiddlewareRunRecorderFixture();
            $handler  = new RouteNotMatchedHandler(self::createVectorMiddlewareContainer($recorder), ...self::vectorMiddlewareClasses($input['middleware']));

            foreach ($input['added'] as $added) {
                $handler->add(...self::vectorMiddlewareClasses($added));
            }

            $response = new Response();
            $result   = $handler->routeNotMatched(new ServerRequest(), $response);

            return [
                'ran'            => $recorder->ran,
                'shortCircuited' => $result !== $response,
            ];
        });
    }
}
