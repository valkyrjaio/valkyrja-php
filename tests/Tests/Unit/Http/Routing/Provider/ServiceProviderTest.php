<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Provider;

use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Attribute\Collector\Contract\CollectorContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Http\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Http\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Http\Middleware\Handler\SendingResponseHandler;
use Valkyrja\Http\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Collector\AttributeRouteCollector;
use Valkyrja\Http\Routing\Collector\Contract\RouteCollectorContract;
use Valkyrja\Http\Routing\Data\HttpRoutingData;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Factory\Contract\RoutingResponseFactoryContract;
use Valkyrja\Http\Routing\Factory\RoutingResponseFactory;
use Valkyrja\Http\Routing\Matcher\Contract\MatcherContract;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Routing\Processor\Contract\ProcessorContract;
use Valkyrja\Http\Routing\Processor\Processor;
use Valkyrja\Http\Routing\Provider\Contract\HttpRouteProviderContract;
use Valkyrja\Http\Routing\Provider\HttpRoutingServiceProvider;
use Valkyrja\Http\Routing\Url\Contract\UrlContract;
use Valkyrja\Http\Routing\Url\Url;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Reflection\Reflector\Contract\ReflectorContract;
use Valkyrja\Tests\Fixtures\Http\Routing\Provider\RouteProviderFixture;

