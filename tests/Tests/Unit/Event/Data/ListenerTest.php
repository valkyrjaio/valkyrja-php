<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Event\Data;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Event\Data\Listener;
use Valkyrja\Tests\Fixtures\Event\Vector\EventVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function is_array;

/**
 * Test the Listener service.
 */
final class ListenerTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('event.data.listener.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithEventIdVectors(): array
    {
        return VectorLoaderFixture::provide('event.data.listener.with-event-id');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithHandlerVectors(): array
    {
        return VectorLoaderFixture::provide('event.data.listener.with-handler');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithNameVectors(): array
    {
        return VectorLoaderFixture::provide('event.data.listener.with-name');
    }

    /**
     * Build a listener from {eventId, name} with handler-a, run the call on it with the value of "with", and project the result.
     *
     * @param Closure(Listener, mixed, array<string, Closure>): Listener $call    The call to make on the listener
     * @param string                                                     $handler The neutral id of the handler the result should hold
     *
     * @return array{eventId: string, name: string, sameHandler: bool, originalUnchanged: bool}
     */
    private static function runListenerVector(mixed $input, Closure $call, string $handler = 'handler-a'): array
    {
        $input    = is_array($input) ? $input : [];
        $handlers = [
            'handler-a' => static fn (): string => 'handler-a',
            'handler-b' => static fn (): string => 'handler-b',
        ];
        $eventId  = EventVectorFixture::eventClass($input['eventId'] ?? null);
        /** @var non-empty-string $name */
        $name     = (string) ($input['name'] ?? '');
        $listener = new Listener(eventId: $eventId, name: $name, handler: $handlers['handler-a']);
        $result   = $call($listener, $input['with'] ?? null, $handlers);

        return [
            'eventId'           => EventVectorFixture::eventId($result->getEventId()),
            'name'              => $result->getName(),
            'sameHandler'       => $result->getHandler() === $handlers[$handler],
            'originalUnchanged' => $listener->getEventId() === $eventId
                && $listener->getName() === $name
                && $listener->getHandler() === $handlers['handler-a'],
        ];
    }

    public function testEventId(): void
    {
        $class    = self::class;
        $name     = 'test';
        $listener = new Listener(eventId: $class, name: $name, handler: static fn () => null);

        self::assertSame($class, $listener->getEventId());

        $class2    = Listener::class;
        $listener2 = $listener->withEventId($class2);

        self::assertNotSame($listener, $listener2);
        self::assertSame($class2, $listener2->getEventId());
    }

    public function testName(): void
    {
        $class    = self::class;
        $name     = 'test';
        $listener = new Listener(eventId: $class, name: $name, handler: static fn () => null);

        self::assertSame($name, $listener->getName());

        $name2     = 'test2';
        $listener2 = $listener->withName($name2);

        self::assertNotSame($listener, $listener2);
        self::assertSame($name2, $listener2->getName());
    }

    public function testHandler(): void
    {
        $class    = self::class;
        $name     = 'test';
        $handler  = static fn () => null;
        $listener = new Listener(eventId: $class, name: $name, handler: $handler);

        self::assertSame($name, $listener->getName());
        self::assertSame($handler, $listener->getHandler());

        $handler2  = static fn () => 'string';
        $listener2 = $listener->withHandler($handler2);

        self::assertNotSame($listener, $listener2);
        self::assertSame($handler2, $listener2->getHandler());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runListenerVector($input, static fn (Listener $listener): Listener => $listener));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithEventIdVectors')]
    public function testWithEventIdVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runListenerVector(
            $input,
            static fn (Listener $listener, mixed $with): Listener => $listener->withEventId(EventVectorFixture::eventClass($with))
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithHandlerVectors')]
    public function testWithHandlerVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runListenerVector(
            $input,
            static fn (Listener $listener, mixed $with, array $handlers): Listener => $listener->withHandler($handlers[(string) $with]),
            (string) (is_array($input) ? ($input['with'] ?? '') : '')
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithNameVectors')]
    public function testWithNameVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => self::runListenerVector(
            $input,
            /** @param non-empty-string $with */
            static fn (Listener $listener, string $with): Listener => $listener->withName($with)
        ));
    }
}
