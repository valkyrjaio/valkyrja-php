<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Routing\Collection;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Message\Messages;
use Valkyrja\Cli\Interaction\Message\NewLine;
use Valkyrja\Cli\Routing\Collection\RouteCollection;
use Valkyrja\Cli\Routing\Data\ArgumentParameter;
use Valkyrja\Cli\Routing\Data\CliRoutingData;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Data\OptionParameter;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingInvalidRouteNameException;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;

/**
 * Test the Collection class.
 */
final class RouteCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAddVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.collection.route-collection.add');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAllVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.collection.route-collection.all');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.collection.route-collection.get');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.collection.route-collection.has');
    }

    /**
     * Add each route that a vector describes, one call at a time, in order.
     */
    private static function makeVectorCollection(mixed $routes): RouteCollection
    {
        $collection = new RouteCollection();

        foreach ((array) $routes as $route) {
            $collection->add(RouteVectorFixture::route($route));
        }

        return $collection;
    }

    public function testDefaults(): void
    {
        $collection = new RouteCollection();

        self::assertEmpty($collection->all());
        self::assertEmpty($collection->getData()->routes);
        self::assertFalse($collection->has('test'));
    }

    public function testGetThrowsForNonExistentRoute(): void
    {
        $name = 'test';

        $this->expectException(CliRoutingInvalidRouteNameException::class);
        $this->expectExceptionMessage("The route `$name` was not found.");

        $collection = new RouteCollection();

        $collection->get($name);
    }

    public function testAddRoute(): void
    {
        $route = new Route(
            name: 'test',
            description: 'description test',
            handler: static fn (): null => null,
        );

        $collection = new RouteCollection();
        $collection->add($route);

        self::assertSame([$route->getName() => $route], $collection->all());
        self::assertArrayHasKey($route->getName(), $collection->getData()->routes);
        self::assertSame($route, $collection->getData()->routes[$route->getName()]());
        self::assertSame($route, $collection->get($route->getName()));
        self::assertTrue($collection->has($route->getName()));
    }

    public function testSetFromData(): void
    {
        $route = new Route(
            name: 'test',
            description: 'description test',
            handler: static fn (): null => null,
            helpText: [$this, 'getHelpText'],
            arguments: [
                new ArgumentParameter(name: 'test', description: 'test'),
            ],
            options: [
                new OptionParameter(name: 'test', description: 'test'),
            ]
        );

        $data = new CliRoutingData(
            routes: [$route->getName() => $routeClosure = static fn () => $route]
        );

        $collection = new RouteCollection();
        $collection->setFromData($data);

        $routeFromCollection = $collection->get($route->getName());

        self::assertNotEmpty($collection->all());
        self::assertInstanceOf(Route::class, $collection->all()[$route->getName()]);
        self::assertSame([$route->getName() => $routeClosure], $collection->getData()->routes);
        self::assertInstanceOf(Route::class, $routeFromCollection);
        self::assertSame($route->getName(), $routeFromCollection->getName());
        self::assertSame($route->getHelpTextMessage()->getText(), $routeFromCollection->getHelpTextMessage()->getText());
        self::assertSame($route->getHelpTextMessage()->getFormattedText(), $routeFromCollection->getHelpTextMessage()->getFormattedText());
        self::assertSame($route->getDescription(), $routeFromCollection->getDescription());
        self::assertNotEmpty($routeFromCollection->getOptions());
        self::assertNotEmpty($routeFromCollection->getArguments());
        self::assertSame($route->getRouteDispatchedMiddleware(), $routeFromCollection->getRouteDispatchedMiddleware());
        self::assertSame($route->getRouteMatchedMiddleware(), $routeFromCollection->getRouteMatchedMiddleware());
        self::assertSame($route->getThrowableCaughtMiddleware(), $routeFromCollection->getThrowableCaughtMiddleware());
        self::assertSame($route->getProcessExitingMiddleware(), $routeFromCollection->getProcessExitingMiddleware());
        self::assertSame($route->getHandler(), $routeFromCollection->getHandler());
        self::assertTrue($collection->has($route->getName()));
    }

    public function getHelpText(): MessageContract
    {
        return new Messages(
            new Message(text: 'help'),
            new NewLine(),
        );
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAddVectors')]
    public function testAddVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            $input = (array) $input;

            return self::makeVectorCollection($input['routes'])->get((string) $input['name'])->getDescription();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAllVectors')]
    public function testAllVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => array_values(array_map(
            static fn (RouteContract $route): string => $route->getName(),
            self::makeVectorCollection(((array) $input)['routes'])->all()
        )));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetVectors')]
    public function testGetVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            $input = (array) $input;

            return self::makeVectorCollection($input['routes'])->get((string) $input['name'])->getName();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideHasVectors')]
    public function testHasVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool {
            $input = (array) $input;

            return self::makeVectorCollection($input['routes'])->has((string) $input['name']);
        });
    }
}
