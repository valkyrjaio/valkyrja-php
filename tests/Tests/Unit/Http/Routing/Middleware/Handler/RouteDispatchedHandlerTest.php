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
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\Handler\RouteDispatchedHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteDispatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\RouteDispatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Http\Middleware\Handler\HandlerTestCase;

/**
 * Test the route dispatched handler.
 */
final class RouteDispatchedHandlerTest extends HandlerTestCase
{
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteDispatchedVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.middleware.handler.route-dispatched-handler.route-dispatched');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $dispatchedHandler = new RouteDispatchedHandlerFixture($this->container);

        $dispatched = $dispatchedHandler->routeDispatched($this->request, $this->response, $this->route);

        self::assertSame($this->response, $dispatched);

        self::assertSame(1, $dispatchedHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        RouteDispatchedMiddlewareChangedFixture::resetCounter();

        $handler = new RouteDispatchedHandlerFixture($this->container);

        $handler->add(RouteDispatchedMiddlewareChangedFixture::class);
        $dispatched = $handler->routeDispatched($this->request, $this->response, $this->route);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, RouteDispatchedMiddlewareChangedFixture::getCounter());
        self::assertNotSame($this->response, $dispatched);
        self::assertInstanceOf(Response::class, $dispatched);
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        RouteDispatchedMiddlewareChangedFixture::resetCounter();
        RouteDispatchedMiddlewareFixture::resetCounter();

        $handler = new RouteDispatchedHandlerFixture(
            $this->container,
            RouteDispatchedMiddlewareFixture::class
        );

        $handler->add(RouteDispatchedMiddlewareChangedFixture::class);
        $dispatched = $handler->routeDispatched($this->request, $this->response, $this->route);

        // One time for each middleware and not once for the last iteration that checks for null nextMiddleware because
        // the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, RouteDispatchedMiddlewareChangedFixture::getCounter());
        self::assertSame(1, RouteDispatchedMiddlewareFixture::getCounter());
        self::assertNotSame($this->response, $dispatched);
        self::assertInstanceOf(Response::class, $dispatched);
    }

    /**
     * Test the dispatched method.
     */
    public function testDispatched(): void
    {
        RouteDispatchedMiddlewareChangedFixture::resetCounter();
        RouteDispatchedMiddlewareFixture::resetCounter();

        $handler = new RouteDispatchedHandlerFixture(
            $this->container,
            RouteDispatchedMiddlewareFixture::class,
            RouteDispatchedMiddlewareFixture::class
        );

        $dispatched = $handler->routeDispatched($this->request, $this->response, $this->route);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, RouteDispatchedMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, RouteDispatchedMiddlewareFixture::getAndResetCounter());
        self::assertSame($this->response, $dispatched);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRouteDispatchedVectors')]
    public function testRouteDispatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{middleware: list<string>, added: list<list<string>>} $input */
            $recorder = new MiddlewareRunRecorderFixture();
            $handler  = new RouteDispatchedHandler(self::createVectorMiddlewareContainer($recorder), ...self::vectorMiddlewareClasses($input['middleware']));

            foreach ($input['added'] as $added) {
                $handler->add(...self::vectorMiddlewareClasses($added));
            }

            $response = new Response();
            $result   = $handler->routeDispatched(new ServerRequest(), $response, new Route('/', 'name', handler: static fn (): Response => new Response()));

            return [
                'ran'            => $recorder->ran,
                'shortCircuited' => $result !== $response,
            ];
        });
    }
}
