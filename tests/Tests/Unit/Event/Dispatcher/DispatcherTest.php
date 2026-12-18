<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Dispatcher;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Throwable\Exception\ContainerInvalidReferenceException;
use Valkyrja\Event\Collection\ListenerCollection;
use Valkyrja\Event\Contract\DispatchCollectableEventContract;
use Valkyrja\Event\Data\Listener;
use Valkyrja\Event\Dispatcher\EventDispatcher;
use Valkyrja\Event\Throwable\Exception\EventInvalidEventException;
use Valkyrja\Tests\Fixtures\Event\ArgumentsCapableEventFixture;
use Valkyrja\Tests\Fixtures\Event\DispatchCollectableEventFixture;
use Valkyrja\Tests\Fixtures\Event\EventFixture;
use Valkyrja\Tests\Fixtures\Event\StoppableEventFixture;
use Valkyrja\Tests\Fixtures\Event\Vector\EventVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_all;
use function array_key_exists;
use function array_values;
use function is_array;

/**
 * Test the Dispatcher service.
 */
final class DispatcherTest extends TestCase
{
    use VectorTrait;

    protected static bool $dispatched = false;

    /**
     * Callback test.
     */
    public static function dispatchCallback(DispatchCollectableEventFixture|StoppableEventFixture $event): string
    {
        self::$dispatched = true;

        return 'test';
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchIfHasListenersVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch-if-has-listeners');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchByIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch-by-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchByIdIfHasListenersVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch-by-id-if-has-listeners');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchListenersVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch-listeners');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchListenerVectors(): array
    {
        return VectorLoaderFixture::provide('event.dispatcher.event-dispatcher.dispatch-listener');
    }

    /**
     * A container that binds each event fixture, the same way an application binds its own events.
     */
    private static function containerWithEvents(): Container
    {
        $container = new Container();

        $container->bind(ArgumentsCapableEventFixture::class, static fn (): ArgumentsCapableEventFixture => new ArgumentsCapableEventFixture());
        $container->bind(DispatchCollectableEventFixture::class, static fn (): DispatchCollectableEventFixture => new DispatchCollectableEventFixture());
        $container->bind(EventFixture::class, static fn (): EventFixture => new EventFixture());
        $container->bind(StoppableEventFixture::class, static fn (): StoppableEventFixture => new StoppableEventFixture());

        return $container;
    }

    /**
     * Dispatch the event the input names with a dispatcher that holds the input's listeners, and project the result.
     *
     * @param Closure(EventDispatcher, object, list<Listener>): object $call         The dispatch to make
     * @param bool                                                     $withReceived Whether to project what each handler received
     *
     * @return array<string, mixed>
     */
    private static function runDispatchVector(mixed $input, Closure $call, bool $withReceived = false): array
    {
        $input     = is_array($input) ? $input : [];
        $container = new Container();
        $received  = [];
        $listeners = self::vectorListeners($input['listeners'] ?? [], $received);
        $given     = self::vectorListeners($input['given'] ?? [], $received);
        $event     = EventVectorFixture::makeEvent($input['event'] ?? null);

        $result = $call(new EventDispatcher(self::vectorCollection($listeners), $container), $event, $given);

        $projected = [
            'sameEvent'  => $result === $event,
            'dispatches' => self::vectorDispatches($result),
        ];

        if ($withReceived) {
            $projected['receivedEvent']     = $received !== [] && array_all($received, static fn (array $call): bool => $call['event'] === $event);
            $projected['receivedContainer'] = $received !== [] && array_all($received, static fn (array $call): bool => $call['container'] === $container);
        }

        return $projected;
    }

