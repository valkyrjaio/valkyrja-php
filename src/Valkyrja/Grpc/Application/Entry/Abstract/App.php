<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Entry\Abstract\App as AbstractApp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract as GrpcApplicationContract;
use Valkyrja\Grpc\Application\Kernel\Valkyrja;

abstract class App extends AbstractApp
{
    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): GrpcApplicationContract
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

        if ($app instanceof GrpcApplicationContract) {
            $container->setSingleton(GrpcApplicationContract::class, $app);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function bindConfig(ConfigContract $config, ContainerContract $container): void
    {
        parent::bindConfig($config, $container);

        if ($config instanceof GrpcConfigContract) {
            $container->setSingleton(GrpcConfigContract::class, $config);
        }
    }
}
