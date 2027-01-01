<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Middleware\Provider;

use ReflectionProperty;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Middleware\Handler\InputReceivedHandler;
use Valkyrja\Cli\Middleware\Handler\ProcessExitingHandler;
use Valkyrja\Cli\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Cli\Middleware\Provider\CliMiddlewareServiceProvider;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    /** @inheritDoc */
    protected static string $provider = CliMiddlewareServiceProvider::class;

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(InputReceivedHandlerContract::class, new CliMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(ThrowableCaughtHandlerContract::class, new CliMiddlewareServiceProvider()->publishers());
        self::assertArrayHasKey(ProcessExitingHandlerContract::class, new CliMiddlewareServiceProvider()->publishers());
    }

    public function testPublishInputReceivedHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliMiddlewareServiceProvider()->publishers()[InputReceivedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            InputReceivedHandler::class,
            $this->container->getSingleton(InputReceivedHandlerContract::class)
        );
    }

    public function testPublishInputReceivedHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(inputReceivedMiddleware: ['test']));

        $callback = new CliMiddlewareServiceProvider()->publishers()[InputReceivedHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            InputReceivedHandler::class,
            $handler = $this->container->getSingleton(InputReceivedHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }

    public function testPublishThrowableCaughtHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliMiddlewareServiceProvider()->publishers()[ThrowableCaughtHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ThrowableCaughtHandler::class,
            $this->container->getSingleton(ThrowableCaughtHandlerContract::class)
        );
    }

    public function testPublishThrowableCaughtHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(throwableCaughtMiddleware: ['test']));

        $callback = new CliMiddlewareServiceProvider()->publishers()[ThrowableCaughtHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ThrowableCaughtHandler::class,
            $handler = $this->container->getSingleton(ThrowableCaughtHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }

    public function testPublishProcessExitingHandler(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig());

        $callback = new CliMiddlewareServiceProvider()->publishers()[ProcessExitingHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ProcessExitingHandler::class,
            $this->container->getSingleton(ProcessExitingHandlerContract::class)
        );
    }

    public function testPublishProcessExitingHandlerWithCustomConfig(): void
    {
        $this->container->setSingleton(CliConfigContract::class, new CliConfig(processExitingMiddleware: ['test']));

        $callback = new CliMiddlewareServiceProvider()->publishers()[ProcessExitingHandlerContract::class];
        $callback($this->container);

        self::assertInstanceOf(
            ProcessExitingHandler::class,
            $handler = $this->container->getSingleton(ProcessExitingHandlerContract::class)
        );

        $reflection = new ReflectionProperty($handler, 'middleware');
        $middleware = $reflection->getValue($handler);

        self::assertSame(['test'], $middleware);
    }
}
