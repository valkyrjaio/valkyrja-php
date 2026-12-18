<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Event\Collection\Contract;

use Override;
use Psr\EventDispatcher\ListenerProviderInterface;
use Valkyrja\Event\Data\Contract\ListenerContract;
use Valkyrja\Event\Data\EventData;

interface ListenerCollectionContract extends ListenerProviderInterface
{
    /**
     * Get a data representation of the collection.
     */
    public function getData(): EventData;

    /**
     * Set data from a data object.
     */
    public function setFromData(EventData $data): void;

    /**
     * Determine if a listener is registered.
     */
    public function hasListener(ListenerContract $listener): bool;

    /**
     * Determine if a listener is registered by its id.
     */
    public function hasListenerById(string $listenerId): bool;

    /**
     * Add a listener.
     */
    public function addListener(ListenerContract $listener): void;

    /**
     * Remove a listener.
     */
    public function removeListener(ListenerContract $listener): void;

    /**
     * Remove a listener by id.
     */
    public function removeListenerById(string $listenerId): void;

    /**
     * Determine if listeners exist for a given event.
     */
    public function hasListenersForEvent(object $event): bool;

    /**
     * Determine if listeners exist for a given event id.
     *
     * @param class-string $eventId The event class name
     */
    public function hasListenersForEventById(string $eventId): bool;

    /**
     * @inheritDoc
     *
     * @return ListenerContract[]
     */
    #[Override]
    public function getListenersForEvent(object $event): array;

    /**
     * Get all listeners for a given event id.
     *
     * @param class-string $eventId The event class name
     *
     * @return ListenerContract[]
     */
    public function getListenersForEventById(string $eventId): array;

    /**
     * Replace every listener for a given event with the given listeners.
     */
    public function setListenersForEvent(object $event, ListenerContract ...$listeners): void;

    /**
     * Replace every listener for a given event id with the given listeners.
     *
     * @param class-string $eventId The event class name
     */
    public function setListenersForEventById(string $eventId, ListenerContract ...$listeners): void;

    /**
     * Remove all listeners for a given event.
     */
    public function removeListenersForEvent(object $event): void;

    /**
     * Remove all listeners for a given event id.
     *
     * @param class-string $eventId The event class name
     */
    public function removeListenersForEventById(string $eventId): void;

    /**
     * Get all listeners.
     *
     * @return ListenerContract[]
     */
    public function getListeners(): array;

    /**
     * Get all registered event ids with listeners.
     *
     * @return class-string[]
     */
    public function getEvents(): array;

    /**
     * Get all registered events with their listeners.
     *
     * @return array<class-string, ListenerContract[]>
     */
    public function getEventsWithListeners(): array;
}
