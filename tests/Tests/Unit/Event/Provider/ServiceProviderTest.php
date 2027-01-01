<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Provider;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use ReflectionClass;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Attribute\Collector\Contract\CollectorContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Event\Collection\Contract\ListenerCollectionContract;
use Valkyrja\Event\Collection\ListenerCollection;
use Valkyrja\Event\Collector\AttributeListenerCollector;
use Valkyrja\Event\Collector\Contract\ListenerCollectorContract;
use Valkyrja\Event\Data\EventData;
use Valkyrja\Event\Data\Listener;
use Valkyrja\Event\Dispatcher\Contract\EventDispatcherContract;
use Valkyrja\Event\Dispatcher\EventDispatcher;
use Valkyrja\Event\Provider\Contract\ListenerProviderContract;
use Valkyrja\Event\Provider\EventServiceProvider;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Tests\Fixtures\Event\Provider\ListenerProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_keys;
use function array_map;
use function in_array;
use function is_array;

/**
 * Test the ServiceProvider.
 */
final class ServiceProviderTest extends ServiceProviderTestCase
{
    use VectorTrait;

    /** @inheritDoc */
    protected static string $provider = EventServiceProvider::class;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishersVectors(): array
    {
        return VectorLoaderFixture::provide('event.provider.event-service-provider.publishers');
    }

    public function testExpectedPublishers(): void
    {
        self::assertArrayHasKey(ListenerCollectorContract::class, new EventServiceProvider()->publishers());
        self::assertArrayHasKey(EventDispatcherContract::class, new EventServiceProvider()->publishers());
        self::assertArrayHasKey(ListenerCollectionContract::class, new EventServiceProvider()->publishers());
        self::assertArrayHasKey(EventData::class, new EventServiceProvider()->publishers());
    }

