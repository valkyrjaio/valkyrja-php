<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Routing\Provider;

use Override;
use PHPUnit\Framework\MockObject\Exception;
use ReflectionProperty;
use Valkyrja\Attribute\Collector\Contract\CollectorContract;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Interaction\Output\Factory\Contract\OutputFactoryContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Routing\Caster\Caster;
use Valkyrja\Cli\Routing\Caster\Contract\CasterContract;
use Valkyrja\Cli\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Cli\Routing\Collection\RouteCollection;
use Valkyrja\Cli\Routing\Collector\AttributeRouteCollector;
use Valkyrja\Cli\Routing\Collector\Contract\RouteCollectorContract;
use Valkyrja\Cli\Routing\Data\CliRoutingData;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Cli\Routing\Dispatcher\Router;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Cli\Routing\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Cli\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Cli\Routing\Provider\CliRoutingServiceProvider;
use Valkyrja\Cli\Routing\Provider\Contract\CliRouteProviderContract;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Reflection\Reflector\Contract\ReflectorContract;
use Valkyrja\Tests\Fixtures\Cli\Routing\Provider\RouteProviderFixture;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    /** @inheritDoc */
    protected static string $provider = CliRoutingServiceProvider::class;

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(RouteCollectorContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouterContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteCollectionContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(CliRoutingData::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(CasterContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteMatchedHandlerContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteNotMatchedHandlerContract::class, new CliRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteDispatchedHandlerContract::class, new CliRoutingServiceProvider()->publishers());
    }

    public function testPublishCaster(): void
    {
        $container = new Container();

        CliRoutingServiceProvider::publishCaster($container);

        self::assertInstanceOf(Caster::class, $container->getSingleton(CasterContract::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishAttributeCollector(): void
    {
        $this->container->setSingleton(CollectorContract::class, self::createStub(CollectorContract::class));
        $this->container->setSingleton(ReflectorContract::class, self::createStub(ReflectorContract::class));

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        self::assertInstanceOf(AttributeRouteCollector::class, $this->container->getSingleton(RouteCollectorContract::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishAttributeCollectorWithoutAttributesOrReflector(): void
    {
        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        self::assertInstanceOf(AttributeRouteCollector::class, $this->container->getSingleton(RouteCollectorContract::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishRouter(): void
    {
        $this->container->setSingleton(ThrowableCaughtHandlerContract::class, self::createStub(ThrowableCaughtHandlerContract::class));
        $this->container->setSingleton(RouteMatchedHandlerContract::class, self::createStub(RouteMatchedHandlerContract::class));
        $this->container->setSingleton(RouteNotMatchedHandlerContract::class, self::createStub(RouteNotMatchedHandlerContract::class));
        $this->container->setSingleton(RouteDispatchedHandlerContract::class, self::createStub(RouteDispatchedHandlerContract::class));
        $this->container->setSingleton(ProcessExitingHandlerContract::class, self::createStub(ProcessExitingHandlerContract::class));
        $this->container->setSingleton(RouteCollectionContract::class, self::createStub(RouteCollectionContract::class));
        $this->container->setSingleton(OutputFactoryContract::class, self::createStub(OutputFactoryContract::class));

        $callback = new CliRoutingServiceProvider()->publishers()[RouterContract::class];
        $callback($this->container);

        self::assertInstanceOf(Router::class, $this->container->getSingleton(RouterContract::class));
    }

    public function testPublishCollectionWithCustomDataProvided(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $this->container->setSingleton(CliRoutingData::class, new CliRoutingData());
        $application->method('getDebugMode')->willReturn(false);

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(RouteCollection::class, $this->container->getSingleton(RouteCollectionContract::class));
    }

    public function testPublishCollectionWithData(): void
    {
        $container = $this->container;

        $name = 'version';
        $data = new CliRoutingData(
            routes: [
                $name => new Route(
                    $name,
                    'description',
                    handler: static fn (): null => null,
                ),
            ]
        );

        $container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $container->setSingleton(RouteCollectorContract::class, self::createStub(RouteCollectorContract::class));
        $container->setSingleton(CliRoutingData::class, $data);
        $application->method('getDebugMode')->willReturn(false);

        self::assertFalse($container->has(RouteCollectionContract::class));

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->isSingleton(RouteCollectionContract::class));
        self::assertInstanceOf(RouteCollection::class, $collection = $container->getSingleton(RouteCollectionContract::class));
        self::assertTrue($collection->has($name));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutData(): void
    {
        $this->container->register(new CliRoutingServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $application->method('getDebugMode')->willReturn(false);

        $command = new Route(
            name: 'test',
            description: 'test',
            handler: static fn (): null => null,
        );
        $collector->expects($this->once())->method('getRoutes')->willReturn([$command]);

        $application->expects($this->once())->method('getCliProviders')->willReturn([new RouteProviderFixture()]);

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(RouteCollection::class, $collection = $this->container->getSingleton(RouteCollectionContract::class));
        self::assertNotNull($collection->get('test'));
        self::assertNotNull($collection->get('test-provider'));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutDataDebugModeTrue(): void
    {
        $this->container->register(new CliRoutingServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        $command = new Route(
            name: 'test',
            description: 'test',
            handler: static fn (): null => null,
        );
        $collector->expects($this->once())->method('getRoutes')->willReturn([$command]);

        $application->expects($this->once())->method('getCliProviders')->willReturn([new RouteProviderFixture()]);

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(RouteCollection::class, $collection = $this->container->getSingleton(RouteCollectionContract::class));
        self::assertNotNull($collection->get('test'));
        self::assertNotNull($collection->get('test-provider'));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutDataNoRoutes(): void
    {
        $this->container->register(new CliRoutingServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        $command = new Route(
            name: 'test',
            description: 'test',
            handler: static fn (): null => null,
        );
        $collector->expects($this->never())->method('getRoutes')->willReturn([$command]);

        $application->expects($this->once())->method('getCliProviders')->willReturn([]);

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(RouteCollection::class, $collection = $this->container->getSingleton(RouteCollectionContract::class));
        self::assertFalse($collection->has('test'));
        self::assertFalse($collection->has('test-provider'));
    }

    public function testPublishRouteDispatchedHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliRoutingServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );
    }

    public function testPublishRouteDispatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(routeDispatchedMiddleware: ['test']));

        $callback = new CliRoutingServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $handler = $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }

    public function testPublishRouteMatchedHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliRoutingServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteMatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(routeMatchedMiddleware: ['test']));

        $callback = new CliRoutingServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }

    public function testPublishRouteNotMatchedHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliRoutingServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteNotMatchedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(routeNotMatchedMiddleware: ['test']));

        $callback = new CliRoutingServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }

    public function testTheCollectionHasTheRoutesOfEveryProvider(): void
    {
        $application = self::createStub(ApplicationContract::class);
        $application->method('getDebugMode')->willReturn(true);
        $application->method('getCliProviders')->willReturn([
            $this->provider('FirstController', 'first'),
            $this->provider('SecondController', 'second'),
        ]);

        $collector = $this->createMock(RouteCollectorContract::class);
        $collector->expects($this->once())
            ->method('getRoutes')
            ->with('FirstController', 'SecondController')
            ->willReturn([]);

        $this->container->setSingleton(ApplicationContract::class, $application);
        $this->container->setSingleton(RouteCollectorContract::class, $collector);

        $callback = new CliRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        $collection = $this->container->getSingleton(RouteCollectionContract::class);

        self::assertTrue($collection->has('first'));
        self::assertTrue($collection->has('second'));
    }

    public function testPublishRouteCollectionRunsAnOverrideOfPublishData(): void
    {
        $provider = new class extends CliRoutingServiceProvider {
            public static CliRoutingData|null $data = null;

            #[Override]
            public static function publishData(ContainerContract $container): void
            {
                $container->setSingleton(CliRoutingData::class, self::$data = new CliRoutingData());
            }
        };

        $application = self::createStub(ApplicationContract::class);
        $application->method('getDebugMode')->willReturn(true);
        $this->container->setSingleton(ApplicationContract::class, $application);

        $provider::publishRouteCollection($this->container);

        self::assertNotNull($provider::$data);
        self::assertSame($provider::$data, $this->container->getSingleton(CliRoutingData::class));
    }

    /**
     * Get a provider of one controller and one route.
     */
    protected function provider(string $controller, string $route): CliRouteProviderContract
    {
        $provider = self::createStub(CliRouteProviderContract::class);
        $provider->method('getControllerClasses')->willReturn([$controller]);
        $provider->method('getRoutes')->willReturn([
            new Route(name: $route, description: 'description', handler: static fn (): null => null),
        ]);

        return $provider;
    }
}
