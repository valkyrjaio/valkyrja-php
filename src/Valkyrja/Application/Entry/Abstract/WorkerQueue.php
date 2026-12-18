<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Application\Kernel\QueueChildApplication;
use Valkyrja\Application\Kernel\QueueValkyrja;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Client\Manager\Contract\ClientContract;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Queue\Server\Handler\Contract\JobHandlerContract;

abstract class WorkerQueue extends App
{
    /**
     * @inheritDoc
     */
    #[Override]
    public static function getApplication(ContainerContract $container, ConfigContract $config): QueueApplicationContract
    {
        return new QueueValkyrja(
            container: $container,
            config: $config,
        );
    }

    /**
     * Bootstrap the application once at worker startup.
     *
     * The returned application is frozen after this call — its container must
     * not be written to again. Pass it to handle() for every subsequent job.
     */
    public static function bootstrap(QueueConfigContract $config): QueueApplicationContract
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        // Force-resolve services that must live in the parent's frozen map.
        static::bootstrapParentServices($app);

        return $container->getSingleton(QueueApplicationContract::class);
    }

    /**
     * Handle a single job using an isolated child application.
     */
    public static function handle(
        QueueApplicationContract $app,
        ContainerData $data,
        JobContract $job,
        ClientContract $client,
    ): void {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        static::handleJob($childContainer, $job, $client);
    }

    /**
     * Get a child application for the job.
     */
    public static function getChildApplication(QueueApplicationContract $app, ContainerContract $container): QueueApplicationContract
    {
        return new QueueChildApplication($app, $container);
    }

    /**
     * Get a child container for the job.
     */
    public static function getChildContainer(ApplicationContract $app, ContainerData $data): ContainerContract
    {
        $parent = $app->getContainer();

        return new ChildContainer($parent, $data);
    }

    /**
     * Bootstrap a child container with the job-scoped singletons.
     */
    public static function bootstrapChildContainer(QueueApplicationContract $app, ContainerContract $container): void
    {
        $container->setSingleton(ApplicationContract::class, $app);
        $container->setSingleton(QueueApplicationContract::class, $app);
        $container->setSingleton(ContainerContract::class, $container);
    }

    /**
     * Handle a single job, settling the outcome between the two always-run stages.
     */
    public static function handleJob(
        ContainerContract $container,
        JobContract $job,
        ClientContract $client,
    ): void {
        $handler = $container->getSingleton(JobHandlerContract::class);

        $result = $handler->run($job);

        static::settle($job, $result, $client);

        $handler->resultSettled($job, $result);
    }

    /**
     * Force-resolve services that must be pre-built in the parent container.
     *
     * Override in subclasses to eagerly resolve additional services so they are
     * cached in the frozen parent rather than re-created per job.
     */
    public static function bootstrapParentServices(ApplicationContract $app): void
    {
        $app->getContainer()->getSingleton(RouteCollectionContract::class);
    }

    /**
     * Settle an outcome with the processor.
     *
     * A processor with native redelivery translates the outcome into its own
     * signal. A processor without one re-publishes the job through the client.
     */
    abstract public static function settle(JobContract $job, JobResult $result, ClientContract $client): void;
}
