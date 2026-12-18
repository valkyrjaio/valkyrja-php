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
use Valkyrja\Application\Kernel\Contract\HttpApplicationContract;
use Valkyrja\Application\Kernel\HttpChildApplication;
use Valkyrja\Application\Kernel\HttpValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Http child application.
 */
final class HttpChildApplicationTest extends TestCase
{
    public function testGetHttpProvidersDelegatesToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new HttpValkyrja(
            container: $parentContainer,
            config: new Config(providers: [new HttpRouteComponentProviderFixture()])
        );
        $child = new HttpChildApplication($parent, new NativeChildContainer($parentContainer));

        self::assertInstanceOf(HttpApplicationContract::class, $child);
        // A non-empty list, so a child that answered on its own would fail this.
        self::assertSame([HttpRouteProviderFixture::class], $child->getHttpProviders());
        self::assertSame($parent->getHttpProviders(), $child->getHttpProviders());
    }

    public function testSharedOperationsDelegateToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new HttpValkyrja(container: $parentContainer, config: new Config(environment: 'testing'));
        $child           = new HttpChildApplication($parent, $childContainer = new NativeChildContainer($parentContainer));

        self::assertSame($childContainer, $child->getContainer());
        self::assertSame('testing', $child->getEnvironment());
    }
}