    /**
     * @throws Exception
     */
    public function testPublishAttributesCollector(): void
    {
        $this->container->setSingleton(CollectorContract::class, self::createStub(CollectorContract::class));

        $callback = new EventServiceProvider()->publishers()[ListenerCollectorContract::class];
        $callback($this->container);

        self::assertInstanceOf(AttributeListenerCollector::class, $this->container->getSingleton(ListenerCollectorContract::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishAttributesCollectorWithoutAttributesOrReflector(): void
    {
        $callback = new EventServiceProvider()->publishers()[ListenerCollectorContract::class];
        $callback($this->container);

        self::assertInstanceOf(AttributeListenerCollector::class, $this->container->getSingleton(ListenerCollectorContract::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishDispatcher(): void
    {
        $this->container->setSingleton(ListenerCollectionContract::class, self::createStub(ListenerCollectionContract::class));

        $callback = new EventServiceProvider()->publishers()[EventDispatcherContract::class];
        $callback($this->container);

        self::assertInstanceOf(EventDispatcher::class, $this->container->getSingleton(EventDispatcherContract::class));
    }

    public function testPublishCollectionWithCustomDataProvided(): void
    {
        $this->container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $this->container->setSingleton(EventData::class, new EventData());
        $application->method('getDebugMode')->willReturn(false);

        $callback = new EventServiceProvider()->publishers()[ListenerCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(ListenerCollection::class, $this->container->getSingleton(ListenerCollectionContract::class));
    }

    public function testPublishCollectionWithData(): void
    {
        $eventId      = self::class;
        $listenerName = 'listener-name';
        $data         = new EventData(
            events: [$eventId => [$listenerName]],
            listeners: [
                $listenerName => new Listener(
                    eventId: $eventId,
                    name: $listenerName,
                    handler: static fn () => null
                ),
            ]
        );

        $this->container->setSingleton(ApplicationContract::class, $application = self::createStub(ApplicationContract::class));
        $this->container->setSingleton(ListenerCollectorContract::class, self::createStub(ListenerCollectorContract::class));
        $this->container->setSingleton(EventData::class, $data);
        $application->method('getDebugMode')->willReturn(false);

        self::assertFalse($this->container->has(ListenerCollectionContract::class));

        $callback = new EventServiceProvider()->publishers()[ListenerCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(ListenerCollection::class, $collection = $this->container->getSingleton(ListenerCollectionContract::class));
        self::assertTrue($this->container->has(EventData::class));
        self::assertTrue($collection->hasListenersForEventById($eventId));
        self::assertTrue($collection->hasListenerById($listenerName));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutData(): void
    {
        $this->container->register(new EventServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(ListenerCollectorContract::class, $collector = $this->createMock(ListenerCollectorContract::class));
        $application->method('getDebugMode')->willReturn(false);

        $eventId      = self::class;
        $listenerName = 'listener-name';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );

        $collector->expects($this->once())->method('getListeners')->willReturn([$listener]);

        $application->expects($this->once())->method('getEventProviders')->willReturn([new ListenerProviderFixture()]);

        self::assertTrue($this->container->has(EventData::class));

        $callback = new EventServiceProvider()->publishers()[ListenerCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(ListenerCollection::class, $collection = $this->container->getSingleton(ListenerCollectionContract::class));
        self::assertTrue($this->container->has(EventData::class));
        self::assertContains($eventId, $collection->getEvents());
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenersForEventById($eventId));
        self::assertContains(ListenerProviderFixture::class, $collection->getEvents());
        self::assertTrue($collection->hasListenerById('listener-from-provider-name'));
        self::assertTrue($collection->hasListenersForEventById(ListenerProviderFixture::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutDataDebugModeTrue(): void
    {
        $this->container->register(new EventServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(ListenerCollectorContract::class, $collector = $this->createMock(ListenerCollectorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        $eventId      = self::class;
        $listenerName = 'listener-name';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );

        $collector->expects($this->once())->method('getListeners')->willReturn([$listener]);

        $application->expects($this->once())->method('getEventProviders')->willReturn([new ListenerProviderFixture()]);

        self::assertTrue($this->container->has(EventData::class));

        $callback = new EventServiceProvider()->publishers()[ListenerCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(ListenerCollection::class, $collection = $this->container->getSingleton(ListenerCollectionContract::class));
        self::assertTrue($this->container->has(EventData::class));
        self::assertContains($eventId, $collection->getEvents());
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenersForEventById($eventId));
        self::assertContains(ListenerProviderFixture::class, $collection->getEvents());
        self::assertTrue($collection->hasListenerById('listener-from-provider-name'));
        self::assertTrue($collection->hasListenersForEventById(ListenerProviderFixture::class));
    }

    /**
     * @throws Exception
     */
    public function testPublishCollectionWithoutDataNoListeners(): void
    {
        $this->container->register(new EventServiceProvider());

        $this->container->setSingleton(ApplicationContract::class, $application = $this->createMock(ApplicationContract::class));
        $this->container->setSingleton(ListenerCollectorContract::class, $collector = $this->createMock(ListenerCollectorContract::class));
        $application->method('getDebugMode')->willReturn(true);

        $eventId      = self::class;
        $listenerName = 'listener-name';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );

        $collector->expects($this->never())->method('getListeners')->willReturn([$listener]);

        $application->expects($this->once())->method('getEventProviders')->willReturn([]);

        self::assertTrue($this->container->has(EventData::class));

        $callback = new EventServiceProvider()->publishers()[ListenerCollectionContract::class];
        $callback($this->container);

        self::assertInstanceOf(ListenerCollection::class, $collection = $this->container->getSingleton(ListenerCollectionContract::class));
        self::assertTrue($this->container->has(EventData::class));
        self::assertNotContains($eventId, $collection->getEvents());
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenersForEventById($eventId));
        self::assertNotContains(ListenerProviderFixture::class, $collection->getEvents());
        self::assertFalse($collection->hasListenerById('listener-from-provider-name'));
        self::assertFalse($collection->hasListenersForEventById(ListenerProviderFixture::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishersVectors')]
    public function testPublishersVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): bool => in_array(
            is_array($input) ? ($input['key'] ?? null) : null,
            array_map(
                static fn (string $binding): string => new ReflectionClass($binding)->getShortName(),
                array_keys(new EventServiceProvider()->publishers())
            ),
            true
        ));
    }

    public function testPublishDataReadsEveryListenerOfEveryProvider(): void
    {
        $listeners = [];

        foreach (['one', 'two', 'three', 'four'] as $name) {
            $listeners[] = new Listener(eventId: self::class, name: $name, handler: static fn () => null);
        }

        $first = self::createStub(ListenerProviderContract::class);
        $first->method('getListenerClasses')->willReturn([self::class, ListenerCollection::class]);
        $first->method('getListeners')->willReturn([$listeners[0], $listeners[1]]);

        $second = self::createStub(ListenerProviderContract::class);
        $second->method('getListenerClasses')->willReturn([EventDispatcher::class]);
        $second->method('getListeners')->willReturn([$listeners[2]]);

        $application = self::createStub(ApplicationContract::class);
        $application->method('getEventProviders')->willReturn([$first, $second]);

        $collector = $this->createMock(ListenerCollectorContract::class);
        $collector
            ->expects($this->once())
            ->method('getListeners')
            ->with(self::class, ListenerCollection::class, EventDispatcher::class)
            ->willReturn([$listeners[3]]);

        $collection = new ListenerCollection();

        $this->container->setSingleton(ApplicationContract::class, $application);
        $this->container->setSingleton(ListenerCollectorContract::class, $collector);
        $this->container->setSingleton(ListenerCollectionContract::class, $collection);

        EventServiceProvider::publishData($this->container);

        self::assertEqualsCanonicalizing(['one', 'two', 'three', 'four'], array_keys($collection->getListeners()));
    }

    public function testPublishCollectionInDebugModeReadsNoCachedData(): void
    {
        $application = self::createStub(ApplicationContract::class);
        $application->method('getDebugMode')->willReturn(true);
        $application->method('getEventProviders')->willReturn([]);

        $cached = new Listener(eventId: self::class, name: 'cached', handler: static fn () => null);

        $container = self::createStub(ContainerContract::class);
        $container
            ->method('getSingleton')
            ->willReturnCallback(static fn (string $id): object => match ($id) {
                ApplicationContract::class => $application,
                EventData::class           => new EventData(events: [self::class => ['cached']], listeners: ['cached' => $cached]),
                default                    => new ListenerCollection(),
            });

        $collection = null;
        $container
            ->method('setSingleton')
            ->willReturnCallback(static function (string $id, object $instance) use (&$collection, $container): ContainerContract {
                if ($id === ListenerCollectionContract::class) {
                    $collection = $instance;
                }

                return $container;
            });

        EventServiceProvider::publishListenerCollection($container);

        self::assertInstanceOf(ListenerCollection::class, $collection);
        self::assertSame([], $collection->getListeners());
    }
}
