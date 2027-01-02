<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Grpc\Routing\Provider;

use ReflectionProperty;
use Valkyrja\Attribute\Collector\Collector;
use Valkyrja\Attribute\Collector\Contract\CollectorContract;
use Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Grpc\Application\Kernel\Valkyrja;
use Valkyrja\Grpc\Middleware\Provider\GrpcMiddlewareServiceProvider;
use Valkyrja\Grpc\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Grpc\Routing\Collection\RouteCollection;
use Valkyrja\Grpc\Routing\Collector\AttributeRouteCollector;
use Valkyrja\Grpc\Routing\Collector\Contract\RouteCollectorContract;
use Valkyrja\Grpc\Routing\Data\GrpcRoutingData;
use Valkyrja\Grpc\Routing\Data\Route;
use Valkyrja\Grpc\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Grpc\Routing\Dispatcher\Router;
use Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Grpc\Routing\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Grpc\Routing\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Grpc\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Grpc\Routing\Provider\Contract\GrpcRouteProviderContract;
use Valkyrja\Grpc\Routing\Provider\GrpcRoutingServiceProvider;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Reflection\Reflector\Contract\ReflectorContract;
use Valkyrja\Reflection\Reflector\Reflector;
use Valkyrja\Tests\Fixtures\Application\Data\GrpcConfigFixture;
use Valkyrja\Tests\Fixtures\Grpc\Routing\GrpcComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Grpc\Routing\GrpcRouteProviderWithRoutesFixture;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    /** @inheritDoc */
    protected static string $provider = GrpcRoutingServiceProvider::class;

    public function testExpectedPublishers(): void
    {
        $publishers = new GrpcRoutingServiceProvider()->publishers();

        self::assertArrayHasKey(RouteCollectorContract::class, $publishers);
        self::assertArrayHasKey(RouterContract::class, $publishers);
        self::assertArrayHasKey(RouteCollectionContract::class, $publishers);
        self::assertArrayHasKey(GrpcRoutingData::class, $publishers);
        self::assertArrayHasKey(RouteMatchedHandlerContract::class, new GrpcRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteNotMatchedHandlerContract::class, new GrpcRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteDispatchedHandlerContract::class, new GrpcRoutingServiceProvider()->publishers());
    }

    public function testPublishAttributeRouteCollector(): void
    {
        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            AttributeRouteCollector::class,
            $this->container->getSingleton(RouteCollectorContract::class)
        );
    }

    public function testPublishAttributeRouteCollectorReusesABoundReflectorAndCollector(): void
    {
        $reflector = new Reflector();
        $collector = new Collector(reflection: $reflector);

        $this->container->setSingleton(ReflectorContract::class, $reflector);
        $this->container->setSingleton(CollectorContract::class, $collector);

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        // The publisher must not replace a dependency the application already bound.
        self::assertSame($reflector, $this->container->getSingleton(ReflectorContract::class));
        self::assertSame($collector, $this->container->getSingleton(CollectorContract::class));
        self::assertInstanceOf(
            AttributeRouteCollector::class,
            $this->container->getSingleton(RouteCollectorContract::class)
        );
    }

    public function testPublishRouter(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture());
        $this->container->setSingleton(ApplicationContract::class, $this->application(debugMode: true));

        GrpcMiddlewareServiceProvider::publishCallReceivedHandler($this->container);
        GrpcRoutingServiceProvider::publishRouteMatchedHandler($this->container);
        GrpcRoutingServiceProvider::publishRouteNotMatchedHandler($this->container);
        GrpcRoutingServiceProvider::publishRouteDispatchedHandler($this->container);
        GrpcMiddlewareServiceProvider::publishThrowableCaughtHandler($this->container);
        GrpcMiddlewareServiceProvider::publishSendingResponseHandler($this->container);
        GrpcMiddlewareServiceProvider::publishResponseSentHandler($this->container);

        GrpcRoutingServiceProvider::publishAttributeRouteCollector($this->container);
        GrpcRoutingServiceProvider::publishRouteCollection($this->container);

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouterContract::class];
        $callback($this->container);

        self::assertInstanceOf(Router::class, $this->container->getSingleton(RouterContract::class));
    }

    public function testPublishRouteCollectionScansInDebugMode(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $this->application(debugMode: true));

        GrpcRoutingServiceProvider::publishAttributeRouteCollector($this->container);

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        $collection = $this->container->getSingleton(RouteCollectionContract::class);

        self::assertInstanceOf(RouteCollection::class, $collection);
        // The attributed controller and the pre-built route both land in the map.
        self::assertTrue($collection->has('/pkg.Greeter/SayHello'));
        self::assertTrue($collection->has(GrpcRouteProviderWithRoutesFixture::METHOD));
    }

    public function testPublishRouteCollectionLoadsTheCacheOutsideDebugMode(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $this->application());

        $cached = new RouteCollection();
        $cached->add(...new GrpcRouteProviderWithRoutesFixture()->getRoutes());

        $this->container->setSingleton(GrpcRoutingData::class, $cached->getData());

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        $collection = $this->container->getSingleton(RouteCollectionContract::class);

        self::assertTrue($collection->has(GrpcRouteProviderWithRoutesFixture::METHOD));
        // No scan happened, so the attributed controller is absent.
        self::assertFalse($collection->has('/pkg.Greeter/SayHello'));
    }

    public function testPublishData(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $this->application(debugMode: true));

        GrpcRoutingServiceProvider::publishAttributeRouteCollector($this->container);

        $this->container->setSingleton(RouteCollectionContract::class, new RouteCollection());

        $callback = new GrpcRoutingServiceProvider()->publishers()[GrpcRoutingData::class];
        $callback($this->container);

        $data = $this->container->getSingleton(GrpcRoutingData::class);

        self::assertArrayHasKey('/pkg.Greeter/SayHello', $data->routes);
        self::assertArrayHasKey(GrpcRouteProviderWithRoutesFixture::METHOD, $data->routes);
    }

    public function testPublishDataWithNoProviders(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $this->application(debugMode: true, withGrpc: false));

        $this->container->setSingleton(RouteCollectionContract::class, new RouteCollection());

        GrpcRoutingServiceProvider::publishData($this->container);

        self::assertSame([], $this->container->getSingleton(GrpcRoutingData::class)->routes);
    }

    public function testPublishRouteMatchedHandler(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture());

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteMatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture(routeMatchedMiddleware: ['test']));

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');

        self::assertSame(['test'], $reflection->getValue($handler));
    }

    public function testPublishRouteNotMatchedHandler(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture());

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteNotMatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture(routeNotMatchedMiddleware: ['test']));

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');

        self::assertSame(['test'], $reflection->getValue($handler));
    }

    public function testPublishRouteDispatchedHandler(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture());

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );
    }

    public function testPublishRouteDispatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(GrpcConfigContract::class, new GrpcConfigFixture(routeDispatchedMiddleware: ['test']));

        $callback = new GrpcRoutingServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $handler = $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');

        self::assertSame(['test'], $reflection->getValue($handler));
    }

    public function testTheCollectionHasTheRoutesOfEveryProvider(): void
    {
        $application = self::createStub(ApplicationContract::class);
        $application->method('getDebugMode')->willReturn(true);
        $application->method('getGrpcProviders')->willReturn([
            $this->provider('FirstController', '/pkg.Service/First'),
            $this->provider('SecondController', '/pkg.Service/Second'),
        ]);

        $collector = $this->createMock(RouteCollectorContract::class);
        $collector->expects($this->once())
            ->method('getRoutes')
            ->with('FirstController', 'SecondController')
            ->willReturn([]);

        $this->container->setSingleton(ApplicationContract::class, $application);
        $this->container->setSingleton(RouteCollectorContract::class, $collector);

        GrpcRoutingServiceProvider::publishRouteCollection($this->container);

        $collection = $this->container->getSingleton(RouteCollectionContract::class);

        self::assertTrue($collection->has('/pkg.Service/First'));
        self::assertTrue($collection->has('/pkg.Service/Second'));
    }

    private function application(bool $debugMode = false, bool $withGrpc = true): ApplicationContract
    {
        return new Valkyrja(
            container: $this->container,
            config: new GrpcConfigFixture(
                debugMode: $debugMode,
                providers: $withGrpc
                    ? [new GrpcComponentProviderFixture()]
                    : [],
            ),
        );
    }

    /**
     * Get a provider of one controller and one route.
     */
    private function provider(string $controller, string $method): GrpcRouteProviderContract
    {
        $provider = self::createStub(GrpcRouteProviderContract::class);
        $provider->method('getControllerClasses')->willReturn([$controller]);
        $provider->method('getRoutes')->willReturn([
            new Route($method, [GrpcRouteProviderWithRoutesFixture::class, 'handler']),
        ]);

        return $provider;
    }
}
