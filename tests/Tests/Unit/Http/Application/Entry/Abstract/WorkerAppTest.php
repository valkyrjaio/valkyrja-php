<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\Abstract;

use Override;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Application\Kernel\ChildApplication;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract as HttpApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Tests\Fixtures\Container\SingletonFixture;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\WorkerAppFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test WorkerApp: parent bootstrapped once, children created per request,
 * no state leaks from child to parent or between siblings.
 */
final class WorkerAppTest extends TestCase
{
    private ApplicationContract $app;

    private ContainerData $data;

    private ServerRequest $request;

    protected function setUp(): void
    {
        WorkerAppFixture::reset();

        $this->app     = WorkerAppFixture::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $this->data    = $this->app->getContainer()->getData();
        $this->request = new ServerRequest();
    }

    // -----------------------------------------------------------------------
    // bootstrap() — called once before the request loop
    // -----------------------------------------------------------------------

    public function testBootstrapReturnsApplicationContract(): void
    {
        self::assertInstanceOf(ApplicationContract::class, $this->app);
    }

    public function testBootstrapCallsBootstrapParentServicesExactlyOnce(): void
    {
        self::assertSame(1, WorkerAppFixture::$bootstrapParentServicesCallCount);
    }

    public function testBootstrapDoesNotCreateAnyChildren(): void
    {
        self::assertCount(0, WorkerAppFixture::$childContainers);
        self::assertCount(0, WorkerAppFixture::$childApplications);
    }

    public function testParentContainerIsRegisteredAsSingleton(): void
    {
        $container = $this->app->getContainer();

        self::assertSame($container, $container->getSingleton(ContainerContract::class));
    }

    public function testParentApplicationIsRegisteredAsSingleton(): void
    {
        $container = $this->app->getContainer();

        self::assertSame($this->app, $container->getSingleton(ApplicationContract::class));
    }

    public function testParentApplicationIsTheHttpApplicationUnderBothContracts(): void
    {
        $container = $this->app->getContainer();

        self::assertInstanceOf(Valkyrja::class, $this->app);
        self::assertSame($this->app, $container->getSingleton(HttpApplicationContract::class));
        self::assertSame($this->app, $container->getSingleton(ApplicationContract::class));
    }

    public function testParentConfigIsRegisteredUnderTheHttpConfigContract(): void
    {
        $container = $this->app->getContainer();

        self::assertInstanceOf(HttpConfig::class, $container->getSingleton(HttpConfigContract::class));
        self::assertSame($container->getSingleton(HttpConfig::class), $container->getSingleton(HttpConfigContract::class));
    }

    // -----------------------------------------------------------------------
    // handle() — one child created per request
    // -----------------------------------------------------------------------

    public function testHandleCreatesOneChildContainerPerRequest(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertCount(3, WorkerAppFixture::$childContainers);
    }

    public function testHandleCreatesOneChildApplicationPerRequest(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertCount(3, WorkerAppFixture::$childApplications);
    }

    public function testEachHandleProducesADistinctChildContainer(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertNotSame(
            WorkerAppFixture::$childContainers[0],
            WorkerAppFixture::$childContainers[1]
        );
    }

    public function testEachHandleProducesADistinctChildApplication(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertNotSame(
            WorkerAppFixture::$childApplications[0],
            WorkerAppFixture::$childApplications[1]
        );
    }

    // -----------------------------------------------------------------------
    // Child container setup — request-scoped singletons
    // -----------------------------------------------------------------------

    public function testChildContainerHasApplicationContractSingleton(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child = WorkerAppFixture::$childContainers[0];

        self::assertTrue($child->isSingletonInstance(ApplicationContract::class));
    }

    public function testChildContainerHasContainerContractSingleton(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child = WorkerAppFixture::$childContainers[0];

        self::assertTrue($child->isSingletonInstance(ContainerContract::class));
    }

    public function testChildApplicationContractIsChildApplication(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child    = WorkerAppFixture::$childContainers[0];
        $childApp = $child->getSingleton(ApplicationContract::class);

        self::assertInstanceOf(ChildApplication::class, $childApp);
    }

    public function testChildContainerResolvesTheChildUnderBothContracts(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child    = WorkerAppFixture::$childContainers[0];
        $childApp = WorkerAppFixture::$childApplications[0];

        self::assertSame($childApp, $child->getSingleton(ApplicationContract::class));
        self::assertSame($childApp, $child->getSingleton(HttpApplicationContract::class));
        self::assertNotSame($this->app, $child->getSingleton(HttpApplicationContract::class));
        self::assertSame($this->app, $this->app->getContainer()->getSingleton(HttpApplicationContract::class));
    }

