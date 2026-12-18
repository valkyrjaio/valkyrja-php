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

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Kernel\ChildApplication;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Valkyrja;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Container\SingletonFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_unique;
use function count;
use function implode;

/**
 * Test the ChildApplication: own container, all other methods delegate to parent.
 */
final class ChildApplicationTest extends TestCase
{
    use VectorTrait;

    private Valkyrja $parent;
    private ChildApplication $child;
    private NativeChildContainer $childContainer;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-cli-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-container-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-container');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDebugModeVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-debug-mode');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEnvironmentVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-environment');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-event-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-grpc-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-http-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-queue-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVersionVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.get-version');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishProviderCallbacksVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.child-application.publish-provider-callbacks');
    }

    /**
     * Construct a child application over a parent built from the config arguments of a vector input.
     *
     * @param array<string, mixed> $input The vector input
     */
    private static function makeVectorChild(array $input): ChildApplication
    {
        /** @var array<string, mixed> $parentInput */
        $parentInput     = $input['parent'] ?? [];
        $parentContainer = new Container();
        $parent          = new Valkyrja($parentContainer, new Config(...ConfigVectorFixture::arguments($parentInput)));

        return new ChildApplication($parent, new NativeChildContainer($parentContainer));
    }

    protected function setUp(): void
    {
        $config          = new Config();
        $parentContainer = new Container();
        $this->parent    = new Valkyrja(container: $parentContainer, config: $config);

        $this->childContainer = new NativeChildContainer($parentContainer);
        $this->child          = new ChildApplication($this->parent, $this->childContainer);
    }

    // -----------------------------------------------------------------------
    // getContainer
    // -----------------------------------------------------------------------

    public function testGetContainerReturnsChildContainer(): void
    {
        self::assertSame($this->childContainer, $this->child->getContainer());
        self::assertNotSame($this->parent->getContainer(), $this->child->getContainer());
    }

    // -----------------------------------------------------------------------
    // publishProviderCallbacks — delegates to parent, parent app is passed
    // -----------------------------------------------------------------------

    public function testPublishProviderCallbacksDelegatesToParent(): void
    {
        $received = null;

        $config = new Config(
            callbacks: [static function (ApplicationContract $app) use (&$received): void {
                $received = $app;
            }],
        );

        $parentContainer = new Container();
        $parent          = new Valkyrja(container: $parentContainer, config: $config);
        $child           = new ChildApplication($parent, new NativeChildContainer($parentContainer));

        $child->publishProviderCallbacks();

        // The callback must be invoked with the parent application, not the child
        self::assertSame($parent, $received);
        self::assertNotSame($child, $received);
    }

    // -----------------------------------------------------------------------
    // Delegation — all non-container methods return the parent's values
    // -----------------------------------------------------------------------

    public function testGetProvidersDelegatesToParent(): void
    {
        self::assertSame($this->parent->getProviders(), $this->child->getProviders());
    }

    public function testGetContainerProvidersDelegatesToParent(): void
    {
        self::assertSame($this->parent->getContainerProviders(), $this->child->getContainerProviders());
    }

    public function testGetEventProvidersDelegatesToParent(): void
    {
        self::assertSame($this->parent->getEventProviders(), $this->child->getEventProviders());
    }

    public function testGetCliProvidersDelegatesToParent(): void
    {
        self::assertSame($this->parent->getCliProviders(), $this->child->getCliProviders());
    }

    public function testGetHttpProvidersDelegatesToParent(): void
    {
        self::assertSame($this->parent->getHttpProviders(), $this->child->getHttpProviders());
    }

    public function testGetQueueProvidersDelegatesToParent(): void
    {
        $config          = new Config(providers: [new QueueRouteComponentProviderFixture()]);
        $parentContainer = new Container();
        $parent          = new Valkyrja(container: $parentContainer, config: $config);
        $child           = new ChildApplication($parent, new NativeChildContainer($parentContainer));

        $expected = $parent->getQueueProviders();

        // An empty parent would pass against a child that never delegates
        self::assertNotSame([], $expected);
        self::assertSame($expected, $child->getQueueProviders());
    }

    public function testGetGrpcProvidersDelegatesToParent(): void
    {
        $parentContainer = new Container();
        $parent          = new Valkyrja(
            container: $parentContainer,
            config: new Config(providers: [new GrpcRouteComponentProviderFixture()])
        );
        $child = new ChildApplication($parent, new NativeChildContainer($parentContainer));

        // A non-empty list, so a child that answered on its own would fail this.
        self::assertSame([GrpcRouteProviderFixture::class], $child->getGrpcProviders());
        self::assertSame($parent->getGrpcProviders(), $child->getGrpcProviders());
    }

    public function testGetDebugModeDelegatesToParent(): void
    {
        self::assertSame($this->parent->getDebugMode(), $this->child->getDebugMode());
    }

    public function testGetEnvironmentDelegatesToParent(): void
    {
        self::assertSame($this->parent->getEnvironment(), $this->child->getEnvironment());
    }

    public function testGetVersionDelegatesToParent(): void
    {
        self::assertSame($this->parent->getVersion(), $this->child->getVersion());
    }

    // -----------------------------------------------------------------------
    // Container isolation — child writes must not reach the parent container
    // -----------------------------------------------------------------------

    public function testChildContainerWriteDoesNotAffectParentContainer(): void
    {
        $instance = new SingletonFixture();
        $this->child->getContainer()->setSingleton(SingletonFixture::class, $instance);

        self::assertFalse($this->parent->getContainer()->isSingletonInstance(SingletonFixture::class));
    }

    public function testChildContainerServesItsOwnRegistrations(): void
    {
        $instance = new SingletonFixture();
        $this->child->getContainer()->setSingleton(SingletonFixture::class, $instance);

        self::assertSame($instance, $this->child->getContainer()->getSingleton(SingletonFixture::class));
    }

    // -----------------------------------------------------------------------
    // Alternative container type — ChildContainer (portable default)
    // -----------------------------------------------------------------------

    public function testWorksWithChildContainer(): void
    {
        $parentContainer = new Container();
        $parent          = new Valkyrja(container: $parentContainer, config: new Config());
        $data            = $parentContainer->getData();
        $childContainer  = new ChildContainer($parentContainer, new ContainerData(
            callbacks: $data->callbacks,
            singletons: $data->singletons,
        ));
        $child = new ChildApplication($parent, $childContainer);

        self::assertSame($childContainer, $child->getContainer());
        self::assertSame($parent->getEnvironment(), $child->getEnvironment());
        self::assertSame($parent->getVersion(), $child->getVersion());
    }

    // -----------------------------------------------------------------------
    // Multiple children — independent containers, same parent delegation
    // -----------------------------------------------------------------------

    public function testMultipleChildrenHaveIndependentContainers(): void
    {
        $parentContainer = new Container();
        $child2Container = new NativeChildContainer($parentContainer);
        $child2          = new ChildApplication($this->parent, $child2Container);

        self::assertNotSame($this->child->getContainer(), $child2->getContainer());
        self::assertSame($this->child->getEnvironment(), $child2->getEnvironment());
    }

    public function testMultipleChildrenContainerWritesAreIsolatedFromEachOther(): void
    {
        $parentContainer = new Container();
        $child2Container = new NativeChildContainer($parentContainer);
        $child2          = new ChildApplication($this->parent, $child2Container);

        $instance = new SingletonFixture();
        $this->child->getContainer()->setSingleton(SingletonFixture::class, $instance);

        self::assertFalse($child2->getContainer()->isSingletonInstance(SingletonFixture::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getContainerProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventProvidersVectors')]
    public function testGetEventProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getEventProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getCliProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getHttpProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getQueueProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getGrpcProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetProvidersVectors')]
    public function testGetProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorChild($input)->getProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerVectors')]
    public function testGetContainerVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            /** @var array<string, mixed> $parentInput */
            $parentInput     = $input['parent'] ?? [];
            $parentContainer = new Container();
            $childContainer  = new NativeChildContainer($parentContainer);
            $parent          = new Valkyrja($parentContainer, new Config(...ConfigVectorFixture::arguments($parentInput)));
            $container       = new ChildApplication($parent, $childContainer)->getContainer();

            return [
                'isChildContainer'  => $container === $childContainer,
                'isParentContainer' => $container === $parentContainer,
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDebugModeVectors')]
    public function testGetDebugModeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorChild($input)->getDebugMode();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEnvironmentVectors')]
    public function testGetEnvironmentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorChild($input)->getEnvironment();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetVersionVectors')]
    public function testGetVersionVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorChild($input)->getVersion();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishProviderCallbacksVectors')]
    public function testPublishProviderCallbacksVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $received = [];
            $callback = static function (ApplicationContract $app) use (&$received): void {
                $received[] = $app;
            };

            /** @var array<string, mixed> $parentInput */
            $parentInput     = $input['parent'] ?? [];
            $parentContainer = new Container();
            $parent          = new Valkyrja($parentContainer, new Config(...ConfigVectorFixture::arguments($parentInput, $callback)));
            $child           = new ChildApplication($parent, new NativeChildContainer($parentContainer));

            $child->publishProviderCallbacks();

            $labels = array_unique(array_map(
                static fn (ApplicationContract $app): string => match ($app) {
                    $parent => 'parent',
                    $child  => 'child',
                    default => 'other',
                },
                $received
            ));

            return [
                'calls'    => count($received),
                'received' => implode(',', $labels),
            ];
        });
    }
}
