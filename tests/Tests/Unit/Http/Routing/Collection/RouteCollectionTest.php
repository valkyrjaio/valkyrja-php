<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Collection;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use TypeError;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\HttpRoutingData;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidDynamicRouteNameException;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidRouteNameException;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidRoutePathException;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingInvalidRouteRegexException;
use Valkyrja\Tests\Fixtures\Http\Routing\Collection\CollectionFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Vector\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;

/**
 * Test the Collection service.
 */
final class RouteCollectionTest extends TestCase
{
    use VectorTrait;

    protected const string ROUTE_PATH = '/version';
    protected const string ROUTE_NAME = 'version';

    protected const string DYNAMIC_ROUTE_PATH  = '/{value}';
    protected const string DYNAMIC_ROUTE_REGEX = '/' . Regex::ALPHA . '/';
    protected const string DYNAMIC_ROUTE_NAME  = 'dynamic';

    protected Route $route;
    protected DynamicRoute $dynamicRoute;
    protected RouteCollection $collection;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetAllVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.get-all');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetByNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.get-by-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetByPathVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.get-by-path');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetPathsVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.get-paths');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.has-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasPathVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.collection.route-collection.has-path');
    }

    /**
     * @return array<string, array{RequestMethod}>
     */
    public static function provideRequestMethods(): array
    {
        $methods = [];

        foreach (RequestMethod::all() as $method) {
            $methods[$method->value] = [$method];
        }

        return $methods;
    }

    #[Override]
    protected function setUp(): void
    {
        $this->route = new Route(
            path: self::ROUTE_PATH,
            name: self::ROUTE_NAME,
            handler: static fn (): null => null,
        );

        $this->dynamicRoute = new DynamicRoute(
            path: self::DYNAMIC_ROUTE_PATH,
            name: self::DYNAMIC_ROUTE_NAME,
            regex: self::DYNAMIC_ROUTE_REGEX,
            parameters: [
                new Parameter(name: 'value', regex: Regex::ALPHA),
            ],
            handler: static fn (): null => null,
        );

        $this->collection = new RouteCollection();
        $this->collection->add($this->route);
        $this->collection->add($this->dynamicRoute);
    }

    public function testData(): void
    {
        $routeName = 'version';

        $route = new Route(
            path: "/$routeName",
            name: $routeName,
            handler: static fn (): null => null,
        );

        $data = new HttpRoutingData(
            routes: [
                $routeName => static fn (): RouteContract => $route,
            ]
        );

        $data2 = new HttpRoutingData(
            routes: [
                $routeName => static fn (): RouteContract => $route,
            ]
        );

        $collection = new RouteCollection();
        $collection->setFromData($data);

        $collection2 = new RouteCollection();
        $collection2->add($route);

        $collection3 = new RouteCollection();
        $collection3->setFromData($data2);

        $dataFromCollection  = $collection->getData();
        $dataFromCollection2 = $collection2->getData();
        $dataFromCollection3 = $collection3->getData();

        self::assertNotSame($data, $dataFromCollection);
        self::assertSame($route, $dataFromCollection->routes[$routeName]());
        self::assertSame($route, $dataFromCollection2->routes[$routeName]());
        self::assertSame($route, $dataFromCollection3->routes[$routeName]());
        self::assertSame($routeName, $collection->getByName($routeName)->getName());
        self::assertSame($routeName, $collection2->getByName($routeName)->getName());
        self::assertSame($routeName, $collection3->getByName($routeName)->getName());
    }

    public function testInvalidSerializedRoute(): void
    {
        $this->expectException(TypeError::class);

        $data = new HttpRoutingData(
            routes: [
                'test' => static fn () => new stdClass(),
            ],
            paths: [
                RequestMethod::GET->value => [
                    'test' => 'test',
                ],
            ],
        );

        $collection = new RouteCollection();
        $collection->setFromData($data);

        $collection->getByPath('test', RequestMethod::GET);
    }

    public function testHasPath(): void
    {
        $routePath        = self::ROUTE_PATH;
        $dynamicRoutePath = self::DYNAMIC_ROUTE_PATH;

        $collection = $this->collection;

        self::assertTrue($collection->hasPath($routePath, RequestMethod::ANY));
        self::assertTrue($collection->hasPath($dynamicRoutePath, RequestMethod::ANY));
        self::assertTrue($collection->hasPath($routePath, RequestMethod::GET));
        self::assertTrue($collection->hasPath($dynamicRoutePath, RequestMethod::GET));
        self::assertTrue($collection->hasPath($routePath, RequestMethod::HEAD));
        self::assertTrue($collection->hasPath($dynamicRoutePath, RequestMethod::HEAD));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::POST));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::POST));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::PUT));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::PUT));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::OPTIONS));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::OPTIONS));
    }

    public function testGetByPath(): void
    {
        $routePath        = self::ROUTE_PATH;
        $dynamicRoutePath = self::DYNAMIC_ROUTE_PATH;

        $route        = $this->route;
        $dynamicRoute = $this->dynamicRoute;
        $collection   = $this->collection;

        self::assertSame($route, $collection->getByPath($routePath, RequestMethod::ANY));
        self::assertSame($dynamicRoute, $collection->getByPath($dynamicRoutePath, RequestMethod::ANY));
        self::assertSame($route, $collection->getByPath($routePath, RequestMethod::GET));
        self::assertSame($dynamicRoute, $collection->getByPath($dynamicRoutePath, RequestMethod::GET));
        self::assertSame($route, $collection->getByPath($routePath, RequestMethod::HEAD));
        self::assertSame($dynamicRoute, $collection->getByPath($dynamicRoutePath, RequestMethod::HEAD));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::POST));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::POST));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::PUT));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::PUT));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath($routePath, RequestMethod::OPTIONS));
        self::assertFalse($collection->hasPath($dynamicRoutePath, RequestMethod::OPTIONS));
    }

    public function testGetByPathThrowsForNonExistent(): void
    {
        $path = 'non-existent';

        $this->expectException(HttpRoutingInvalidRoutePathException::class);
        $this->expectExceptionMessage("The path '$path' is not a valid route for the given method 'ANY'");

        $this->collection->getByPath($path, RequestMethod::ANY);
    }

    public function testHasRegex(): void
    {
        $dynamicRouteRegex = self::DYNAMIC_ROUTE_REGEX;
        $routePath         = self::ROUTE_PATH;

        $collection = $this->collection;

        self::assertTrue($collection->hasRegex($dynamicRouteRegex, RequestMethod::ANY));
        self::assertFalse($collection->hasRegex($routePath, RequestMethod::ANY));
        self::assertTrue($collection->hasRegex($dynamicRouteRegex, RequestMethod::GET));
        self::assertFalse($collection->hasRegex($routePath, RequestMethod::GET));
        self::assertTrue($collection->hasRegex($dynamicRouteRegex, RequestMethod::HEAD));
        self::assertFalse($collection->hasRegex($routePath, RequestMethod::HEAD));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::POST));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::PUT));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::PATCH));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::DELETE));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::CONNECT));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::TRACE));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::OPTIONS));
    }

    public function testGetByRegex(): void
    {
        $dynamicRouteRegex = self::DYNAMIC_ROUTE_REGEX;
        $routePath         = self::ROUTE_PATH;

        $dynamicRoute = $this->dynamicRoute;
        $collection   = $this->collection;

        self::assertFalse($collection->hasRegex($routePath, RequestMethod::ANY));
        self::assertSame($dynamicRoute, $collection->getByRegex($dynamicRouteRegex, RequestMethod::ANY));
        self::assertFalse($collection->hasRegex($routePath, RequestMethod::GET));
        self::assertSame($dynamicRoute, $collection->getByRegex($dynamicRouteRegex, RequestMethod::GET));
        self::assertFalse($collection->hasRegex($routePath, RequestMethod::HEAD));
        self::assertSame($dynamicRoute, $collection->getByRegex($dynamicRouteRegex, RequestMethod::HEAD));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::POST));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::PUT));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::PATCH));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::DELETE));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::CONNECT));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::TRACE));
        self::assertFalse($collection->hasRegex($dynamicRouteRegex, RequestMethod::OPTIONS));
    }

    public function testGetByRegexThrowsForNonExistent(): void
    {
        $regex = 'non-existent';

        $this->expectException(HttpRoutingInvalidRouteRegexException::class);
        $this->expectExceptionMessage("The regex '$regex' is not a valid route for the given method 'ANY'");

        $this->collection->getByRegex($regex, RequestMethod::ANY);
    }

    public function testGetPaths(): void
    {
        $routePath        = self::ROUTE_PATH;
        $routeName        = self::ROUTE_NAME;
        $dynamicRoutePath = self::DYNAMIC_ROUTE_PATH;
        $dynamicRouteName = self::DYNAMIC_ROUTE_NAME;

        $collection = $this->collection;

        self::assertSame(
            [
                $routePath        => $routeName,
                $dynamicRoutePath => $dynamicRouteName,
            ],
            $collection->getPaths(RequestMethod::ANY)
        );

        self::assertSame(
            [
                $routePath        => $routeName,
                $dynamicRoutePath => $dynamicRouteName,
            ],
            $collection->getPaths(RequestMethod::GET)
        );

        self::assertSame(
            [
                $routePath        => $routeName,
                $dynamicRoutePath => $dynamicRouteName,
            ],
            $collection->getPaths(RequestMethod::HEAD)
        );

        self::assertEmpty($collection->getPaths(RequestMethod::POST));
        self::assertEmpty($collection->getPaths(RequestMethod::PUT));
        self::assertEmpty($collection->getPaths(RequestMethod::DELETE));
        self::assertEmpty($collection->getPaths(RequestMethod::CONNECT));
        self::assertEmpty($collection->getPaths(RequestMethod::PATCH));
        self::assertEmpty($collection->getPaths(RequestMethod::TRACE));
        self::assertEmpty($collection->getPaths(RequestMethod::OPTIONS));
    }

    public function testGetRegexes(): void
    {
        $dynamicRouteRegex = self::DYNAMIC_ROUTE_REGEX;
        $dynamicRouteName  = self::DYNAMIC_ROUTE_NAME;

        $collection = $this->collection;

        self::assertSame(
            [
                $dynamicRouteRegex => $dynamicRouteName,
            ],
            $collection->getRegexes(RequestMethod::ANY)
        );

        self::assertSame(
            [
                $dynamicRouteRegex => $dynamicRouteName,
            ],
            $collection->getRegexes(RequestMethod::GET)
        );

        self::assertSame(
            [
                $dynamicRouteRegex => $dynamicRouteName,
            ],
            $collection->getRegexes(RequestMethod::HEAD)
        );

        self::assertEmpty($collection->getRegexes(RequestMethod::POST));
        self::assertEmpty($collection->getRegexes(RequestMethod::PUT));
        self::assertEmpty($collection->getRegexes(RequestMethod::DELETE));
        self::assertEmpty($collection->getRegexes(RequestMethod::CONNECT));
        self::assertEmpty($collection->getRegexes(RequestMethod::PATCH));
        self::assertEmpty($collection->getRegexes(RequestMethod::TRACE));
        self::assertEmpty($collection->getRegexes(RequestMethod::OPTIONS));
    }

    public function testHasName(): void
    {
        $routeName        = self::ROUTE_NAME;
        $dynamicRouteName = self::DYNAMIC_ROUTE_NAME;

        $collection = $this->collection;

        self::assertTrue($collection->hasName($routeName));
        self::assertTrue($collection->hasName($dynamicRouteName));
        self::assertFalse($collection->hasName('non-existent'));
    }

    public function testGetByName(): void
    {
        $routeName        = self::ROUTE_NAME;
        $dynamicRouteName = self::DYNAMIC_ROUTE_NAME;

        $route        = $this->route;
        $dynamicRoute = $this->dynamicRoute;
        $collection   = $this->collection;

        self::assertSame($route, $collection->getByName($routeName));
        self::assertSame($dynamicRoute, $collection->getByName($dynamicRouteName));
        self::assertFalse($collection->hasName('non-existent'));
    }

    public function testGetByNameThrowsForNonExistent(): void
    {
        $name = 'non-existent';

        $this->expectException(HttpRoutingInvalidRouteNameException::class);
        $this->expectExceptionMessage("A route with the name '$name' does not exist");

        $this->collection->getByName($name);
    }

    public function testGetAll(): void
    {
        $routeName        = self::ROUTE_NAME;
        $dynamicRouteName = self::DYNAMIC_ROUTE_NAME;

        $route        = $this->route;
        $dynamicRoute = $this->dynamicRoute;
        $collection   = $this->collection;

        self::assertSame(
            [
                $routeName        => $route,
                $dynamicRouteName => $dynamicRoute,
            ],
            $collection->getAll(RequestMethod::ANY)
        );

        self::assertSame(
            [
                $routeName        => $route,
                $dynamicRouteName => $dynamicRoute,
            ],
            $collection->getAll(RequestMethod::GET)
        );

        self::assertSame(
            [
                $routeName        => $route,
                $dynamicRouteName => $dynamicRoute,
            ],
            $collection->getAll(RequestMethod::HEAD)
        );

        self::assertEmpty($collection->getAll(RequestMethod::POST));
        self::assertEmpty($collection->getAll(RequestMethod::PUT));
        self::assertEmpty($collection->getAll(RequestMethod::DELETE));
        self::assertEmpty($collection->getAll(RequestMethod::CONNECT));
        self::assertEmpty($collection->getAll(RequestMethod::PATCH));
        self::assertEmpty($collection->getAll(RequestMethod::TRACE));
        self::assertEmpty($collection->getAll(RequestMethod::OPTIONS));
    }

    public function testGetAllReturnsEachRouteThatSharesAPath(): void
    {
        $handler = static fn (): null => null;

        $index  = new Route(path: '/users', name: 'users.index', handler: $handler, requestMethods: [RequestMethod::GET, RequestMethod::HEAD]);
        $create = new Route(path: '/users', name: 'users.create', handler: $handler, requestMethods: [RequestMethod::POST]);
        $show   = new DynamicRoute(path: '/users/{id}', name: 'users.show', regex: '/show/', parameters: [], handler: $handler, requestMethods: [RequestMethod::GET]);
        $delete = new DynamicRoute(path: '/users/{id}', name: 'users.delete', regex: '/delete/', parameters: [], handler: $handler, requestMethods: [RequestMethod::DELETE]);

        $collection = new RouteCollection();
        $collection->add($index);
        $collection->add($create);
        $collection->add($show);
        $collection->add($delete);

        self::assertSame(
            [
                'users.index'  => $index,
                'users.create' => $create,
                'users.show'   => $show,
                'users.delete' => $delete,
            ],
            $collection->getAll(RequestMethod::ANY)
        );
        self::assertSame(['users.index' => $index, 'users.show' => $show], $collection->getAll(RequestMethod::GET));
        self::assertSame(['users.index' => $index], $collection->getAll(RequestMethod::HEAD));
        self::assertSame(['users.delete' => $delete], $collection->getAll(RequestMethod::DELETE));
        self::assertSame(['users.create' => $create], $collection->getAll(RequestMethod::POST));
    }

    public function testOneMethodGivesTheStaticRoutesBeforeTheDynamicRoutes(): void
    {
        $handler = static fn (): null => null;

        $show   = new DynamicRoute(path: '/users/{id}', name: 'users.show', regex: '/show/', parameters: [], handler: $handler, requestMethods: [RequestMethod::GET]);
        $index  = new Route(path: '/users', name: 'users.index', handler: $handler, requestMethods: [RequestMethod::GET]);
        $create = new Route(path: '/posts', name: 'posts.create', handler: $handler, requestMethods: [RequestMethod::POST]);

        $collection = new RouteCollection();
        $collection->add($show);
        $collection->add($index);
        $collection->add($create);

        self::assertSame(['users.index' => $index, 'users.show' => $show], $collection->getAll(RequestMethod::GET));
        self::assertSame(['/users' => 'users.index', '/users/{id}' => 'users.show'], $collection->getPaths(RequestMethod::GET));
    }

    public function testGetAllReturnsARouteWithTwoMethodsOnce(): void
    {
        $route = new Route(
            path: '/users',
            name: 'users.index',
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::GET, RequestMethod::HEAD],
        );

        $collection = new RouteCollection();
        $collection->add($route);

        self::assertSame(['users.index' => $route], $collection->getAll(RequestMethod::ANY));
    }

    public function testAddRouteWithAnyRequestMethod(): void
    {
        $route = new Route(
            path: self::ROUTE_PATH,
            name: self::ROUTE_NAME,
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::ANY],
        );

        $dynamicRoute = new DynamicRoute(
            path: self::DYNAMIC_ROUTE_PATH,
            name: self::DYNAMIC_ROUTE_NAME,
            regex: self::DYNAMIC_ROUTE_REGEX,
            parameters: [
                new Parameter(name: 'value', regex: Regex::ALPHA),
            ],
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::ANY]
        );

        $collection = new RouteCollection();
        $collection->add($route);
        $collection->add($dynamicRoute);

        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::ANY));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::HEAD));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::GET));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::POST));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::PUT));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::DELETE));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::CONNECT));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::PATCH));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::TRACE));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::OPTIONS));

        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::ANY));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::HEAD));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::GET));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::POST));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PUT));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::DELETE));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::CONNECT));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PATCH));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::TRACE));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::OPTIONS));

        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::ANY));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::HEAD));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::GET));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::POST));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::PUT));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::DELETE));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::CONNECT));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::PATCH));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::TRACE));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::OPTIONS));
    }

    public function testAddRouteWithAnyRequestMethodDirectlyViaHelperMethod(): void
    {
        $route = new Route(
            path: self::ROUTE_PATH,
            name: self::ROUTE_NAME,
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::ANY],
        );

        $dynamicRoute = new DynamicRoute(
            path: self::DYNAMIC_ROUTE_PATH,
            name: self::DYNAMIC_ROUTE_NAME,
            regex: self::DYNAMIC_ROUTE_REGEX,
            parameters: [
                new Parameter(name: 'value', regex: Regex::ALPHA),
            ],
            handler: static fn (): null => null,
            requestMethods: [RequestMethod::ANY]
        );

        // Should not be added to the collection when called with ANY
        $collection = new CollectionFixture();
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::ANY);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::ANY);

        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::ANY));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::HEAD));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::GET));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::POST));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::PUT));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath(self::ROUTE_PATH, RequestMethod::OPTIONS));

        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::ANY));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::HEAD));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::GET));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::POST));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PUT));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::DELETE));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::CONNECT));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PATCH));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::TRACE));
        self::assertFalse($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::OPTIONS));

        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::HEAD);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::GET);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::POST);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::PUT);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::DELETE);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::CONNECT);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::PATCH);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::TRACE);
        $collection->setRouteToRequestMethodWrapper($route, RequestMethod::OPTIONS);

        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::ANY));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::HEAD));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::GET));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::POST));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::PUT));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::DELETE));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::CONNECT));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::PATCH));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::TRACE));
        self::assertTrue($collection->hasPath(self::ROUTE_PATH, RequestMethod::OPTIONS));

        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::HEAD);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::GET);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::POST);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::PUT);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::DELETE);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::CONNECT);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::PATCH);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::TRACE);
        $collection->setRouteToRequestMethodWrapper($dynamicRoute, RequestMethod::OPTIONS);

        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::ANY));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::HEAD));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::GET));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::POST));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PUT));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::DELETE));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::CONNECT));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::PATCH));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::TRACE));
        self::assertTrue($collection->hasPath(self::DYNAMIC_ROUTE_PATH, RequestMethod::OPTIONS));

        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::ANY));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::HEAD));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::GET));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::POST));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::PUT));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::DELETE));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::CONNECT));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::PATCH));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::TRACE));
        self::assertTrue($collection->hasRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::OPTIONS));
    }

    public function testGetRouteFromName(): void
    {
        $name = 'non-existent';

        $this->expectException(HttpRoutingInvalidRouteNameException::class);
        $this->expectExceptionMessage("Invalid name `$name` provided");

        $collection = new CollectionFixture();
        $collection->getRouteFromNameWrapper($name);
    }

    public function testGetDynamicRouteFromName(): void
    {
        $this->expectException(HttpRoutingInvalidDynamicRouteNameException::class);
        $this->expectExceptionMessage('Invalid dynamic route ' . self::ROUTE_NAME);

        $collection = new CollectionFixture();
        $collection->add($this->route);

        $collection->getDynamicRouteFromNameWrapper(self::ROUTE_NAME);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetAllVectors')]
    public function testGetAllVectors(array $case): void
    {
        self::assertVectorSet($case, static function (mixed $input): array {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return array_values(array_map(
                static fn (RouteContract $route): string => $route->getName(),
                $collection->getAll(RequestMethod::from((string) $input['method']))
            ));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetByNameVectors')]
    public function testGetByNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return $collection->getByName((string) $input['name'])->getPath();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetByPathVectors')]
    public function testGetByPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return $collection->getByPath((string) $input['path'], RequestMethod::from((string) $input['method']))->getName();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetPathsVectors')]
    public function testGetPathsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return $collection->getPaths(RequestMethod::from((string) $input['method']));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasNameVectors')]
    public function testHasNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return $collection->hasName((string) $input['name']);
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasPathVectors')]
    public function testHasPathVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input      = RouteVectorFixture::map($input);
            $collection = RouteVectorFixture::collection(RouteVectorFixture::maps($input['routes']));

            return $collection->hasPath((string) $input['path'], RequestMethod::from((string) $input['method']));
        });
    }

    #[DataProvider('provideRequestMethods')]
    public function testAnyReturnsTheRoutesOfEachRequestMethod(RequestMethod $method): void
    {
        $collection = new RouteCollection();
        $collection->add($this->route->withRequestMethods($method));
        $collection->add($this->dynamicRoute->withRequestMethods($method));

        self::assertSame(
            [
                self::ROUTE_PATH         => self::ROUTE_NAME,
                self::DYNAMIC_ROUTE_PATH => self::DYNAMIC_ROUTE_NAME,
            ],
            $collection->getPaths(RequestMethod::ANY)
        );
        self::assertSame(
            [self::DYNAMIC_ROUTE_REGEX => self::DYNAMIC_ROUTE_NAME],
            $collection->getRegexes(RequestMethod::ANY)
        );
        self::assertSame(
            self::ROUTE_NAME,
            $collection->getByPath(self::ROUTE_PATH, RequestMethod::ANY)->getName()
        );
        self::assertSame(
            self::DYNAMIC_ROUTE_NAME,
            $collection->getByRegex(self::DYNAMIC_ROUTE_REGEX, RequestMethod::ANY)->getName()
        );
    }
}
