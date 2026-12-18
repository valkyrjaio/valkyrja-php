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
use Valkyrja\Application\Kernel\Contract\GrpcApplicationContract;
use Valkyrja\Application\Kernel\GrpcChildApplication;
use Valkyrja\Application\Kernel\GrpcValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Grpc child application.
 */
final class GrpcChildApplicationTest extends TestCase
{
    public function testGetGrpcProvidersDelegatesToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new GrpcValkyrja(
            container: $parentContainer,
            config: new Config(providers: [new GrpcRouteComponentProviderFixture()])
        );
        $child = new GrpcChildApplication($parent, new NativeChildContainer($parentContainer));

        self::assertInstanceOf(GrpcApplicationContract::class, $child);
        // A non-empty list, so a child that answered on its own would fail this.
        self::assertSame([GrpcRouteProviderFixture::class], $child->getGrpcProviders());
        self::assertSame($parent->getGrpcProviders(), $child->getGrpcProviders());
    }

    public function testSharedOperationsDelegateToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new GrpcValkyrja(container: $parentContainer, config: new Config(environment: 'testing'));
        $child           = new GrpcChildApplication($parent, $childContainer = new NativeChildContainer($parentContainer));

        self::assertSame($childContainer, $child->getContainer());
        self::assertSame('testing', $child->getEnvironment());
    }
}
