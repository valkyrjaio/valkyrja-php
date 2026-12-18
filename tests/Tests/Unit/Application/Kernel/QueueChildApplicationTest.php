<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Kernel;

use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Kernel\Contract\QueueApplicationContract;
use Valkyrja\Application\Kernel\QueueChildApplication;
use Valkyrja\Application\Kernel\QueueValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Queue child application.
 */
final class QueueChildApplicationTest extends TestCase
{
    public function testGetQueueProvidersDelegatesToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new QueueValkyrja(
            container: $parentContainer,
            config: new Config(providers: [new QueueRouteComponentProviderFixture()])
        );
        $child = new QueueChildApplication($parent, new NativeChildContainer($parentContainer));

        self::assertInstanceOf(QueueApplicationContract::class, $child);
        // A non-empty list, so a child that answered on its own would fail this.
        self::assertSame([QueueRouteProviderFixture::class], $child->getQueueProviders());
        self::assertSame($parent->getQueueProviders(), $child->getQueueProviders());
    }

    public function testSharedOperationsDelegateToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new QueueValkyrja(container: $parentContainer, config: new Config(environment: 'testing'));
        $child           = new QueueChildApplication($parent, $childContainer = new NativeChildContainer($parentContainer));

        self::assertSame($childContainer, $child->getContainer());
        self::assertSame('testing', $child->getEnvironment());
    }
}
