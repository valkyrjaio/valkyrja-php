<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Application\Entry;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Entry\Abstract\App as AbstractApp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract as CliApplicationContract;
use Valkyrja\Cli\Application\Kernel\Valkyrja;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Input\Factory\InputFactory;
use Valkyrja\Cli\Server\Handler\Contract\InputHandlerContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

class App extends AbstractApp
{
    /**
     * Run the cli app.
     */
    public static function run(CliConfigContract $config): void
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        $handler = $container->getSingleton(InputHandlerContract::class);
        $input   = static::getInput(config: $config);
        $handler->run($input);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): CliApplicationContract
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

        if ($app instanceof CliApplicationContract) {
            $container->setSingleton(CliApplicationContract::class, $app);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function bindConfig(ConfigContract $config, ContainerContract $container): void
    {
        parent::bindConfig($config, $container);

        if ($config instanceof CliConfigContract) {
            $container->setSingleton(CliConfigContract::class, $config);
        }
    }

    /**
     * Get the input.
     */
    public static function getInput(CliConfigContract $config): InputContract
    {
        /** @var non-empty-string[] $args */
        $args = $_SERVER['argv'] ?? [];

        /** @var non-empty-string $applicationName */
        $applicationName = $config->applicationName;

        $input = InputFactory::fromGlobals(
            args: $args,
            applicationName: $applicationName,
            commandName: $config->defaultCommandName,
        );

        return $input;
    }
}
