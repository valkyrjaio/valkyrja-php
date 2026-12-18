<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Entry;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Application\Entry\Abstract\App;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Application\Kernel\GrpcValkyrja;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Grpc\Message\Call\Contract\ServiceCallContract;
use Valkyrja\Grpc\Message\Response\Contract\ServiceResponseContract;
use Valkyrja\Grpc\Server\Handler\Contract\ServiceHandlerContract;

class Grpc extends App
{
    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): GrpcApplicationContract
    {
        return new GrpcValkyrja(
            container: $container,
            config: $config,
        );
    }

    /**
     * Bootstrap the application from the given gRPC configuration.
     */
    public static function bootstrap(GrpcConfigContract $config): ApplicationContract
    {
        $app = static::start(
            config: $config,
        );

        static::bootstrapThrowableHandler($app, $app->getContainer());

        return $app;
    }

    /**
     * Bootstrap and handle a single call, returning the response after the full pipeline
     * (including ResponseSent).
     */
    public static function handle(GrpcConfigContract $config, ServiceCallContract $call): ServiceResponseContract
    {
        $app       = static::bootstrap($config);
        $container = $app->getContainer();

        $handler = $container->getSingleton(ServiceHandlerContract::class);

        $response = $handler->run($call);

        $handler->terminate($call, $response);

        return $response;
    }
}
