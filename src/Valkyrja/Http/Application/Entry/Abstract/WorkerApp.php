<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Entry\Abstract\App;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Kernel\ChildApplication;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract as HttpApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;

abstract class WorkerApp extends App
{
    /**
     * Bootstrap the application once at worker startup.
     *
     * Call this once before the worker request loop begins. The returned
     * ApplicationContract is frozen after this call — its container must not
     * be written to again. Pass it to handle() for every subsequent request.
     */
    public static function bootstrap(HttpConfigContract $config): ApplicationContract
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        // Force-resolve services that must live in the parent's frozen map.
        // Anything not resolved here will be created fresh per request in the
        // child container, which is correct but incurs creation cost each time.
        static::bootstrapParentServices($app);

        return $app;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): HttpApplicationContract
    {
        return new Valkyrja(
            container: $container,
            config: $config,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function bindApplication(ApplicationContract $app, ContainerContract $container): void
    {
        parent::bindApplication($app, $container);

        if ($app instanceof HttpApplicationContract) {
            $container->setSingleton(HttpApplicationContract::class, $app);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function bindConfig(ConfigContract $config, ContainerContract $container): void
    {
        parent::bindConfig($config, $container);

        if ($config instanceof HttpConfigContract) {
            $container->setSingleton(HttpConfigContract::class, $config);
        }
    }

    /**
     * Handle a single request using an isolated child application.
     *
     * Creates a child application and container for the request, sets the
     * request-scoped singletons on the child, dispatches the request, then
     * discards the child. The parent application is never mutated.
     */
    public static function handle(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): void
    {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        static::handleRequest($childContainer, $request);
    }

    /**
     * Get a child application for the request.
     */
    public static function getChildApplication(ApplicationContract $app, ContainerContract $container): HttpApplicationContract
    {
        return new ChildApplication($app, $container);
    }

    /**
     * Get a child container for the request.
     */
    public static function getChildContainer(ApplicationContract $app, ContainerData $data): ContainerContract
    {
        $parent = $app->getContainer();

        return new ChildContainer($parent, $data);
    }

    /**
     * Bootstrap a child container with the request-scoped singletons.
     */
    public static function bootstrapChildContainer(HttpApplicationContract $app, ContainerContract $container): void
    {
        $container->setSingleton(ApplicationContract::class, $app);
        $container->setSingleton(HttpApplicationContract::class, $app);
        $container->setSingleton(ContainerContract::class, $container);
    }

    /**
     * Handle a single request.
     */
    public static function handleRequest(ContainerContract $container, ServerRequestContract $request): void
    {
        $handler = $container->getSingleton(RequestHandlerContract::class);
        $handler->run($request);
    }

    /**
     * Get the current request.
     */
    public static function getRequest(): ServerRequestContract
    {
        return RequestFactory::fromGlobals();
    }

    /**
     * Force-resolve services that must be pre-built in the parent container.
     *
     * Override in subclasses to eagerly resolve additional services (e.g. the
     * route matcher) so they are cached in the frozen parent rather than being
     * re-created on every request's child container.
     */
    public static function bootstrapParentServices(ApplicationContract $app): void
    {
        // Subclasses may force-resolve expensive shared services here, e.g.:
        $app->getContainer()->getSingleton(RouteCollectionContract::class);
    }
}
