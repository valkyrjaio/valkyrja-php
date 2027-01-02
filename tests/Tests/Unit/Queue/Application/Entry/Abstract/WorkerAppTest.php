<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Queue\Application\Kernel\ChildApplication;
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract as QueueApplicationContract;
use Valkyrja\Queue\Application\Kernel\Valkyrja;
use Valkyrja\Queue\Client\Manager\Contract\ClientContract;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class WorkerAppTest extends TestCase
{
    public function testBootstrapPreparesWhatEachJobShares(): void
    {
        $entry = new class extends WorkerApp {
            /** @var ApplicationContract[] */
            public static array $bootstrapped = [];

            #[Override]
            public static function bootstrapThrowableHandler(ApplicationContract $app, ContainerContract $container): void
            {
                self::$bootstrapped[] = $app;
            }

            #[Override]
            public static function settle(JobContract $job, JobResult $result, ClientContract $client): void
            {
            }
        };

        $app = $entry::bootstrap(new QueueConfig(dir: Directory::$basePath));

        self::assertSame([$app], $entry::$bootstrapped);
        // A child container would otherwise build the routes again for each job
        self::assertTrue($app->getContainer()->isSingletonInstance(RouteCollectionContract::class));
        self::assertInstanceOf(Valkyrja::class, $app);
        self::assertSame($app, $app->getContainer()->getSingleton(QueueApplicationContract::class));
    }

    public function testEachJobRunsInItsOwnContainer(): void
    {
        $entry = new class extends WorkerApp {
            /** @var ContainerContract[] */
            public static array $containers = [];

            #[Override]
            public static function handleJob(ContainerContract $container, JobContract $job, ClientContract $client): void
            {
                self::$containers[] = $container;
            }

            #[Override]
            public static function settle(JobContract $job, JobResult $result, ClientContract $client): void
            {
            }
        };

        $app    = $entry::bootstrap(new QueueConfig(dir: Directory::$basePath));
        $parent = $app->getContainer();
        $data   = $parent->getSingleton(ContainerData::class);

        $entry::handle($app, $data, new Job(name: 'first'), new InMemoryClient());
        $entry::handle($app, $data, new Job(name: 'second'), new InMemoryClient());

        self::assertCount(2, $entry::$containers);
        self::assertNotSame($entry::$containers[0], $entry::$containers[1]);

        foreach ($entry::$containers as $container) {
            self::assertNotSame($parent, $container);
            self::assertSame($container, $container->getSingleton(ContainerContract::class));
            self::assertSame($container, $container->getSingleton(ApplicationContract::class)->getContainer());
            self::assertInstanceOf(ChildApplication::class, $container->getSingleton(QueueApplicationContract::class));
            self::assertSame($container->getSingleton(ApplicationContract::class), $container->getSingleton(QueueApplicationContract::class));
        }
    }
}