    /**
     * Dispatch the event id the input names, with a container that binds the input's bindings, and project the result.
     *
     * With no "bindings" key, the container binds the event id to a new event of that id.
     *
     * @param Closure(EventDispatcher, class-string): object $call The dispatch to make
     *
     * @return array{eventId: string, returnsTheResolvedEvent: bool, dispatches: list<mixed>|null}
     */
    private static function runDispatchByIdVector(mixed $input, Closure $call): array
    {
        $input     = is_array($input) ? $input : [];
        $container = new Container();
        $received  = [];
        $listeners = self::vectorListeners($input['listeners'] ?? [], $received);
        $eventId   = $input['eventId'] ?? null;
        $bindings  = array_key_exists('bindings', $input) ? $input['bindings'] : [$eventId => $eventId];
        $resolved  = null;

        foreach (is_array($bindings) ? $bindings : [] as $id => $target) {
            $container->bind(
                EventVectorFixture::eventClass($id),
                static function () use ($target, &$resolved): object {
                    return $resolved = EventVectorFixture::makeEvent($target);
                }
            );
        }

        $result = $call(new EventDispatcher(self::vectorCollection($listeners), $container), EventVectorFixture::eventClass($eventId));

        return [
            'eventId'                 => EventVectorFixture::eventId($result::class),
            'returnsTheResolvedEvent' => $result === $resolved,
            'dispatches'              => self::vectorDispatches($result),
        ];
    }

    /**
     * Create listeners from vector specs whose handler records what it received and returns the spec's "returns".
     *
     * @param list<array{event: mixed, container: ContainerContract}> $received The record of each handler call
     *
     * @return list<Listener>
     */
    private static function vectorListeners(mixed $specs, array &$received): array
    {
        $listeners = [];

        foreach (is_array($specs) ? $specs : [] as $spec) {
            $spec    = is_array($spec) ? $spec : [];
            $returns = $spec['returns'] ?? null;

            $listeners[] = EventVectorFixture::makeListener(
                $spec,
                static function (ContainerContract $container, array $arguments) use ($returns, &$received): mixed {
                    $received[] = ['event' => $arguments['event'] ?? null, 'container' => $container];

                    return $returns;
                }
            );
        }

        return $listeners;
    }

    /**
     * Create a collection that holds the listeners, in order.
     *
     * @param list<Listener> $listeners The listeners
     */
    private static function vectorCollection(array $listeners): ListenerCollection
    {
        $collection = new ListenerCollection();

        foreach ($listeners as $listener) {
            $collection->addListener($listener);
        }

        return $collection;
    }

    /**
     * Project what an event collected, or null for an event that collects nothing.
     *
     * @return list<mixed>|null
     */
    private static function vectorDispatches(object $event): array|null
    {
        return $event instanceof DispatchCollectableEventContract ? array_values($event->getDispatches()) : null;
    }

    /**
     * Test the dispatch method.
     */
    public function testDispatch(): void
    {
        self::$dispatched = false;

        $eventId      = DispatchCollectableEventFixture::class;
        $event        = new DispatchCollectableEventFixture();
        $listenerName = 'listener';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn (ContainerContract $container, array $arguments) => self::dispatchCallback($arguments['event'])
        );

        $collection = new ListenerCollection();

        $collection->addListener($listener);

        $dispatcher = new EventDispatcher(collection: $collection, container: self::containerWithEvents());

        /** @var DispatchCollectableEventFixture $eventAfterDispatch */
        $eventAfterDispatch = $dispatcher->dispatch($event);
        /** @var DispatchCollectableEventFixture $eventAfterDispatchById */
        $eventAfterDispatchById = $dispatcher->dispatchById($eventId);

        self::assertTrue(self::$dispatched);
        self::assertSame(['test'], $eventAfterDispatch->getDispatches());
        self::assertSame(['test'], $eventAfterDispatchById->getDispatches());

        self::$dispatched = false;

        $event2 = new DispatchCollectableEventFixture();

        $collection->addListener($listener->withName('listener2'));
        $collection->addListener($listener->withName('listener3'));

        /** @var DispatchCollectableEventFixture $eventAfterDispatch2 */
        $eventAfterDispatch2 = $dispatcher->dispatch($event2);
        /** @var DispatchCollectableEventFixture $eventAfterDispatchById2 */
        $eventAfterDispatchById2 = $dispatcher->dispatchById($eventId);

