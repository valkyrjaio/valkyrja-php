<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Event\Vector;

use LogicException;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Event\Data\Contract\ListenerContract;
use Valkyrja\Event\Data\Listener;
use Valkyrja\Tests\Fixtures\Event\DispatchCollectableEventFixture;
use Valkyrja\Tests\Fixtures\Event\EventFixture;
use Valkyrja\Tests\Fixtures\Event\StoppableEventFixture;

use function array_search;
use function array_values;
use function is_string;

/**
 * Maps the neutral event ids of the event vectors to fixture classes, and projects listeners to neutral data.
 */
final class EventVectorFixture
{
    /**
     * The fixture class of each neutral event id.
     *
     * @var array<string, class-string>
     */
    public const array EVENTS = [
        'plain-event'       => EventFixture::class,
        'other-event'       => OtherEventFixture::class,
        'unknown-event'     => UnknownEventFixture::class,
        'collectable-event' => DispatchCollectableEventFixture::class,
        'stoppable-event'   => StoppableEventFixture::class,
        'unstopped-event'   => UnstoppedEventFixture::class,
        'not-an-event'      => NotAnEventFixture::class,
    ];

    /**
     * Get the fixture class of a neutral event id.
     *
     * @return class-string
     */
    public static function eventClass(mixed $id): string
    {
        if (! is_string($id) || ! isset(self::EVENTS[$id])) {
            throw new LogicException('No fixture class maps the event id ' . (is_string($id) ? $id : '(not a string)'));
        }

        return self::EVENTS[$id];
    }

    /**
     * Get the neutral event id of a fixture class.
     */
    public static function eventId(string $class): string
    {
        $id = array_search($class, self::EVENTS, true);

        if (! is_string($id)) {
            throw new LogicException("No event id maps the class $class");
        }

        return $id;
    }

    /**
     * Create a new object of a neutral event id.
     */
    public static function makeEvent(mixed $id): object
    {
        $class = self::eventClass($id);

        return new $class();
    }

    /**
     * Create a listener from a spec of the form {"event": id, "name": name}.
     *
     * @param array<array-key, mixed>                                        $spec    The listener spec
     * @param (callable(ContainerContract, array<string, mixed>):mixed)|null $handler The handler, or null for one that returns nothing
     */
    public static function makeListener(array $spec, callable|null $handler = null): Listener
    {
        /** @var non-empty-string $name */
        $name = (string) $spec['name'];

        return new Listener(
            eventId: self::eventClass($spec['event']),
            name: $name,
            handler: $handler ?? static fn (): mixed => null,
        );
    }

    /**
     * Project a listener to {name, eventId}.
     *
     * @return array{name: string, eventId: string}
     */
    public static function projectListener(ListenerContract $listener): array
    {
        return [
            'name'    => $listener->getName(),
            'eventId' => self::eventId($listener->getEventId()),
        ];
    }

    /**
     * Project listeners, in order, to a list of {name, eventId}.
     *
     * @param array<array-key, ListenerContract> $listeners The listeners
     *
     * @return list<array{name: string, eventId: string}>
     */
    public static function projectListeners(array $listeners): array
    {
        $projected = [];

        foreach (array_values($listeners) as $listener) {
            $projected[] = self::projectListener($listener);
        }

        return $projected;
    }
}
