<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Middleware\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionProperty;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Middleware\Handler\RouteDispatchedHandler;
use Valkyrja\Http\Middleware\Handler\RouteMatchedHandler;
use Valkyrja\Http\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Http\Middleware\Handler\SendingResponseHandler;
use Valkyrja\Http\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareServiceProvider;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_keys;
use function array_map;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    use VectorTrait;

    /** @inheritDoc */
    protected static string $provider = HttpMiddlewareServiceProvider::class;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishersVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.provider.http-middleware-service-provider.publishers');
    }

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(RequestReceivedHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(ThrowableCaughtHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(RouteMatchedHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(RouteNotMatchedHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(RouteDispatchedHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(SendingResponseHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(ResponseSentHandlerContract::class, new HttpMiddlewareServiceProvider()->publishers());
    }

    public function testPublishRequestReceivedHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RequestReceivedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RequestReceivedHandler::class,
            $this->container->getSingleton(RequestReceivedHandlerContract::class)
        );
    }

    public function testPublishRequestReceivedHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(requestReceivedMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RequestReceivedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RequestReceivedHandler::class,
            $handler = $this->container->getSingleton(RequestReceivedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->requestReceivedMiddleware, $middleware);
    }

    public function testPublishRouteDispatchedHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );
    }

    public function testPublishRouteDispatchedHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(routeDispatchedMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteDispatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteDispatchedHandler::class,
            $handler = $this->container->getSingleton(RouteDispatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->routeDispatchedMiddleware, $middleware);
    }

    public function testPublishThrowableCaughtHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[ThrowableCaughtHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ThrowableCaughtHandler::class,
            $this->container->getSingleton(ThrowableCaughtHandlerContract::class)
        );
    }

    public function testPublishThrowableCaughtHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(throwableCaughtMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[ThrowableCaughtHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ThrowableCaughtHandler::class,
            $handler = $this->container->getSingleton(ThrowableCaughtHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->throwableCaughtMiddleware, $middleware);
    }

    public function testPublishRouteMatchedHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteMatchedHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(routeMatchedMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->routeMatchedMiddleware, $middleware);
    }

    public function testPublishRouteNotMatchedHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );
    }

    public function testPublishRouteNotMatchedHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(routeNotMatchedMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[RouteNotMatchedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            RouteNotMatchedHandler::class,
            $handler = $this->container->getSingleton(RouteNotMatchedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->routeNotMatchedMiddleware, $middleware);
    }

    public function testPublishSendingResponseHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[SendingResponseHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            SendingResponseHandler::class,
            $this->container->getSingleton(SendingResponseHandlerContract::class)
        );
    }

    public function testPublishSendingResponseHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(sendingResponseMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[SendingResponseHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            SendingResponseHandler::class,
            $handler = $this->container->getSingleton(SendingResponseHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->sendingResponseMiddleware, $middleware);
    }

    public function testPublishResponseSentHandler(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, new HttpConfig());

        $callback = new HttpMiddlewareServiceProvider()->publishers()[ResponseSentHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ResponseSentHandler::class,
            $this->container->getSingleton(ResponseSentHandlerContract::class)
        );
    }

    public function testPublishResponseSentHandlerWithConfig(): void
    {
        $this->container->setSingleton(HttpConfigContract::class, $config = new HttpConfig(responseSentMiddleware: ['test']));

        $callback = new HttpMiddlewareServiceProvider()->publishers()[ResponseSentHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ResponseSentHandler::class,
            $handler = $this->container->getSingleton(ResponseSentHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame($config->responseSentMiddleware, $middleware);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishersVectors')]
    public function testPublishersVectors(array $case): void
    {
        self::assertVectorSet($case, static fn (): array => array_map(
            static fn (string $binding): string => new ReflectionClass($binding)->getShortName(),
            array_keys(new HttpMiddlewareServiceProvider()->publishers())
        ));
    }
}