        self::assertTrue(self::$dispatched);
        self::assertSame(['test', 'test', 'test'], $eventAfterDispatch2->getDispatches());
        self::assertSame(['test', 'test', 'test'], $eventAfterDispatchById2->getDispatches());

        self::$dispatched = false;
    }

    /**
     * Test the dispatch method.
     */
    public function testDispatchIfHasListeners(): void
    {
        self::$dispatched = false;

        $eventId      = DispatchCollectableEventFixture::class;
        $event        = new DispatchCollectableEventFixture();
        $listenerName = 'listener';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn (ContainerContract $container, array $arguments) => self::dispatchCallback($arguments['event'])
        );

        $collection = new ListenerCollection();

        $dispatcher = new EventDispatcher(collection: $collection, container: self::containerWithEvents());

        $eventAfterDispatch     = $dispatcher->dispatchIfHasListeners($event);
        $eventAfterDispatchById = $dispatcher->dispatchByIdIfHasListeners($eventId);

        self::assertFalse(self::$dispatched);
        self::assertSame($event, $eventAfterDispatch);
        self::assertInstanceOf($eventId, $eventAfterDispatchById);

        $collection->addListener($listener);

        /** @var DispatchCollectableEventFixture $eventAfterDispatch2 */
        $eventAfterDispatch2 = $dispatcher->dispatchIfHasListeners($event);
        /** @var DispatchCollectableEventFixture $eventAfterDispatchById2 */
        $eventAfterDispatchById2 = $dispatcher->dispatchByIdIfHasListeners($eventId);

        self::assertTrue(self::$dispatched);
        self::assertSame(['test'], $eventAfterDispatch2->getDispatches());
        self::assertSame(['test'], $eventAfterDispatchById2->getDispatches());

        self::$dispatched = false;
    }

    /**
     * Test the dispatch method.
     */
    public function testStoppableEventDispatch(): void
    {
        self::$dispatched = false;

        $eventId      = StoppableEventFixture::class;
        $event        = new StoppableEventFixture();
        $listenerName = 'listener';
        $listener     = new Listener(
            eventId: $eventId,
            name: $listenerName,
            handler: static fn (ContainerContract $container, array $arguments) => self::dispatchCallback($arguments['event'])
        );

        $collection = new ListenerCollection();

        $collection->addListener($listener);
        $collection->addListener($listener->withName('listener2'));
        $collection->addListener($listener->withName('listener3'));

        $dispatcher = new EventDispatcher(collection: $collection, container: self::containerWithEvents());

        /** @var StoppableEventFixture $eventAfterDispatch */
        $eventAfterDispatch = $dispatcher->dispatch($event);
        /** @var StoppableEventFixture $eventAfterDispatchById */
        $eventAfterDispatchById = $dispatcher->dispatchById($eventId);

        self::assertTrue(self::$dispatched);
        // Despite there being 3 listeners, there should only be one dispatch because we have isPropagationStopped() as true
        self::assertSame(['test'], $eventAfterDispatch->getDispatches());
        self::assertSame(['test'], $eventAfterDispatchById->getDispatches());

        self::$dispatched = false;
    }

    /**
     * Test dispatchById returns the event that the container is bound to.
     */
    public function testDispatchByIdResolvesTheEventFromTheContainer(): void
    {
        $event = new EventFixture();

        $container = new Container();
        $container->bind(
            EventFixture::class,
            static fn (ContainerContract $container, array $arguments): EventFixture => $event
        );

        $dispatcher = new EventDispatcher(container: $container);

        self::assertSame($event, $dispatcher->dispatchById(EventFixture::class));
    }

    /**
     * Test dispatchById gives the arguments to the container.
     */
    public function testDispatchByIdGivesTheArgumentsToTheContainer(): void
    {
        $argumentsFromContainer = [];

        $container = new Container();
        $container->bind(
            EventFixture::class,
            static function (ContainerContract $container, array $arguments) use (&$argumentsFromContainer): EventFixture {
                $argumentsFromContainer = $arguments;

                return new EventFixture();
            }
        );

        $dispatcher = new EventDispatcher(container: $container);

        $dispatcher->dispatchById(EventFixture::class, ['test']);

        self::assertSame(['test'], $argumentsFromContainer);
    }

    /**
     * Test dispatchById throws where the container is bound to nothing.
     */
    public function testDispatchByIdWithUnboundIdThrows(): void
    {
        $dispatcher = new EventDispatcher();

        $this->expectException(ContainerInvalidReferenceException::class);

        $dispatcher->dispatchById(EventFixture::class);
    }

    /**
     * Test dispatchById throws where the container resolves nothing for the id.
     */
    public function testDispatchByIdWithNonExistentClassThrows(): void
    {
        $dispatcher = new EventDispatcher();

        $this->expectException(ContainerInvalidReferenceException::class);

        $dispatcher->dispatchById('NonExistent\\Class\\Name');
    }

    /**
     * Test dispatchById throws where the container resolves the id to a different type.
     */
    public function testDispatchByIdWithNonEventThrows(): void
    {
        // The alias target is bound, and the alias itself is not, so the container follows the alias.
        $container = new Container();
        $container->bind(DispatchCollectableEventFixture::class, static fn (): DispatchCollectableEventFixture => new DispatchCollectableEventFixture());
        $container->bindAlias(EventFixture::class, DispatchCollectableEventFixture::class);

        $dispatcher = new EventDispatcher(container: $container);

        $this->expectException(EventInvalidEventException::class);
        $this->expectExceptionMessage('Service with `' . EventFixture::class . '` is not an event');

        $dispatcher->dispatchById(EventFixture::class);
    }

    /**
     * Test dispatchById with a class implementing ArgumentsCapableEventContract.
     */
    public function testDispatchByIdWithArgumentsCapableEvent(): void
    {
        $dispatcher = new EventDispatcher(container: self::containerWithEvents());

        /** @var ArgumentsCapableEventFixture $result */
        $result = $dispatcher->dispatchById(ArgumentsCapableEventFixture::class, ['test']);

        self::assertInstanceOf(ArgumentsCapableEventFixture::class, $result);
        self::assertSame(['test'], $result->getArguments());
    }

    /**
     * Test dispatchByIdIfHasListeners throws where the container resolves nothing for the id.
     */
    public function testDispatchByIdIfHasListenersWithNonExistentClassThrows(): void
    {
        $dispatcher = new EventDispatcher(container: self::containerWithEvents());

        $this->expectException(ContainerInvalidReferenceException::class);

        $dispatcher->dispatchByIdIfHasListeners('NonExistent\\Class\\Name');
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchVectors')]
    public function testDispatchVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchVector(
            $input,
            static fn (EventDispatcher $dispatcher, object $event): object => $dispatcher->dispatch($event)
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchIfHasListenersVectors')]
    public function testDispatchIfHasListenersVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchVector(
            $input,
            static fn (EventDispatcher $dispatcher, object $event): object => $dispatcher->dispatchIfHasListeners($event)
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchByIdVectors')]
    public function testDispatchByIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchByIdVector(
            $input,
            static fn (EventDispatcher $dispatcher, string $eventId): object => $dispatcher->dispatchById($eventId)
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchByIdIfHasListenersVectors')]
    public function testDispatchByIdIfHasListenersVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchByIdVector(
            $input,
            static fn (EventDispatcher $dispatcher, string $eventId): object => $dispatcher->dispatchByIdIfHasListeners($eventId)
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchListenersVectors')]
    public function testDispatchListenersVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchVector(
            $input,
            static fn (EventDispatcher $dispatcher, object $event, array $given): object => $dispatcher->dispatchListeners($event, ...$given)
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideDispatchListenerVectors')]
    public function testDispatchListenerVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runDispatchVector(
            $input,
            static fn (EventDispatcher $dispatcher, object $event, array $given): object => $dispatcher->dispatchListener($event, $given[0]),
            true
        ));
    }
}
