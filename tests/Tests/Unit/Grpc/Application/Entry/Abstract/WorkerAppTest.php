<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Grpc\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Grpc\Application\Data\GrpcConfig;
use Valkyrja\Grpc\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Grpc\Application\Kernel\ChildApplication;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract as GrpcApplicationContract;
use Valkyrja\Grpc\Application\Kernel\Valkyrja;
use Valkyrja\Grpc\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class WorkerAppTest extends TestCase
{
    private WorkerApp $worker;
    private GrpcConfig $config;
    private ApplicationContract $app;

    #[Override]
    protected function setUp(): void
    {
        $this->worker = new class extends WorkerApp {};
        $this->config = new GrpcConfig(dir: Directory::$basePath);
        $this->app    = $this->worker::bootstrap($this->config);
    }

    public function testBootstrapBindsTheGrpcApplicationUnderBothContracts(): void
    {
        $container = $this->app->getContainer();

        self::assertInstanceOf(Valkyrja::class, $this->app);
        self::assertSame($this->app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($this->app, $container->getSingleton(GrpcApplicationContract::class));
        self::assertSame($this->config, $container->getSingleton(GrpcConfigContract::class));
    }

    public function testBootstrapResolvesTheRouteCollectionInTheParent(): void
    {
        self::assertTrue($this->app->getContainer()->isSingletonInstance(RouteCollectionContract::class));
    }

    public function testTheChildContainerResolvesTheChildUnderBothContracts(): void
    {
        $container = $this->worker::getChildContainer($this->app, $this->app->getContainer()->getData());
        $child     = $this->worker::getChildApplication($this->app, $container);

        $this->worker::bootstrapChildContainer($child, $container);

        self::assertInstanceOf(ChildApplication::class, $child);
        self::assertSame($container, $child->getContainer());
        self::assertSame($child, $container->getSingleton(ApplicationContract::class));
        self::assertSame($child, $container->getSingleton(GrpcApplicationContract::class));
        self::assertSame($container, $container->getSingleton(ContainerContract::class));
        self::assertSame($this->app, $this->app->getContainer()->getSingleton(GrpcApplicationContract::class));
    }
}
