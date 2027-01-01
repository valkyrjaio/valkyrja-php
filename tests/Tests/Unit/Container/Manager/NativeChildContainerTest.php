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

use RuntimeException;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Container\Throwable\Exception\ContainerCyclicAliasException;
use Valkyrja\Container\Throwable\Exception\ContainerInvalidReferenceException;
use Valkyrja\Tests\Fixtures\Container\Provider\ProvidedFixture;
use Valkyrja\Tests\Fixtures\Container\Provider\PublishingProviderFixture;
use Valkyrja\Tests\Fixtures\Container\ServiceFixture;
use Valkyrja\Tests\Fixtures\Container\SingletonFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the NativeChildContainer: child-first reads with parent fallback via direct field access.
 */
final class NativeChildContainerTest extends TestCase
{
    private Container $parent;
    private NativeChildContainer $child;

    protected function setUp(): void
    {
        $this->parent = new Container();
        $this->child  = new NativeChildContainer($this->parent);
    }

    // -----------------------------------------------------------------------
    // isAlias
    // -----------------------------------------------------------------------

    public function testIsAliasFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('myAlias', ServiceFixture::class);

        self::assertTrue($this->child->isAlias('myAlias'));
        self::assertFalse($this->child->isAlias('unknown'));
    }

    public function testIsAliasFromChild(): void
    {
        $this->child->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->child->bindAlias('childAlias', ServiceFixture::class);

        self::assertTrue($this->child->isAlias('childAlias'));
        self::assertFalse($this->parent->isAlias('childAlias'));
    }

    public function testGetAliasedIdFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('myAlias', ServiceFixture::class);

        self::assertSame(ServiceFixture::class, $this->child->getAliasedId('myAlias'));
        self::assertNull($this->child->getAliasedId('unknown'));
    }

    public function testGetAliasedIdFromChildTakesPrecedence(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('shared', ServiceFixture::class);
        $this->child->bindAlias('shared', SingletonFixture::class);

        self::assertSame(SingletonFixture::class, $this->child->getAliasedId('shared'));
        self::assertSame(ServiceFixture::class, $this->parent->getAliasedId('shared'));
    }

    // -----------------------------------------------------------------------
    // isService
    // -----------------------------------------------------------------------

    public function testIsServiceFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertTrue($this->child->isService(ServiceFixture::class));
        self::assertFalse($this->child->isService(SingletonFixture::class));
    }

    public function testIsServiceFromChild(): void
    {
        $this->child->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertTrue($this->child->isService(ServiceFixture::class));
        self::assertFalse($this->parent->isService(ServiceFixture::class));
    }

    // -----------------------------------------------------------------------
    // isSingleton / isSingletonBinding / isSingletonInstance
    // -----------------------------------------------------------------------

    public function testIsSingletonBindingFromParent(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertTrue($this->child->isSingletonBinding(SingletonFixture::class));
        self::assertTrue($this->child->isSingleton(SingletonFixture::class));
        self::assertFalse($this->child->isSingletonInstance(SingletonFixture::class));
    }

    public function testIsSingletonInstanceFromParent(): void
    {
        $instance = new SingletonFixture();
        $this->parent->setSingleton(SingletonFixture::class, $instance);

        self::assertTrue($this->child->isSingletonInstance(SingletonFixture::class));
        self::assertTrue($this->child->isSingleton(SingletonFixture::class));
    }

    public function testIsSingletonBindingFromChild(): void
    {
        $this->child->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertTrue($this->child->isSingletonBinding(SingletonFixture::class));
        self::assertFalse($this->parent->isSingletonBinding(SingletonFixture::class));
    }

    public function testIsSingletonInstanceFromChild(): void
    {
        $instance = new SingletonFixture();
        $this->child->setSingleton(SingletonFixture::class, $instance);

        self::assertTrue($this->child->isSingletonInstance(SingletonFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testIsSingletonBindingReadsTheChildThenTheParent(): void
    {
        $this->child->bindSingleton(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertTrue($this->child->isSingletonBinding(ServiceFixture::class));
        self::assertTrue($this->child->isSingletonBinding(SingletonFixture::class));
        self::assertFalse($this->child->isSingletonBinding('unknown'));
    }

    // -----------------------------------------------------------------------
    // has (registered via provider) / isPublished
    // -----------------------------------------------------------------------

    public function testHasFromParentWhenRegisteredInParent(): void
    {
        $this->parent->register(new PublishingProviderFixture());

        self::assertTrue($this->child->has(ProvidedFixture::class));
    }

    public function testHasFromChildWhenRegisteredInChild(): void
    {
        $this->child->register(new PublishingProviderFixture());

        self::assertTrue($this->child->has(ProvidedFixture::class));
        self::assertFalse($this->parent->has(ProvidedFixture::class));
    }

    /**
     * With the service registered in neither the child nor the parent, every arm of the
     * short-circuit chain in has() is evaluated: the child and parent callbacks, then
     * the singleton, service, and alias lookups.
     */
    public function testHasReturnsFalseWhenRegisteredInNeitherChildNorParent(): void
    {
        self::assertFalse($this->child->has(ProvidedFixture::class));
    }

    public function testIsDeferredFromParent(): void
    {
        $this->parent->register(new PublishingProviderFixture());

        self::assertTrue($this->child->isDeferred(ProvidedFixture::class));
        self::assertFalse($this->child->isDeferred(SingletonFixture::class));
    }

    public function testIsDeferredFromChild(): void
    {
        $this->child->register(new PublishingProviderFixture());

        self::assertTrue($this->child->isDeferred(ProvidedFixture::class));
        self::assertFalse($this->parent->isDeferred(ProvidedFixture::class));
    }

    public function testIsPublishedFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertTrue($this->child->isPublished(ServiceFixture::class));
    }

    public function testIsPublishedFromChild(): void
    {
        $this->child->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertTrue($this->child->isPublished(ServiceFixture::class));
        self::assertFalse($this->parent->isPublished(ServiceFixture::class));
    }

    // -----------------------------------------------------------------------
    // getSingleton — parent fallback and child isolation
    // -----------------------------------------------------------------------

    public function testGetSingletonFromParentBinding(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        $instance = $this->child->getSingleton(SingletonFixture::class);

        self::assertInstanceOf(SingletonFixture::class, $instance);
        // Resolved instance must be cached in child, NOT in parent
        self::assertSame($instance, $this->child->getSingleton(SingletonFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testGetSingletonFromParentInstance(): void
    {
        $parentInstance = new SingletonFixture();
        $this->parent->setSingleton(SingletonFixture::class, $parentInstance);

        $childResult = $this->child->getSingleton(SingletonFixture::class);

        self::assertSame($parentInstance, $childResult);
    }

    public function testGetSingletonFromChildOverridesParent(): void
    {
        $parentInstance = new SingletonFixture();
        $this->parent->setSingleton(SingletonFixture::class, $parentInstance);

        $childInstance = new SingletonFixture();
        $this->child->setSingleton(SingletonFixture::class, $childInstance);

        self::assertSame($childInstance, $this->child->getSingleton(SingletonFixture::class));
        self::assertNotSame($parentInstance, $this->child->getSingleton(SingletonFixture::class));
    }

    public function testChildSingletonDoesNotPollutesParent(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        $childInstance = $this->child->getSingleton(SingletonFixture::class);

        // Parent must remain unpolluted
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
        self::assertNotNull($childInstance);
    }

    public function testGetSingletonLeavesOneObjectForTheTwoContainers(): void
    {
        $registered = new SingletonFixture();
        $this->parent->bindSingleton(
            SingletonFixture::class,
            static function (ContainerContract $container) use ($registered): object {
                $container->setSingleton(SingletonFixture::class, $registered);

                return new SingletonFixture();
            }
        );

        // This class runs the parent's callable itself, so the registration lands in the
        // child and one object answers both reads
        $fromChild = $this->child->getSingleton(SingletonFixture::class);

        self::assertSame($registered, $fromChild);
        self::assertSame($fromChild, $this->child->getSingleton(SingletonFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    // -----------------------------------------------------------------------
    // getService — parent fallback
    // -----------------------------------------------------------------------

    public function testGetServiceFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        $instance = $this->child->getService(ServiceFixture::class);

        self::assertInstanceOf(ServiceFixture::class, $instance);
        // Services always create fresh instances; container passed should be the child
        self::assertSame($this->child, $instance->getContainer());
        self::assertNotSame($instance, $this->child->getService(ServiceFixture::class));
    }

    public function testGetServiceFromChild(): void
    {
        $this->child->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        $instance = $this->child->getService(ServiceFixture::class);

        self::assertInstanceOf(ServiceFixture::class, $instance);
        self::assertFalse($this->parent->isService(ServiceFixture::class));
    }

    // -----------------------------------------------------------------------
    // getAliased — parent fallback
    // -----------------------------------------------------------------------

    public function testSnapshotChildResolvesAnUnbuiltParentSingletonItself(): void
    {
        $this->parent->bindSingleton('Resolved', [SingletonFixture::class, 'make']);
        $this->parent->bindSingleton('Unresolved', [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('UnresolvedAlias', 'Unresolved');
        $shared = $this->parent->getSingleton('Resolved');

        $this->child = new NativeChildContainer($this->parent);

        self::assertSame($shared, $this->child->get('Resolved'));
        self::assertInstanceOf(ServiceFixture::class, $this->child->get('Unresolved'));
        self::assertTrue($this->child->isSingletonInstance('Unresolved'));
        self::assertFalse($this->parent->isSingletonInstance('Unresolved'));

        self::assertSame($this->child->get('Unresolved'), $this->child->get('UnresolvedAlias'));
        self::assertFalse($this->parent->isSingletonInstance('Unresolved'));
    }

    public function testAChainOntoAnUnbuiltParentSingletonResolvesInTheChild(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);
        $this->parent->bindAlias('middle', SingletonFixture::class);
        $this->parent->bindAlias('outer', 'middle');

        $instance = $this->child->get('outer');

        self::assertInstanceOf(SingletonFixture::class, $instance);
        self::assertSame($instance, $this->child->get(SingletonFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testGetAliasedPublishesADeferredParentTargetInTheChild(): void
    {
        $this->parent->register(new PublishingProviderFixture());
        $this->parent->bindAlias('providedAlias', ProvidedFixture::class);

        $fromId    = $this->child->get(ProvidedFixture::class);
        $fromAlias = $this->child->get('providedAlias');

        self::assertSame($fromId, $fromAlias);
        self::assertFalse($this->parent->isPublished(ProvidedFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(ProvidedFixture::class));
    }

    public function testGetAliasedStopsWhereTheParentStops(): void
    {
        // The parent answers 'middle' as a singleton, so it never reaches the rest
        $this->parent->bindAlias('outer', 'middle');
        $this->parent->bindSingleton('middle', [SingletonFixture::class, 'make']);
        $this->parent->bindAlias('middle', ServiceFixture::class);
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('outer'));
        self::assertFalse($this->parent->isSingletonInstance('middle'));
    }

    public function testGetAliasedFromParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('svcAlias', ServiceFixture::class);

        $instance = $this->child->getAliased('svcAlias');

        self::assertInstanceOf(ServiceFixture::class, $instance);
    }

    public function testGetAliasedFromParentReusesAResolvedSingleton(): void
    {
        $parentInstance = new SingletonFixture();
        $this->parent->setSingleton(SingletonFixture::class, $parentInstance);
        $this->parent->bindAlias('singletonAlias', SingletonFixture::class);

        self::assertSame($parentInstance, $this->child->getAliased('singletonAlias'));
    }

    public function testGetAliasedFromChildResolvesInTheChild(): void
    {
        $this->child->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->child->bindAlias('childAlias', ServiceFixture::class);

        $instance = $this->child->getAliased('childAlias');

        self::assertInstanceOf(ServiceFixture::class, $instance);
        self::assertSame($this->child, $instance->getContainer());
    }

    public function testGetThrowsWhenNoContainerHasTheAlias(): void
    {
        $this->expectException(ContainerInvalidReferenceException::class);

        $this->child->get(SingletonFixture::class);
    }

    public function testGetAliasedFollowsAParentAliasChain(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('second', ServiceFixture::class);
        $this->parent->bindAlias('first', 'second');

        self::assertInstanceOf(ServiceFixture::class, $this->child->getAliased('first'));
    }

    public function testGetAliasedWalksAParentAliasChainToAnUnboundId(): void
    {
        $this->parent->bindAlias('first', 'second');
        $this->parent->bindAlias('second', ServiceFixture::class);

        // The walk runs out of aliases, so the parent reports the reference
        $this->expectException(ContainerInvalidReferenceException::class);

        $this->child->getAliased('first');
    }

    public function testGetAliasedFromParentReachesTheParentsOwnCopy(): void
    {
        $parentInstance = new SingletonFixture();
        $this->parent->setSingleton(SingletonFixture::class, $parentInstance);
        $this->parent->bindAlias('fromParent', SingletonFixture::class);

        $childInstance = new SingletonFixture();
        $this->child->setSingleton(SingletonFixture::class, $childInstance);

        self::assertSame($childInstance, $this->child->get(SingletonFixture::class));
        self::assertSame($parentInstance, $this->child->get('fromParent'));
    }

    public function testGetAliasedFromParentReusesAForceResolvedSingletonBinding(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);
        $this->parent->bindAlias('singletonAlias', SingletonFixture::class);
        $parentInstance = $this->parent->getSingleton(SingletonFixture::class);

        self::assertSame($parentInstance, $this->child->getAliased('singletonAlias'));
    }

    public function testOnlyAParentDeclaredAliasRunsTheFactoryInTheParent(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('parentAlias', ServiceFixture::class);
        $this->child->bindAlias('childAlias', ServiceFixture::class);

        self::assertSame($this->parent, $this->child->getAliased('parentAlias')->getContainer());
        self::assertSame($this->child, $this->child->getAliased('childAlias')->getContainer());
        self::assertSame($this->child, $this->child->getService(ServiceFixture::class)->getContainer());
    }

    public function testGetAliasedDelegatesWhenTheParentAlreadyPublished(): void
    {
        $this->parent->setFromData(new ContainerData(
            callbacks: [ServiceFixture::class => static function (ContainerContract $container): void {
                $container->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
            }],
        ));
        $this->parent->get(ServiceFixture::class);
        $this->parent->bindAlias('svcAlias', ServiceFixture::class);

        self::assertTrue($this->parent->isPublished(ServiceFixture::class));

        self::assertInstanceOf(ServiceFixture::class, $this->child->getAliased('svcAlias'));
    }

    // -----------------------------------------------------------------------
    // Parent immutability — parent state must not change through child operations
    // -----------------------------------------------------------------------

    public function testParentStateUnchangedAfterChildOperations(): void
    {
        // Set up parent with each registration type
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('svcAlias', ServiceFixture::class);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);
        $this->parent->register(new PublishingProviderFixture());

        // Snapshot parent state before any child interaction
        $dataBefore                = $this->parent->getData();
        $singletonInstanceBefore   = $this->parent->isSingletonInstance(SingletonFixture::class);
        $providedPublishedBefore   = $this->parent->isPublished(ProvidedFixture::class);

        // Perform a broad set of child operations
        $this->child->get(ServiceFixture::class);
        $this->child->getService(ServiceFixture::class);
        $this->child->getAliased('svcAlias');
        $this->child->getSingleton(SingletonFixture::class);
        $this->child->get(ProvidedFixture::class); // triggers publish in child

        // Parent data maps must be identical
        $dataAfter = $this->parent->getData();
        self::assertSame($dataBefore->aliases, $dataAfter->aliases);
        self::assertSame($dataBefore->services, $dataAfter->services);
        self::assertSame($dataBefore->singletons, $dataAfter->singletons);
        self::assertSame($dataBefore->callbacks, $dataAfter->callbacks);

        // Singleton resolved in child must not have been cached in parent
        self::assertSame($singletonInstanceBefore, $this->parent->isSingletonInstance(SingletonFixture::class));

        // Service published in child must not mark parent as published
        self::assertSame($providedPublishedBefore, $this->parent->isPublished(ProvidedFixture::class));
    }

    // -----------------------------------------------------------------------
    // Provider — published in child context
    // -----------------------------------------------------------------------

    public function testProviderFromChildPublishedInChild(): void
    {
        $this->child->register(new PublishingProviderFixture());

        self::assertTrue($this->child->has(ProvidedFixture::class));

        $provided = $this->child->get(ProvidedFixture::class);
        self::assertInstanceOf(ProvidedFixture::class, $provided);

        self::assertFalse($this->parent->isPublished(ProvidedFixture::class));
    }

    public function testProviderFromParentPublishedInChild(): void
    {
        $this->parent->register(new PublishingProviderFixture());

        // has() should see the service from parent
        self::assertTrue($this->child->has(ProvidedFixture::class));

        // get() should trigger publish in child and return the service
        $provided = $this->child->get(ProvidedFixture::class);
        self::assertInstanceOf(ProvidedFixture::class, $provided);

        // Publishing in child must not pollute parent
        self::assertFalse($this->parent->isPublished(ProvidedFixture::class));
    }

    // -----------------------------------------------------------------------
    // Alias chains and cycles
    // -----------------------------------------------------------------------

    public function testGetAliasedReusesAParentTargetTheParentAlreadyPublished(): void
    {
        $this->parent->register(new PublishingProviderFixture());
        $this->parent->bindAlias('providedAlias', ProvidedFixture::class);
        $shared = $this->parent->get(ProvidedFixture::class);

        self::assertSame($shared, $this->child->getAliased('providedAlias'));
    }

    public function testGetAliasedStopsAtAParentServiceInTheChain(): void
    {
        // The parent answers 'middle' as a service, so it never reaches the rest
        $this->parent->bindAlias('outer', 'middle');
        $this->parent->bind('middle', [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('middle', SingletonFixture::class);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertInstanceOf(ServiceFixture::class, $this->child->getAliased('outer'));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testGetAliasedStopsAtADeferredHopInTheChain(): void
    {
        // The parent publishes before it reads any map, so it stops at the deferred hop
        $this->parent->register(new PublishingProviderFixture());
        $this->parent->bindAlias('outer', ProvidedFixture::class);
        $this->parent->bindAlias(ProvidedFixture::class, ServiceFixture::class);
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);

        $fromId = $this->child->get(ProvidedFixture::class);

        self::assertSame($fromId, $this->child->getAliased('outer'));
        self::assertFalse($this->parent->isPublished(ProvidedFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(ProvidedFixture::class));
    }

    public function testGetAliasedStopsAtAParentInstanceInTheChain(): void
    {
        // The parent holds 'middle' as an instance, so it never reaches the rest
        $this->parent->bindAlias('outer', 'middle');
        $this->parent->setSingleton('middle', $shared = new SingletonFixture());
        $this->parent->bindAlias('middle', SingletonFixture::class);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertSame($shared, $this->child->getAliased('outer'));
    }

    public function testSetFromDataLeavesTheAliasMapAloneWhenItIsCyclic(): void
    {
        $this->parent->bindAlias('kept', ServiceFixture::class);

        try {
            $this->parent->setFromData(new ContainerData(
                aliases: ['first' => 'second', 'second' => 'first'],
            ));
        } catch (ContainerCyclicAliasException) {
            // The container a caller keeps holds no part of the rejected map
        }

        self::assertSame(ServiceFixture::class, $this->parent->getAliasedId('kept'));
        self::assertNull($this->parent->getAliasedId('first'));
    }

    public function testGetAliasedWalksPastAHopTheParentPublishedWithoutBindingIt(): void
    {
        // The publisher binds nothing for its own id, so the parent reads on past it
        $this->parent->setFromData(new ContainerData(
            callbacks: [ProvidedFixture::class => static function (ContainerContract $container): void {
            }],
        ));
        $this->parent->publish(ProvidedFixture::class);
        $this->parent->bindAlias('outer', ProvidedFixture::class);
        $this->parent->bindAlias(ProvidedFixture::class, SingletonFixture::class);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('outer'));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testSetFromDataRejectsAChainThatReturnsThroughTheParent(): void
    {
        $this->parent->bindAlias('first', 'second');

        $this->expectException(ContainerCyclicAliasException::class);

        $this->child->setFromData(new ContainerData(aliases: ['second' => 'first']));
    }

    public function testGetAliasedHoldsTheTargetOnceForTwoAliasesOntoIt(): void
    {
        $runs = 0;
        $this->parent->bindAlias('firstAlias', SingletonFixture::class);
        $this->parent->bindAlias('secondAlias', SingletonFixture::class);
        $this->parent->bindSingleton(
            SingletonFixture::class,
            static function (ContainerContract $container) use (&$runs): object {
                $runs++;
                $container->getAliased('secondAlias');

                return new SingletonFixture();
            }
        );

        try {
            $this->child->getAliased('firstAlias');
            self::fail('The chain returns to the target, so the lookup throws.');
        } catch (ContainerCyclicAliasException $exception) {
            self::assertSame(
                'Alias `secondAlias` cannot reach `' . SingletonFixture::class
                    . '`, because the chain from `' . SingletonFixture::class
                    . '` returns to `secondAlias`.',
                $exception->getMessage()
            );
        }

        // The marker holds the target, not the alias, so the second alias returns to a
        // target already in flight and the factory runs once
        self::assertSame(1, $runs);
    }

    public function testGetAliasedWalksASecondChainWhenAPublisherRegistersNothing(): void
    {
        $this->parent->setFromData(new ContainerData(
            callbacks: [ProvidedFixture::class => static function (ContainerContract $container): void {
            }],
        ));
        $this->parent->bindAlias('outer', ProvidedFixture::class);
        $this->parent->bindAlias(ProvidedFixture::class, SingletonFixture::class);
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        // The publisher leaves its own id unresolved, so this one lookup runs a second
        // walk and holds a second target in flight
        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('outer'));

        self::assertTrue($this->child->isPublished(ProvidedFixture::class));
        self::assertFalse($this->parent->isPublished(ProvidedFixture::class));
        self::assertFalse($this->parent->isSingletonInstance(SingletonFixture::class));
    }

    public function testGetAliasedAnswersFromTheParentWhenBothHoldAnInstance(): void
    {
        $this->parent->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);
        $shared = $this->parent->getSingleton(SingletonFixture::class);
        $this->parent->bindAlias('parentAlias', SingletonFixture::class);
        $this->child->setSingleton(SingletonFixture::class, $scoped = new SingletonFixture());

        // This class reads the parent's marker, so only the parent's instance keeps the
        // alias on the parent
        self::assertSame($shared, $this->child->getAliased('parentAlias'));
        self::assertNotSame($scoped, $this->child->getAliased('parentAlias'));
    }

    public function testGetAliasedAnswersFromTheParentWhenTheChildHoldsTheTarget(): void
    {
        $this->parent->setSingleton(SingletonFixture::class, $shared = new SingletonFixture());
        $this->parent->bindAlias('parentAlias', SingletonFixture::class);
        $this->child->setSingleton(SingletonFixture::class, $scoped = new SingletonFixture());

        self::assertSame($shared, $this->child->getAliased('parentAlias'));
        self::assertSame($scoped, $this->child->get(SingletonFixture::class));
    }

    public function testGetAliasedThrowsWhenOnlyTheChildHoldsTheTarget(): void
    {
        $this->parent->bindAlias('parentAlias', SingletonFixture::class);
        $this->child->setSingleton(SingletonFixture::class, new SingletonFixture());

        // The parent reads none of the child's maps, so it has nothing to answer with
        $this->expectException(ContainerInvalidReferenceException::class);

        $this->child->getAliased('parentAlias');
    }

    public function testGetAliasedThrowsForACycleTwoWalksCross(): void
    {
        // Markers with no services entry, so each walk stops at the hop it reaches
        $this->parent->setFromData(new ContainerData(
            singletons: ['first' => 'first', 'second' => 'second'],
        ));
        $this->child->bindAlias('second', 'first');
        // The parent closes the chain after the child was built
        $this->parent->bindAlias('first', 'second');

        $this->expectException(ContainerCyclicAliasException::class);
        $this->expectExceptionMessage('Alias `first` cannot reach `second`');

        $this->child->get('first');
    }

    public function testGetAliasedReportsAMissingReferenceForACycleANestedParentHolds(): void
    {
        // This class reads the parent's own map, so a grandparent's aliases stay invisible
        $grandparent = new Container();
        $middle      = new NativeChildContainer($grandparent);
        $middle->bindAlias('second', 'first');
        $grandparent->bindAlias('first', 'second');
        $child = new NativeChildContainer($middle);

        $this->expectException(ContainerInvalidReferenceException::class);

        $child->get('first');
    }

    public function testGetAliasedKeepsAParentBindingWhenTheChildShadowsItWithASingleton(): void
    {
        $this->parent->bind(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('fromParent', ServiceFixture::class);
        $this->child->bindSingleton(ServiceFixture::class, [SingletonFixture::class, 'make']);

        // The parent would build its own binding, so the alias stays with the parent
        self::assertInstanceOf(ServiceFixture::class, $this->child->getAliased('fromParent'));
        self::assertInstanceOf(SingletonFixture::class, $this->child->get(ServiceFixture::class));
    }

    public function testGetAliasedThrowsWhenOnlyTheChildBindsTheTarget(): void
    {
        $this->parent->bindAlias('parentAlias', SingletonFixture::class);
        $this->child->bindSingleton(SingletonFixture::class, [SingletonFixture::class, 'make']);

        // The parent declares the alias and holds no target, so it has nothing to answer with
        $this->expectException(ContainerInvalidReferenceException::class);

        $this->child->getAliased('parentAlias');
    }

    public function testGetAliasedAnswersAFactoryThatRegisteredItsOwnIdWhileItRan(): void
    {
        $this->parent->bindSingleton(
            'cyclic',
            static function (ContainerContract $container): SingletonFixture {
                $instance = new SingletonFixture();
                // Register first, the way a factory breaks a chain that returns to it
                $container->setSingleton('cyclic', $instance);
                $container->get('cyclicAlias');

                return $instance;
            },
        );
        $this->parent->bindAlias('cyclicAlias', 'cyclic');

        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('cyclicAlias'));
    }

    public function testGetAliasedThrowsForAChainAFactoryCloses(): void
    {
        $this->parent->bindSingleton('cyclic', [SingletonFixture::class, 'make']);
        $this->parent->bindAlias('cyclicAlias', 'cyclic');
        // The factory registers nothing for its own id, so the chain returns to it
        $this->child->bindSingleton(
            'cyclic',
            static function (ContainerContract $container): SingletonFixture {
                $container->get('cyclicAlias');

                return new SingletonFixture();
            },
        );

        $this->expectException(ContainerCyclicAliasException::class);

        $this->child->getAliased('cyclicAlias');
    }

    public function testGetAliasedReachesTheChildBindingWhenTheParentNeverBuiltTheSingleton(): void
    {
        $this->parent->bindSingleton(ServiceFixture::class, [ServiceFixture::class, 'make']);
        $this->parent->bindAlias('parentAlias', ServiceFixture::class);
        $this->child->bind(ServiceFixture::class, [SingletonFixture::class, 'make']);

        // The parent's marker is the child's too, so the child's own binding answers
        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('parentAlias'));
    }

    public function testIsDeferredIsFalseOnceTheChildPublishesTheId(): void
    {
        $this->parent->register(new PublishingProviderFixture());

        $this->child->get(ProvidedFixture::class);

        self::assertFalse($this->child->isDeferred(ProvidedFixture::class));
        self::assertTrue($this->parent->isDeferred(ProvidedFixture::class));
    }

    public function testIsDeferredIsFalseOnceTheParentPublishesTheId(): void
    {
        $this->parent->register(new PublishingProviderFixture());

        $this->parent->get(ProvidedFixture::class);

        self::assertFalse($this->child->isDeferred(ProvidedFixture::class));
    }

    public function testThePublisherOfTheChildComesBeforeThePublisherOfTheParent(): void
    {
        $this->parent->setFromData(new ContainerData(
            callbacks: [SingletonFixture::class => static function (ContainerContract $container): void {
                $container->setSingleton(SingletonFixture::class, new SingletonFixture());
            }],
        ));
        $this->child->setFromData(new ContainerData(
            callbacks: [SingletonFixture::class => static function (ContainerContract $container) use (&$own): void {
                $container->setSingleton(SingletonFixture::class, $own = new SingletonFixture());
            }],
        ));

        $singleton = $this->child->get(SingletonFixture::class);

        self::assertNotNull($own);
        self::assertSame($own, $singleton);
    }

    public function testGetAliasedAsksTheFactoryAgainAfterAFailure(): void
    {
        $calls = 0;

        $this->parent->bindSingleton(SingletonFixture::class, static function () use (&$calls): SingletonFixture {
            if (++$calls === 1) {
                throw new RuntimeException('The factory failed');
            }

            return new SingletonFixture();
        });
        $this->parent->bindAlias('alias', SingletonFixture::class);

        try {
            $this->child->getAliased('alias');

            self::fail('The first call must throw the error of the factory');
        } catch (RuntimeException $exception) {
            self::assertSame('The factory failed', $exception->getMessage());
        }

        self::assertInstanceOf(SingletonFixture::class, $this->child->getAliased('alias'));
    }
}