/**
 * Test the ServiceProviderTest.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    /** @inheritDoc */
    protected static string $provider = HttpRoutingServiceProvider::class;

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(RouterContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteCollectionContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(MatcherContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(UrlContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RouteCollectorContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(ProcessorContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(RoutingResponseFactoryContract::class, new HttpRoutingServiceProvider()->publishers());
        self::assertArrayHasKey(HttpRoutingData::class, new HttpRoutingServiceProvider()->publishers());
    }

    public function testPublishRouter(): void
    {
        $container = $this->container;

        $container->setSingleton(RouteDispatchedHandlerContract::class, new RouteDispatchedHandler());
        $container->setSingleton(ThrowableCaughtHandlerContract::class, new ThrowableCaughtHandler());
        $container->setSingleton(RouteMatchedHandlerContract::class, new RouteMatchedHandler());
        $container->setSingleton(RouteNotMatchedHandlerContract::class, new RouteNotMatchedHandler());
        $container->setSingleton(SendingResponseHandlerContract::class, new SendingResponseHandler());
        $container->setSingleton(ResponseSentHandlerContract::class, new ResponseSentHandler());
        $container->setSingleton(RouteCollectionContract::class, self::createStub(RouteCollectionContract::class));
        $container->setSingleton(MatcherContract::class, self::createStub(MatcherContract::class));
        $container->setSingleton(ResponseFactoryContract::class, self::createStub(ResponseFactoryContract::class));

        self::assertFalse($container->has(RouterContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[RouterContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouterContract::class));
        self::assertTrue($container->isSingleton(RouterContract::class));
        self::assertInstanceOf(Router::class, $container->getSingleton(RouterContract::class));
    }

    public function testPublishCollectionWithCustomDataProvided(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $this->container->setSingleton(HttpRoutingData::class, new HttpRoutingData());
        $application->method('getDebugMode')->willReturn(false);

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(RouteCollection::class, $this->container->getSingleton(RouteCollectionContract::class));
    }

    public function testPublishCollectionWithData(): void
    {
        $container = $this->container;

        $path = '/route';
        $name = 'route';
        $data = new HttpRoutingData(
            routes: [
                $name => new Route(
                    $path,
                    $name,
                    handler: static fn (): null => null,
                ),
            ],
            paths: [
                'GET' => [$path => $name],
            ],
        );

        $container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $container->setSingleton(RouteCollectorContract::class, self::createStub(RouteCollectorContract::class));
        $container->setSingleton(HttpRoutingData::class, $data);
        $application->method('getDebugMode')->willReturn(false);

        self::assertFalse($container->has(RouteCollectionContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->isSingleton(RouteCollectionContract::class));
        self::assertInstanceOf(RouteCollection::class, $collection = $container->getSingleton(RouteCollectionContract::class));
        self::assertTrue($collection->hasPath($path, RequestMethod::ANY));
        self::assertTrue($collection->hasName($name));
    }

    public function testPublishCollectionWithoutData(): void
    {
        $this->container->register(new HttpRoutingServiceProvider());

        $container = $this->container;

        $container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $container->setSingleton(ProcessorContract::class, $processor = $this->createMock(ProcessorContract::class));
        $application->method('getDebugMode')->willReturn(false);

        self::assertTrue($container->has(RouteCollectionContract::class));

        $route = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $collector->expects($this->once())->method('getRoutes')->willReturn([$route]);

        $application->expects($this->once())->method('getHttpProviders')->willReturn([new RouteProviderFixture()]);
        $processor->expects($this->once())->method('route')->willReturnArgument(0);

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->isSingleton(RouteCollectionContract::class));
        self::assertInstanceOf(RouteCollection::class, $collection = $container->getSingleton(RouteCollectionContract::class));

        self::assertNotNull($collection->getByPath('/', RequestMethod::ANY));
        self::assertNotNull($collection->getByPath('/from-provider', RequestMethod::ANY));
    }

    public function testPublishCollectionWithoutDataDebugModeTrue(): void
    {
        $this->container->register(new HttpRoutingServiceProvider());

        $container = $this->container;

        $container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $container->setSingleton(ProcessorContract::class, $processor = $this->createMock(ProcessorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        self::assertTrue($container->has(RouteCollectionContract::class));

        $route = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $collector->expects($this->once())->method('getRoutes')->willReturn([$route]);

        $application->expects($this->once())->method('getHttpProviders')->willReturn([new RouteProviderFixture()]);
        $processor->expects($this->once())->method('route')->willReturnArgument(0);

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->isSingleton(RouteCollectionContract::class));
        self::assertInstanceOf(RouteCollection::class, $collection = $container->getSingleton(RouteCollectionContract::class));

        self::assertNotNull($collection->getByPath('/', RequestMethod::ANY));
        self::assertNotNull($collection->getByPath('/from-provider', RequestMethod::ANY));
    }

    public function testPublishCollectionWithoutRoutes(): void
    {
        $this->container->register(new HttpRoutingServiceProvider());

        $container = $this->container;

        $container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $container->setSingleton(RouteCollectorContract::class, $collector = $this->createMock(RouteCollectorContract::class));
        $container->setSingleton(ProcessorContract::class, $processor = $this->createMock(ProcessorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        self::assertTrue($container->has(RouteCollectionContract::class));

        $route = new Route(
            path: '/',
            name: 'route',
            handler: static fn (): null => null,
        );
        $collector->expects($this->never())->method('getRoutes')->willReturn([$route]);

        $application->expects($this->once())->method('getHttpProviders')->willReturn([]);
        $processor->expects($this->never())->method('route')->willReturnArgument(0);

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectionContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->isSingleton(RouteCollectionContract::class));
        self::assertInstanceOf(RouteCollection::class, $collection = $container->getSingleton(RouteCollectionContract::class));

        self::assertFalse($collection->hasPath('/', RequestMethod::ANY));
        self::assertFalse($collection->hasPath('/from-provider', RequestMethod::ANY));
    }

    public function testPublishMatcher(): void
    {
        $container = $this->container;

        $container->setSingleton(RouteCollectionContract::class, self::createStub(RouteCollectionContract::class));

        self::assertFalse($container->has(MatcherContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[MatcherContract::class];
        $callback($this->container);

        self::assertTrue($container->has(MatcherContract::class));
        self::assertTrue($container->isSingleton(MatcherContract::class));
        self::assertInstanceOf(Matcher::class, $container->getSingleton(MatcherContract::class));
    }

    public function testPublishUrl(): void
    {
        $container = $this->container;

        $container->setSingleton(RouteCollectionContract::class, self::createStub(RouteCollectionContract::class));
        $container->setSingleton(MatcherContract::class, self::createStub(MatcherContract::class));
        $container->setSingleton(ServerRequestContract::class, self::createStub(ServerRequestContract::class));

        self::assertFalse($container->has(UrlContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[UrlContract::class];
        $callback($this->container);

        self::assertTrue($container->has(UrlContract::class));
        self::assertTrue($container->isSingleton(UrlContract::class));
        self::assertInstanceOf(Url::class, $container->getSingleton(UrlContract::class));
    }

    public function testPublishAttributesCollector(): void
    {
        $container = $this->container;

        $container->setSingleton(CollectorContract::class, self::createStub(CollectorContract::class));
        $container->setSingleton(ReflectorContract::class, self::createStub(ReflectorContract::class));
        $container->setSingleton(ProcessorContract::class, self::createStub(ProcessorContract::class));

        self::assertFalse($container->has(RouteCollectorContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectorContract::class));
        self::assertTrue($container->isSingleton(RouteCollectorContract::class));
        self::assertInstanceOf(AttributeRouteCollector::class, $container->getSingleton(RouteCollectorContract::class));
    }

    public function testPublishAttributesCollectorWithoutAttributesOrReflector(): void
    {
        $container = $this->container;

        $container->setSingleton(ProcessorContract::class, self::createStub(ProcessorContract::class));

        self::assertFalse($container->has(RouteCollectorContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[RouteCollectorContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RouteCollectorContract::class));
        self::assertTrue($container->isSingleton(RouteCollectorContract::class));
        self::assertInstanceOf(AttributeRouteCollector::class, $container->getSingleton(RouteCollectorContract::class));
    }

    public function testPublishProcessor(): void
    {
        $container = $this->container;

        self::assertFalse($container->has(ProcessorContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[ProcessorContract::class];
        $callback($this->container);

        self::assertTrue($container->has(ProcessorContract::class));
        self::assertTrue($container->isSingleton(ProcessorContract::class));
        self::assertInstanceOf(Processor::class, $container->getSingleton(ProcessorContract::class));
    }

    public function testPublishResponseFactory(): void
    {
        $container = $this->container;

        $container->setSingleton(UrlContract::class, self::createStub(UrlContract::class));
        $container->setSingleton(ResponseFactoryContract::class, self::createStub(ResponseFactoryContract::class));

        self::assertFalse($container->has(RoutingResponseFactoryContract::class));

        $callback = new HttpRoutingServiceProvider()->publishers()[RoutingResponseFactoryContract::class];
        $callback($this->container);

        self::assertTrue($container->has(RoutingResponseFactoryContract::class));
        self::assertTrue($container->isSingleton(RoutingResponseFactoryContract::class));
        self::assertInstanceOf(RoutingResponseFactory::class, $container->getSingleton(RoutingResponseFactoryContract::class));
    }

    public function testPublishDataReadsEachControllerAndRouteOfEachProvider(): void
    {
        $first  = self::createStub(HttpRouteProviderContract::class);
        $second = self::createStub(HttpRouteProviderContract::class);

        $first->method('getControllerClasses')->willReturn(['First', 'Second']);
        $first->method('getRoutes')->willReturn([new Route(path: '/one', name: 'one', handler: static fn (): null => null)]);
        $second->method('getControllerClasses')->willReturn(['Third']);
        $second->method('getRoutes')->willReturn([new Route(path: '/two', name: 'two', handler: static fn (): null => null)]);

        $application = self::createStub(ApplicationContract::class);
        $collector   = $this->createMock(RouteCollectorContract::class);

        $application->method('getHttpProviders')->willReturn([$first, $second]);
        $collector->expects($this->once())->method('getRoutes')->with('First', 'Second', 'Third')->willReturn([]);

        $this->container->setSingleton(ApplicationContract::class, $application);
        $this->container->setSingleton(RouteCollectorContract::class, $collector);
        $this->container->setSingleton(ProcessorContract::class, new Processor());
        $this->container->setSingleton(RouteCollectionContract::class, $collection = new RouteCollection());

        HttpRoutingServiceProvider::publishData($this->container);

        self::assertTrue($collection->hasName('one'));
        self::assertTrue($collection->hasName('two'));
    }
}
