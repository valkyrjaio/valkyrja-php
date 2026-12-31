<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Entry\Abstract\App as AbstractApp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract as HttpApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;

class App extends AbstractApp
{
    /**
     * Run the http app.
     */
    public static function run(HttpConfigContract $config): void
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        $handler = $container->getSingleton(RequestHandlerContract::class);
        $request = static::getRequest();
        $handler->run($request);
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
     * Get the request.
     */
    public static function getRequest(): ServerRequestContract
    {
        return RequestFactory::fromGlobals();
    }
}
