<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Container\Manager;

use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Throwable\Exception\Abstract\ContainerInvalidArgumentException;
use Valkyrja\Container\Throwable\Exception\ContainerCyclicAliasException;
use Valkyrja\Container\Throwable\Exception\ContainerInvalidReferenceException;
use Valkyrja\Tests\Fixtures\Container\Provider\ProvidedFixture;
use Valkyrja\Tests\Fixtures\Container\Provider\ProviderFixture;
use Valkyrja\Tests\Fixtures\Container\Provider\PublishingProviderFixture;
use Valkyrja\Tests\Fixtures\Container\ServiceFixture;
use Valkyrja\Tests\Fixtures\Container\SingletonFixture;
use Valkyrja\Tests\Fixtures\Container\Vector\ContainerStepRunnerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the container service.
 */
final class ContainerTest extends TestCase
{
    use VectorTrait;

    /**
     * The class  to test with.
     *
     * @var Container
     */
    protected Container $container;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBindVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.bind');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBindAliasVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.bind-alias');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBindSingletonVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.bind-singleton');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAliasedVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get-aliased');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAliasedIdVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get-aliased-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDataVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetServiceVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get-service');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetSingletonVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.get-singleton');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.has');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsAliasVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-alias');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsDeferredVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-deferred');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsPublishedVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-published');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsServiceVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-service');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsSingletonVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-singleton');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsSingletonBindingVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-singleton-binding');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsSingletonInstanceVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.is-singleton-instance');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.publish');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRegisterVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.register');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetFromDataVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.set-from-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetSingletonVectors(): array
    {
        return VectorLoaderFixture::provide('container.manager.container.set-singleton');
    }

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->container = new Container();
    }

    public function testBind(): void
    {
        $container = new Container();
        $id        = ServiceFixture::class;

        $container->bind($id, [ServiceFixture::class, 'make']);

        self::assertTrue($container->has($id));
        self::assertTrue($container->isService($id));
        self::assertTrue($container->isPublished($id));

        self::assertFalse($container->isAlias($id));
        self::assertFalse($container->isSingleton($id));

        self::assertInstanceOf($id, $service = $container->get($id));
        // A bound service should return a new instance each time it is retrieved
        self::assertNotSame($service, $container->get($id));
        self::assertNotSame($service, $container->getService($id));
    }

    public function testBindAlias(): void
    {
        $container = $this->container;
        $id        = ServiceFixture::class;
        $alias     = 'alias';

        $container->bind($id, [ServiceFixture::class, 'make']);
        $container->bindAlias($alias, $id);

        self::assertTrue($container->has($alias));
        self::assertTrue($container->isAlias($alias));
        self::assertTrue($container->isPublished($id));
        self::assertFalse($container->isService($alias));
        self::assertFalse($container->isSingleton($id));

        self::assertInstanceOf($id, $service = $container->get($alias));
        // A bound service should return a new instance each time it is retrieved
        self::assertNotSame($service, $container->get($alias));

        self::assertInstanceOf($id, $container->getAliased($alias));
        self::assertNotSame($service, $container->getAliased($alias));
    }

    public function testGetAliasedId(): void
    {
        $container = $this->container;
        $id        = ServiceFixture::class;
        $alias     = 'alias';

        $container->bind($id, [ServiceFixture::class, 'make']);
        $container->bindAlias($alias, $id);

        self::assertSame($id, $container->getAliasedId($alias));
    }

    public function testGetAliasedIdReturnsNullWhenNotAnAlias(): void
    {
        $container = $this->container;

        $container->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertNull($container->getAliasedId(ServiceFixture::class));
        self::assertNull($container->getAliasedId('unknown'));
    }

    public function testGetAliasedIdReturnsOneHopOnly(): void
    {
        $container = $this->container;
        $id        = ServiceFixture::class;

        $container->bind($id, [ServiceFixture::class, 'make']);
        $container->bindAlias('second', $id);
        $container->bindAlias('first', 'second');

        self::assertSame('second', $container->getAliasedId('first'));
    }

    public function testBindAliasRejectsAnAliasOfItself(): void
    {
        $container = $this->container;

        $this->expectException(ContainerCyclicAliasException::class);

        $container->bindAlias(ServiceFixture::class, ServiceFixture::class);
    }

    public function testSetFromDataRejectsACyclicAliasMap(): void
    {
        $container = $this->container;

        $this->expectException(ContainerCyclicAliasException::class);

        $container->setFromData(new ContainerData(aliases: ['first' => 'second', 'second' => 'first']));
    }

    public function testGetSingletonKeepsTheInstanceAFactoryRegisteredForItsOwnId(): void
    {
        $container = $this->container;
        $published = new SingletonFixture();
        $container->bindSingleton(
            'lateRegistrar',
            static function (ContainerContract $c) use ($published): SingletonFixture {
                $c->setSingleton('lateRegistrar', $published);

                return new SingletonFixture();
            },
        );

        // The factory put one in the map, so that is the one every reader gets
        self::assertSame($published, $container->getSingleton('lateRegistrar'));
    }

    public function testSetFromDataWalksAChainOnPastAnAliasTheContainerAlreadyHeld(): void
    {
        $container = $this->container;
        $container->bindAlias('middle', ServiceFixture::class);

        // The walk leaves the incoming map at 'middle' and reads the installed alias
        $container->setFromData(new ContainerData(aliases: ['outer' => 'middle']));

        self::assertSame('middle', $container->getAliasedId('outer'));
    }

    public function testSetFromDataRejectsAChainThatReturnsThroughAnAliasTheContainerAlreadyHeld(): void
    {
        $container = $this->container;
        $container->bindAlias('middle', 'outer');

        $this->expectException(ContainerCyclicAliasException::class);

        $container->setFromData(new ContainerData(aliases: ['outer' => 'middle']));
    }

    public function testConstructorRejectsACyclicAliasMapAnAliasIsNoPartOf(): void
    {
        $this->expectException(ContainerCyclicAliasException::class);

        // 'third' sits outside the cycle and is swept first, so its walk needs a bound
        new Container(new ContainerData(aliases: [
            'third'  => 'first',
            'first'  => 'second',
            'second' => 'first',
        ]));
    }

    public function testConstructorRejectsAnAliasOfItselfInTheMap(): void
    {
        $this->expectException(ContainerCyclicAliasException::class);

        new Container(new ContainerData(aliases: [ServiceFixture::class => ServiceFixture::class]));
    }

    public function testConstructorAcceptsAMapOfAliasesThatDoNotReturn(): void
    {
        $container = new Container(new ContainerData(aliases: [
            'first'  => 'second',
            'second' => ServiceFixture::class,
        ]));

        self::assertSame('second', $container->getAliasedId('first'));
        self::assertSame(ServiceFixture::class, $container->getAliasedId('second'));
    }

    public function testConstructorRejectsACyclicAliasMap(): void
    {
        $this->expectException(ContainerCyclicAliasException::class);

        new Container(new ContainerData(aliases: ['first' => 'second', 'second' => 'first']));
    }

    public function testBindAliasRejectsAChainThatReturnsToTheAlias(): void
    {
        $container = $this->container;

        $container->bindAlias('first', 'second');

        $this->expectException(ContainerCyclicAliasException::class);

        $container->bindAlias('second', 'first');
    }

    public function testBindAliasRejectsALongerChainThatReturnsToTheAlias(): void
    {
        $container = $this->container;

        $container->bindAlias('first', 'second');
        $container->bindAlias('second', 'third');

        $this->expectException(ContainerCyclicAliasException::class);

        $container->bindAlias('third', 'first');
    }

    public function testBindAliasAllowsAChainThatDoesNotReturn(): void
    {
        $container = $this->container;

        $container->bindAlias('first', 'second');
        $container->bindAlias('second', ServiceFixture::class);

        self::assertSame('second', $container->getAliasedId('first'));
        self::assertSame(ServiceFixture::class, $container->getAliasedId('second'));
    }

    public function testBindSingleton(): void
    {
        $container = $this->container;
        $id        = SingletonFixture::class;

        $container->bindSingleton($id, [SingletonFixture::class, 'make']);

        self::assertTrue($container->has($id));
        self::assertTrue($container->isSingleton($id));
        // A singleton is a service when bound
        self::assertTrue($container->isService($id));
        self::assertTrue($container->isPublished($id));

        self::assertFalse($container->isAlias($id));

        self::assertInstanceOf($id, $service = $container->get($id));
        // A bound singleton should return the same instance each time it is retrieved
        self::assertSame($service, $container->get($id));
        self::assertSame($service, $container->getSingleton($id));
    }

    /**
     * A singleton binding whose callable does not produce an object must not be cached as
     * an instance; the resolution yields null and getSingleton() reports the service as
     * not found. Reaching this defensive guard needs a synthetic factory, since a
     * well-behaved one always returns an object.
     */
    public function testGetSingletonWithNonObjectFromBindingThrows(): void
    {
        $container = $this->container;
        $id        = SingletonFixture::class;

        /** @psalm-suppress InvalidArgument, MixedArgumentTypeCoercion */
        $container->bindSingleton($id, static fn (): null => null);

        self::assertTrue($container->isSingletonBinding($id));
        // Nothing was cached as an instance, so the singleton is still unresolved.
        self::assertFalse($container->isSingletonInstance($id));

        $this->expectException(ContainerInvalidReferenceException::class);

        $container->getSingleton($id);
    }

    public function testSetSingleton(): void
    {
        $container = $this->container;
        $id        = SingletonFixture::class;
        $singleton = new SingletonFixture();

        $result = $container->setSingleton($id, $singleton);

        self::assertSame($container, $result);
        self::assertTrue($container->isSingleton($id));
        self::assertSame($singleton, $container->getSingleton($id));
    }

    public function testProvided(): void
    {
        $container = $this->container;

        $container->register(new PublishingProviderFixture());

        self::assertTrue($container->has(ProvidedFixture::class));
    }

    public function testGetNonExistent(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->get(ApplicationContract::class);
    }

    public function testGetNonExistentSingleton(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->getSingleton(ServiceFixture::class);
    }

    public function testGetNonExistentInvalidSingleton(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->getSingleton(self::class);
    }

    public function testGetNonExistentAliased(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->getAliased(self::class);
    }

    public function testGetNonExistentService(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->getService(ServiceFixture::class);
    }

    public function testGetNonExistentInvalidService(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $this->container->getService(self::class);
    }

    public function testGetData(): void
    {
        $container = $this->container;

        $container->register(new PublishingProviderFixture());

        self::assertTrue($container->has(ProvidedFixture::class));

        $data = $this->container->getData();

        self::assertSame(
            [
                ProvidedFixture::class => [PublishingProviderFixture::class, 'publishProvided'],
            ],
            $data->callbacks
        );

        self::assertEmpty($data->aliases);
        self::assertEmpty($data->services);
        self::assertEmpty($data->singletons);
    }

    public function testSetFromData(): void
    {
        $container = $this->container;

        $container->register(new PublishingProviderFixture());

        self::assertTrue($container->has(ProvidedFixture::class));

        $data = $this->container->getData();

        $container2 = new Container();

        self::assertFalse($container2->has(ProvidedFixture::class));

        $container2->setFromData($data);

        self::assertTrue($container2->has(ProvidedFixture::class));

        $newData = $container2->getData();

        self::assertSame(
            [
                ProvidedFixture::class => [PublishingProviderFixture::class, 'publishProvided'],
            ],
            $newData->callbacks
        );
    }

    public function testSetFromDataKeepsWhatTheContainerHeld(): void
    {
        $this->container->register(new PublishingProviderFixture());
        $this->container->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);
        $this->container->bindAlias('alias', SingletonFixture::class);

        $this->container->setFromData(new ContainerData());

        self::assertTrue($this->container->isDeferred(ProvidedFixture::class));
        self::assertTrue($this->container->isSingletonBinding(SingletonFixture::class));
        self::assertTrue($this->container->isService(SingletonFixture::class));
        self::assertTrue($this->container->isAlias('alias'));
    }

    public function testGetServicePublishesADeferredService(): void
    {
        $this->container->setFromData(new ContainerData(
            callbacks: [ServiceFixture::class => static function (ContainerContract $container): void {
                $container->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
            }],
        ));

        self::assertInstanceOf(ServiceFixture::class, $this->container->getService(ServiceFixture::class));
    }

    public function testGetSingletonPublishesADeferredSingleton(): void
    {
        $this->container->register(new PublishingProviderFixture());

        self::assertInstanceOf(ProvidedFixture::class, $this->container->getSingleton(ProvidedFixture::class));
    }

    public function testConstructWithData(): void
    {
        $container = $this->container;

        $container->register(new PublishingProviderFixture());

        self::assertTrue($container->has(ProvidedFixture::class));

        $data = $this->container->getData();

        $container2 = new Container($data);

        self::assertTrue($container2->has(ProvidedFixture::class));

        $newData = $container2->getData();

        self::assertSame(
            [
                ProvidedFixture::class => [PublishingProviderFixture::class, 'publishProvided'],
            ],
            $newData->callbacks
        );
    }

    public function testGetThrowsForAnUnboundService(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $container = new Container();

        $container->get(SingletonFixture::class);
    }

    public function testGetResolvesABoundServiceThroughItsBinding(): void
    {
        $container = new Container();
        $container->bind(SingletonFixture::class, static fn (): SingletonFixture => new SingletonFixture());

        $object = $container->get(SingletonFixture::class);

        self::assertInstanceOf(SingletonFixture::class, $object);
    }

    public function testGetThrowsForAnUnboundInterface(): void
    {
        $this->expectException(ContainerInvalidArgumentException::class);

        $container = new Container();

        $container->get(Throwable::class);
    }

    public function testHasIsFalseAfterAPublisherThatBindsNothing(): void
    {
        $container = new Container();

        $container->register(new ProviderFixture());

        self::assertTrue($container->has(ProvidedFixture::class));

        $container->publish(ProvidedFixture::class);

        self::assertFalse($container->isDeferred(ProvidedFixture::class));
        self::assertFalse($container->has(ProvidedFixture::class));
    }

    public function testIsDeferredIsFalseAfterGetPublishesTheId(): void
    {
        $container = new Container();

        $container->register(new PublishingProviderFixture());

        self::assertTrue($container->isDeferred(ProvidedFixture::class));

        $container->get(ProvidedFixture::class);

        self::assertFalse($container->isDeferred(ProvidedFixture::class));
        self::assertTrue($container->isPublished(ProvidedFixture::class));
        self::assertTrue($container->has(ProvidedFixture::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBindVectors')]
    public function testBindVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBindAliasVectors')]
    public function testBindAliasVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBindSingletonVectors')]
    public function testBindSingletonVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetAliasedVectors')]
    public function testGetAliasedVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetAliasedIdVectors')]
    public function testGetAliasedIdVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDataVectors')]
    public function testGetDataVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetServiceVectors')]
    public function testGetServiceVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetSingletonVectors')]
    public function testGetSingletonVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasVectors')]
    public function testHasVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsAliasVectors')]
    public function testIsAliasVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsDeferredVectors')]
    public function testIsDeferredVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsPublishedVectors')]
    public function testIsPublishedVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsServiceVectors')]
    public function testIsServiceVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsSingletonVectors')]
    public function testIsSingletonVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsSingletonBindingVectors')]
    public function testIsSingletonBindingVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsSingletonInstanceVectors')]
    public function testIsSingletonInstanceVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishVectors')]
    public function testPublishVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRegisterVectors')]
    public function testRegisterVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetFromDataVectors')]
    public function testSetFromDataVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetSingletonVectors')]
    public function testSetSingletonVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => ContainerStepRunnerFixture::runSteps($input['steps']));
    }
}
