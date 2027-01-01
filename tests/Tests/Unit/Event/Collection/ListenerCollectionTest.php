<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Collection;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Event\Collection\ListenerCollection;
use Valkyrja\Event\Data\Contract\ListenerContract;
use Valkyrja\Event\Data\EventData;
use Valkyrja\Event\Data\Listener;
use Valkyrja\Tests\Fixtures\Event\EventFixture;
use Valkyrja\Tests\Fixtures\Event\StoppableEventFixture;
use Valkyrja\Tests\Fixtures\Event\Vector\EventVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;
use function array_map;
use function array_slice;
use function array_values;
use function is_array;
use function strval;

/**
 * Test the Collection service.
 */
final class ListenerCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAddListenerVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.add-listener');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventsWithListenersVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.get-events-with-listeners');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasListenerByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.has-listener-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasListenerVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.has-listener');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasListenersForEventByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.has-listeners-for-event-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasListenersForEventVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.has-listeners-for-event');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRemoveListenerByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.remove-listener-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRemoveListenerVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.remove-listener');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRemoveListenersForEventByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.remove-listeners-for-event-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRemoveListenersForEventVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.remove-listeners-for-event');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetFromDataVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.set-from-data');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetListenersForEventByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.set-listeners-for-event-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetListenersForEventVectors(): array
    {
        return VectorLoaderFixture::provide('event.collection.listener-collection.set-listeners-for-event');
    }

    /**
     * Run the steps of a collection vector on one new collection, and project the result of each step.
     *
     * @return list<mixed>
     */
    private static function runCollectionSteps(mixed $input): array
    {
        $collection = new ListenerCollection();
        $steps      = is_array($input) && is_array($input['steps'] ?? null) ? $input['steps'] : [];
        $results    = [];

        foreach ($steps as $step) {
            /** @var array{call: string, args?: list<mixed>} $step */
            $args = $step['args'] ?? [];

            $results[] = match ($step['call']) {
                'addListener'                 => $collection->addListener(self::listener($args[0])),
                'removeListener'              => $collection->removeListener(self::listener($args[0])),
                'hasListener'                 => $collection->hasListener(self::listener($args[0])),
                'hasListenerById'             => $collection->hasListenerById((string) $args[0]),
                'removeListenerById'          => $collection->removeListenerById((string) $args[0]),
                'hasListenersForEvent'        => $collection->hasListenersForEvent(self::event($args[0])),
                'hasListenersForEventById'    => $collection->hasListenersForEventById(EventVectorFixture::eventClass($args[0])),
                'getListenersForEvent'        => EventVectorFixture::projectListeners($collection->getListenersForEvent(self::event($args[0]))),
                'getListenersForEventById'    => EventVectorFixture::projectListeners($collection->getListenersForEventById(EventVectorFixture::eventClass($args[0]))),
                'setListenersForEvent'        => $collection->setListenersForEvent(self::event($args[0]), ...self::listeners(array_slice($args, 1))),
                'setListenersForEventById'    => $collection->setListenersForEventById(EventVectorFixture::eventClass($args[0]), ...self::listeners(array_slice($args, 1))),
                'removeListenersForEvent'     => $collection->removeListenersForEvent(self::event($args[0])),
                'removeListenersForEventById' => $collection->removeListenersForEventById(EventVectorFixture::eventClass($args[0])),
                'setFromData'                 => $collection->setFromData(self::eventData($args[0])),
                'getData'                     => self::projectData($collection->getData()),
                'getListeners'                => EventVectorFixture::projectListeners($collection->getListeners()),
                'getEvents'                   => array_map(EventVectorFixture::eventId(...), $collection->getEvents()),
                'getEventsWithListeners'      => self::projectEventsWithListeners($collection->getEventsWithListeners()),
                default                       => throw new LogicException("The collection vectors name no call `{$step['call']}`"),
            };
        }

        return $results;
    }

    /**
     * Create a listener from a vector spec.
     */
    private static function listener(mixed $spec): Listener
    {
        return EventVectorFixture::makeListener(is_array($spec) ? $spec : []);
    }

    /**
     * Create listeners from vector specs.
     *
     * @param array<array-key, mixed> $specs The listener specs
     *
     * @return list<Listener>
     */
    private static function listeners(array $specs): array
    {
        return array_values(array_map(self::listener(...), $specs));
    }

    /**
     * Create an event from a vector spec of the form {"event": id}.
     */
    private static function event(mixed $spec): object
    {
        return EventVectorFixture::makeEvent(is_array($spec) ? ($spec['event'] ?? null) : null);
    }

    /**
     * Create the data of a collection from {events: map<id, list<name>>, listeners: map<name, spec>}.
     */
    private static function eventData(mixed $data): EventData
    {
        $data      = is_array($data) ? $data : [];
        $events    = [];
        $listeners = [];

        foreach (is_array($data['events'] ?? null) ? $data['events'] : [] as $eventId => $names) {
            $events[EventVectorFixture::eventClass($eventId)] = [];

            foreach (is_array($names) ? $names : [] as $name) {
                $events[EventVectorFixture::eventClass($eventId)][(string) $name] = (string) $name;
            }
        }

        foreach (is_array($data['listeners'] ?? null) ? $data['listeners'] : [] as $name => $spec) {
            $listener = self::listener($spec);

            $listeners[(string) $name] = static fn (): ListenerContract => $listener;
        }

        return new EventData(events: $events, listeners: $listeners);
    }

    /**
     * Project the data of a collection to {events: map<id, list<name>>, listeners: list<name>}.
     *
     * @return array{events: array<string, list<string>>, listeners: list<string>}
     */
    private static function projectData(EventData $data): array
    {
        $events = [];

        foreach ($data->events as $eventId => $names) {
            $events[EventVectorFixture::eventId($eventId)] = array_map(strval(...), array_values($names));
        }

        return [
            'events'    => $events,
            'listeners' => array_map(strval(...), array_keys($data->listeners)),
        ];
    }

    /**
     * Project the events with their listeners to a list of {event, listeners}.
     *
     * @param array<array-key, array<array-key, ListenerContract>> $eventsWithListeners The events with their listeners
     *
     * @return list<array{event: string, listeners: list<array{name: string, eventId: string}>}>
     */
    private static function projectEventsWithListeners(array $eventsWithListeners): array
    {
        $projected = [];

        foreach ($eventsWithListeners as $eventId => $listeners) {
            $projected[] = [
                'event'     => EventVectorFixture::eventId((string) $eventId),
                'listeners' => EventVectorFixture::projectListeners($listeners),
            ];
        }

        return $projected;
    }

    public function testGetData(): void
    {
        $collection = new ListenerCollection();

        $data = $collection->getData();

        self::assertEmpty($data->listeners);
        self::assertEmpty($data->events);

        $eventId      = EventFixture::class;
        $event        = new EventFixture();
        $listenerName = 'listener';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );

        $collection->addListener($listener);

        $data = $collection->getData();

        self::assertArrayHasKey($listenerName, $data->listeners);
        self::assertSame($listener, $data->listeners[$listenerName]());
        self::assertSame([EventFixture::class => [$listenerName => $listenerName]], $data->events);
        self::assertSame([$listenerName => $listener], $collection->getListeners());
        self::assertSame([EventFixture::class], $collection->getEvents());
        self::assertSame([EventFixture::class => [$listenerName => $listener]], $collection->getEventsWithListeners());
        self::assertSame([$listenerName => $listener], $collection->getListenersForEvent($event));
        self::assertSame([$listenerName => $listener], $collection->getListenersForEventById($eventId));
    }

    public function testFromData(): void
    {
        $eventId       = EventFixture::class;
        $event         = new EventFixture();
        $listenerName  = 'listener';
        $listenerName2 = 'listener2';
        $listener      = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );
        $listener2     = new Listener(
            eventId: $eventId,
            name: $listenerName2,
            handler: static fn () => null
        );

        $data = new EventData(
            events: [EventFixture::class => [$listenerName => $listenerName, $listenerName2 => $listenerName2]],
            listeners: [
                $listenerName  => static fn (): ListenerContract => $listener,
                $listenerName2 => static fn (): ListenerContract => $listener2,
            ]
        );

        $collection = new ListenerCollection();
        $collection->setFromData($data);

        $dataFromCollection = $collection->getData();

        self::assertArrayHasKey($listenerName, $dataFromCollection->listeners);
        self::assertSame($listener, $dataFromCollection->listeners[$listenerName]());
        self::assertArrayHasKey($listenerName2, $dataFromCollection->listeners);
        self::assertSame($listener2, $dataFromCollection->listeners[$listenerName2]());
        self::assertSame($data->events, $dataFromCollection->events);
        self::assertSame([$listenerName => $listener, $listenerName2 => $listener2], $collection->getListeners());
        self::assertSame([EventFixture::class], $collection->getEvents());
        self::assertSame([EventFixture::class => [$listenerName => $listener, $listenerName2 => $listener2]], $collection->getEventsWithListeners());
        self::assertSame([$listenerName => $listener, $listenerName2 => $listener2], $collection->getListenersForEvent($event));
        self::assertSame([$listenerName => $listener, $listenerName2 => $listener2], $collection->getListenersForEventById($eventId));

        $data2 = new EventData(
            events: [EventFixture::class => [$listenerName => $listenerName, $listenerName2 => $listenerName2]],
            listeners: [$listenerName => static fn () => $listener, $listenerName2 => static fn () => $listener2]
        );

        $collection = new ListenerCollection();
        $collection->setFromData($data2);

        $dataFromCollection2 = $collection->getData();

        self::assertSame($data2->listeners, $dataFromCollection2->listeners);
        self::assertSame($data2->events, $dataFromCollection2->events);
        self::assertArrayHasKey($listenerName, $collection->getListeners());
        self::assertArrayHasKey($listenerName2, $collection->getListeners());
        self::assertSame([EventFixture::class], $collection->getEvents());
        self::assertArrayHasKey(EventFixture::class, $collection->getEventsWithListeners());
        self::assertArrayHasKey($listenerName, $collection->getListenersForEvent($event));
        self::assertArrayHasKey($listenerName, $collection->getListenersForEventById($eventId));
        self::assertArrayHasKey($listenerName2, $collection->getListenersForEvent($event));
        self::assertArrayHasKey($listenerName2, $collection->getListenersForEventById($eventId));

        $data3 = new EventData();

        $collection->setFromData($data3);

        $dataFromCollection3 = $collection->getData();

        self::assertEmpty($dataFromCollection3->listeners);
        self::assertEmpty($dataFromCollection3->events);
        self::assertEmpty($collection->getListeners());
        self::assertEmpty($collection->getEvents());
        self::assertEmpty($collection->getEventsWithListeners());
        self::assertEmpty($collection->getListenersForEvent($event));
        self::assertEmpty($collection->getListenersForEventById($eventId));
    }

    public function testAddAndRemoveListener(): void
    {
        $collection = new ListenerCollection();

        $eventId      = EventFixture::class;
        $event        = new EventFixture();
        $listenerName = 'listener';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn () => null
        );

        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListenersForEvent($event));
        self::assertFalse($collection->hasListenersForEventById($eventId));

        $collection->addListener($listener);

        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListenersForEvent($event));
        self::assertTrue($collection->hasListenersForEventById($eventId));

        $collection->removeListener($listener);

        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListenersForEvent($event));
        self::assertFalse($collection->hasListenersForEventById($eventId));

        $collection->addListener($listener);

        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListenersForEvent($event));
        self::assertTrue($collection->hasListenersForEventById($eventId));

        $collection->removeListenerById($listenerName);

        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListenersForEvent($event));
        self::assertFalse($collection->hasListenersForEventById($eventId));

        $collection->setListenersForEvent($event, $listener);

        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListenersForEvent($event));
        self::assertTrue($collection->hasListenersForEventById($eventId));

        $collection->removeListenersForEvent($event);

        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListenersForEvent($event));
        self::assertFalse($collection->hasListenersForEventById($eventId));

        $collection->setListenersForEventById($eventId, $listener);

        self::assertTrue($collection->hasListener($listener));
        self::assertTrue($collection->hasListenerById($listenerName));
        self::assertTrue($collection->hasListenersForEvent($event));
        self::assertTrue($collection->hasListenersForEventById($eventId));

        $collection->removeListenersForEventById($eventId);

        self::assertFalse($collection->hasListener($listener));
        self::assertFalse($collection->hasListenerById($listenerName));
        self::assertFalse($collection->hasListenersForEvent($event));
        self::assertFalse($collection->hasListenersForEventById($eventId));
    }

    public function testSetListenersForEventReplacesTheListenersOfTheEvent(): void
    {
        $collection    = new ListenerCollection();
        $event         = new EventFixture();
        $oldListener   = new Listener(eventId: EventFixture::class, name: 'old', handler: static fn () => null);
        $newListener   = new Listener(eventId: EventFixture::class, name: 'new', handler: static fn () => null);
        $otherListener = new Listener(eventId: StoppableEventFixture::class, name: 'other', handler: static fn () => null);

        $collection->addListener($oldListener);
        $collection->addListener($otherListener);
        $collection->setListenersForEvent($event, $newListener);

        self::assertSame(['new'], array_keys($collection->getListenersForEvent($event)));
        self::assertFalse($collection->hasListenerById('old'));
        self::assertSame(['other' => $otherListener], $collection->getListenersForEventById(StoppableEventFixture::class));
    }

    public function testSetListenersForEventByIdReplacesTheListenersOfTheEvent(): void
    {
        $collection  = new ListenerCollection();
        $eventId     = EventFixture::class;
        $oldListener = new Listener(eventId: $eventId, name: 'old', handler: static fn () => null);
        $newListener = new Listener(eventId: $eventId, name: 'new', handler: static fn () => null);

        $collection->addListener($oldListener);
        $collection->setListenersForEventById($eventId, $newListener);

        self::assertSame(['new'], array_keys($collection->getListenersForEventById($eventId)));
        self::assertFalse($collection->hasListenerById('old'));
    }

    public function testSetListenersForEventByIdWithNoListenersRemovesTheEvent(): void
    {
        $collection = new ListenerCollection();
        $eventId    = EventFixture::class;

        $collection->addListener(new Listener(eventId: $eventId, name: 'old', handler: static fn () => null));
        $collection->setListenersForEventById($eventId);

        self::assertFalse($collection->hasListenersForEventById($eventId));
        self::assertSame([], $collection->getEvents());
        self::assertSame([], $collection->getListeners());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideAddListenerVectors')]
    public function testAddListenerVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventsWithListenersVectors')]
    public function testGetEventsWithListenersVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasListenerByIdVectors')]
    public function testHasListenerByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasListenerVectors')]
    public function testHasListenerVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasListenersForEventByIdVectors')]
    public function testHasListenersForEventByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasListenersForEventVectors')]
    public function testHasListenersForEventVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRemoveListenerByIdVectors')]
    public function testRemoveListenerByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRemoveListenerVectors')]
    public function testRemoveListenerVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRemoveListenersForEventByIdVectors')]
    public function testRemoveListenersForEventByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRemoveListenersForEventVectors')]
    public function testRemoveListenersForEventVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetFromDataVectors')]
    public function testSetFromDataVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetListenersForEventByIdVectors')]
    public function testSetListenersForEventByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetListenersForEventVectors')]
    public function testSetListenersForEventVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runCollectionSteps($input));
    }

    public function testGetEventsWithListenersReturnsEveryEvent(): void
    {
        $first  = new Listener(eventId: EventFixture::class, name: 'first', handler: static fn () => null);
        $second = new Listener(eventId: self::class, name: 'second', handler: static fn () => null);

        $collection = new ListenerCollection();
        $collection->addListener($first);
        $collection->addListener($second);

        self::assertSame(
            [EventFixture::class => ['first' => $first], self::class => ['second' => $second]],
            $collection->getEventsWithListeners()
        );
    }
}
