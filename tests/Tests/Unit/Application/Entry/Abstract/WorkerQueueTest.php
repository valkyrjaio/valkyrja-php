<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\Abstract;

use Valkyrja\Application\Entry\Abstract\WorkerQueue;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Application\Kernel\QueueChildApplication;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the job-scoped child of the WorkerQueue entry.
 */
final class WorkerQueueTest extends TestCase
{
    public function testGetChildApplicationWrapsTheParentInAQueueChild(): void
    {
        $container = new Container();

        $child = WorkerQueue::getChildApplication(self::createStub(QueueApplicationContract::class), $container);

        self::assertInstanceOf(QueueChildApplication::class, $child);
        self::assertSame($container, $child->getContainer());
    }

    public function testTheChildContainerBindsTheChildApplicationUnderBothContracts(): void
    {
        $parent    = self::createStub(QueueApplicationContract::class);
        $container = new Container();
        $child     = WorkerQueue::getChildApplication($parent, $container);

        WorkerQueue::bootstrapChildContainer($child, $container);

        self::assertSame($child, $container->getSingleton(ApplicationContract::class));
        self::assertSame($child, $container->getSingleton(QueueApplicationContract::class));
        self::assertNotSame($parent, $container->getSingleton(QueueApplicationContract::class));
        self::assertSame($container, $container->getSingleton(ContainerContract::class));
    }
}