    public function testChildContainerContractIsChildContainer(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child = WorkerAppFixture::$childContainers[0];

        self::assertSame($child, $child->getSingleton(ContainerContract::class));
    }

    public function testChildApplicationIsNotParentApplication(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $childApp = WorkerAppFixture::$childApplications[0];

        self::assertNotSame($this->app, $childApp);
    }

    // -----------------------------------------------------------------------
    // No leaking — parent unchanged after handle()
    // -----------------------------------------------------------------------

    public function testParentApplicationContractUnchangedAfterHandle(): void
    {
        $parentContainer = $this->app->getContainer();
        $before          = $parentContainer->getSingleton(ApplicationContract::class);

        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertSame($before, $parentContainer->getSingleton(ApplicationContract::class));
        self::assertSame($this->app, $parentContainer->getSingleton(ApplicationContract::class));
    }

    public function testParentContainerContractUnchangedAfterHandle(): void
    {
        $parentContainer = $this->app->getContainer();
        $before          = $parentContainer->getSingleton(ContainerContract::class);

        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertSame($before, $parentContainer->getSingleton(ContainerContract::class));
        self::assertSame($parentContainer, $parentContainer->getSingleton(ContainerContract::class));
    }

    public function testChildSingletonDoesNotLeakToParent(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child    = WorkerAppFixture::$childContainers[0];
        $instance = new SingletonFixture();
        $child->setSingleton(SingletonFixture::class, $instance);

        self::assertFalse($this->app->getContainer()->isSingletonInstance(SingletonFixture::class));
    }

    // -----------------------------------------------------------------------
    // No leaking — child state does not reach sibling children
    // -----------------------------------------------------------------------

    public function testChildSingletonDoesNotLeakToSiblingChild(): void
    {
        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        $child1   = WorkerAppFixture::$childContainers[0];
        $child2   = WorkerAppFixture::$childContainers[1];
        $instance = new SingletonFixture();
        $child1->setSingleton(SingletonFixture::class, $instance);

        self::assertFalse($child2->isSingletonInstance(SingletonFixture::class));
    }

    public function testBootstrapParentServicesNotCalledAgainOnHandle(): void
    {
        $countAfterBootstrap = WorkerAppFixture::$bootstrapParentServicesCallCount;

        WorkerAppFixture::handle($this->app, $this->data, $this->request);
        WorkerAppFixture::handle($this->app, $this->data, $this->request);

        self::assertSame($countAfterBootstrap, WorkerAppFixture::$bootstrapParentServicesCallCount);
    }

    // -----------------------------------------------------------------------
    // run() — faux worker loop
    // -----------------------------------------------------------------------

    public function testRun(): void
    {
        WorkerAppFixture::reset();
        WorkerAppFixture::run(new HttpConfig(dir: Directory::$basePath), requestCount: 3);

        self::assertCount(3, WorkerAppFixture::$childContainers);
        self::assertCount(3, WorkerAppFixture::$childApplications);
        self::assertCount(3, WorkerAppFixture::$requestResponses);
        self::assertSame(3, WorkerAppFixture::$handleRouteCallCount);
        self::assertSame(3, WorkerAppFixture::$handleRequestCallCount);
        self::assertSame(1, WorkerAppFixture::$bootstrapParentServicesCallCount);
    }

    public function testBootstrapResolvesTheRoutesOnceForEveryRequest(): void
    {
        $app = OpenSwooleApp::bootstrap(new HttpConfig(dir: Directory::$basePath));

        self::assertTrue($app->getContainer()->isSingletonInstance(RouteCollectionContract::class));
    }

    public function testBootstrapCallsAnOverriddenBootstrapThrowableHandler(): void
    {
        $entry = new class extends WorkerApp {
            /** @var ApplicationContract[] */
            public static array $bootstrapped = [];

            #[Override]
            public static function bootstrapThrowableHandler(ApplicationContract $app, ContainerContract $container): void
            {
                self::$bootstrapped[] = $app;
            }
        };

        $app = $entry::bootstrap(new HttpConfig(dir: Directory::$basePath));

        self::assertSame([$app], $entry::$bootstrapped);
    }
}
