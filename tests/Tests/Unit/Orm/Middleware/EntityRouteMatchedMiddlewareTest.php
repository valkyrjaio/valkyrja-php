<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Orm\Middleware;

use PHPUnit\Framework\MockObject\MockObject;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\ParameterContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Orm\Data\EntityCast;
use Valkyrja\Orm\Entity\Contract\EntityContract;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\Orm\Middleware\EntityRouteMatchedMiddleware;
use Valkyrja\Orm\Repository\Contract\RepositoryContract;
use Valkyrja\Tests\Fixtures\Orm\Entity\EntityFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Enum\CastType;
use Valkyrja\View\Factory\Contract\ViewResponseFactoryContract;

final class EntityRouteMatchedMiddlewareTest extends TestCase
{
    protected ContainerContract&MockObject $container;

    protected ManagerContract&MockObject $orm;

    protected ViewResponseFactoryContract&MockObject $responseFactory;

    protected EntityRouteMatchedMiddleware $middleware;

    protected function setUp(): void
    {
        $this->container       = $this->createMock(ContainerContract::class);
        $this->orm             = $this->createMock(ManagerContract::class);
        $this->responseFactory = $this->createMock(ViewResponseFactoryContract::class);

        $this->middleware = new EntityRouteMatchedMiddleware(
            $this->container,
            $this->orm,
            $this->responseFactory
        );
    }

    public function testImplementsRouteMatchedMiddlewareContract(): void
    {
        $this->container->expects($this->never())->method('has');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        self::assertInstanceOf(RouteMatchedMiddlewareContract::class, $this->middleware);
    }

    public function testRouteMatchedWithNonDynamicRoute(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request = self::createStub(ServerRequestContract::class);
        $route   = self::createStub(RouteContract::class);
        $handler = $this->createMock(RouteMatchedHandlerContract::class);

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->with($request, $route)
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertSame($route, $result);
    }

    public function testRouteMatchedWithNoParameters(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request = self::createStub(ServerRequestContract::class);
        $route   = $this->createMock(DynamicRouteContract::class);
        $handler = $this->createMock(RouteMatchedHandlerContract::class);

        $route
            ->expects($this->once())
            ->method('getParameters')
            ->willReturn([]);

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->with($request, $route)
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertSame($route, $result);
    }

    public function testRouteMatchedWithNonCastParameters(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request   = self::createStub(ServerRequestContract::class);
        $route     = $this->createMock(DynamicRouteContract::class);
        $handler   = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter = $this->createMock(ParameterContract::class);
        $cast      = new Cast(type: CastType::string);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(false);

        $parameter
            ->expects($this->never())
            ->method('getCast');

        $parameter
            ->expects($this->never())
            ->method('getValue');

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->with($parameter)
            ->willReturnSelf();

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedWithNonEntityParameter(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request   = self::createStub(ServerRequestContract::class);
        $route     = $this->createMock(DynamicRouteContract::class);
        $handler   = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter = $this->createMock(ParameterContract::class);
        $cast      = new Cast(type: CastType::string);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->once())
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->never())
            ->method('getValue');

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->with($parameter)
            ->willReturnSelf();

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedWithEntityParameterAlreadyResolved(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request   = self::createStub(ServerRequestContract::class);
        $route     = $this->createMock(DynamicRouteContract::class);
        $handler   = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter = $this->createMock(ParameterContract::class);
        $entity    = self::createStub(EntityContract::class);

        $entityClass = $entity::class;
        $cast        = new Cast(type: $entityClass);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->once())
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn($entity);

        $parameter
            ->expects($this->once())
            ->method('withValue')
            ->with($entity)
            ->willReturnSelf();

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->willReturnSelf();

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedReturnsNotFoundResponseWhenEntityNotFound(): void
    {
        $this->container->expects($this->never())->method('get');

        $request    = self::createStub(ServerRequestContract::class);
        $route      = $this->createMock(DynamicRouteContract::class);
        $handler    = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter  = $this->createMock(ParameterContract::class);
        $repository = $this->createMock(RepositoryContract::class);
        $response   = self::createStub(ResponseContract::class);

        $entityClass = EntityFixture::class;
        $cast        = new Cast(type: $entityClass);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->exactly(2))
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn(999);

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $this->orm
            ->expects($this->once())
            ->method('createRepository')
            ->with($entityClass)
            ->willReturn($repository);

        $repository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        $this->responseFactory
            ->expects($this->once())
            ->method('createResponseFromView')
            ->with('errors/404', [], StatusCode::NOT_FOUND, null)
            ->willReturn($response);

        $handler
            ->expects($this->never())
            ->method('routeMatched');

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(ResponseContract::class, $result);
    }

    public function testRouteMatchedReturnsBadRequestResponseForInvalidValue(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->orm->expects($this->never())->method('createRepository');

        $request   = self::createStub(ServerRequestContract::class);
        $route     = $this->createMock(DynamicRouteContract::class);
        $handler   = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter = $this->createMock(ParameterContract::class);
        $response  = self::createStub(ResponseContract::class);

        $entityClass = EntityFixture::class;
        $cast        = new Cast(type: $entityClass);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->once())
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn('');

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $this->responseFactory
            ->expects($this->once())
            ->method('createResponseFromView')
            ->with('errors/400', [], StatusCode::BAD_REQUEST, null)
            ->willReturn($response);

        $handler
            ->expects($this->never())
            ->method('routeMatched');

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(ResponseContract::class, $result);
    }

    public function testRouteMatchedWithEntityCastAndCustomColumn(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request    = self::createStub(ServerRequestContract::class);
        $route      = $this->createMock(DynamicRouteContract::class);
        $handler    = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter  = $this->createMock(ParameterContract::class);
        $repository = $this->createMock(RepositoryContract::class);
        $entity     = self::createStub(EntityContract::class);

        $entityClass = EntityFixture::class;
        $cast        = new EntityCast(type: $entityClass, column: 'slug');

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->exactly(2))
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn('john-doe');

        $parameter
            ->expects($this->once())
            ->method('withValue')
            ->with($entity)
            ->willReturnSelf();

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->willReturnSelf();

        $this->orm
            ->expects($this->once())
            ->method('createRepository')
            ->with($entityClass)
            ->willReturn($repository);

        $repository
            ->expects($this->once())
            ->method('findBy')
            ->willReturn($entity);

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedWithEntityCastAndEmptyColumn(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request    = self::createStub(ServerRequestContract::class);
        $route      = $this->createMock(DynamicRouteContract::class);
        $handler    = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter  = $this->createMock(ParameterContract::class);
        $repository = $this->createMock(RepositoryContract::class);
        $entity     = self::createStub(EntityContract::class);

        $entityClass = EntityFixture::class;
        $cast        = new EntityCast(type: $entityClass, column: '');

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->exactly(2))
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn('john-doe');

        $parameter
            ->expects($this->once())
            ->method('withValue')
            ->with($entity)
            ->willReturnSelf();

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->willReturnSelf();

        $this->orm
            ->expects($this->once())
            ->method('createRepository')
            ->with($entityClass)
            ->willReturn($repository);

        $repository
            ->expects($this->never())
            ->method('findBy');

        $repository
            ->expects($this->once())
            ->method('find')
            ->with('john-doe')
            ->willReturn($entity);

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedWithEntityFoundById(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $request    = self::createStub(ServerRequestContract::class);
        $route      = $this->createMock(DynamicRouteContract::class);
        $handler    = $this->createMock(RouteMatchedHandlerContract::class);
        $parameter  = $this->createMock(ParameterContract::class);
        $repository = $this->createMock(RepositoryContract::class);
        $entity     = self::createStub(EntityContract::class);

        $entityClass = EntityFixture::class;
        $cast        = new Cast(type: $entityClass);

        $parameter
            ->expects($this->never())
            ->method('getName');

        $parameter
            ->expects($this->once())
            ->method('hasCast')
            ->willReturn(true);

        $parameter
            ->expects($this->exactly(2))
            ->method('getCast')
            ->willReturn($cast);

        $parameter
            ->expects($this->once())
            ->method('getValue')
            ->willReturn(42);

        $parameter
            ->expects($this->once())
            ->method('withValue')
            ->with($entity)
            ->willReturnSelf();

        $route
            ->expects($this->exactly(2))
            ->method('getParameters')
            ->willReturn([$parameter]);

        $route
            ->expects($this->once())
            ->method('withParameters')
            ->willReturnSelf();

        $this->orm
            ->expects($this->once())
            ->method('createRepository')
            ->with($entityClass)
            ->willReturn($repository);

        $repository
            ->expects($this->once())
            ->method('find')
            ->with(42)
            ->willReturn($entity);

        $handler
            ->expects($this->once())
            ->method('routeMatched')
            ->willReturn($route);

        $result = $this->middleware->routeMatched($request, $route, $handler);

        self::assertInstanceOf(DynamicRouteContract::class, $result);
    }

    public function testRouteMatchedReadsAnEntityAfterAParameterOfAnotherType(): void
    {
        $this->container->expects($this->never())->method('get');
        $this->responseFactory->expects($this->never())->method('createResponseFromView');

        $entity     = self::createStub(EntityContract::class);
        $repository = self::createStub(RepositoryContract::class);
        $repository->method('find')->willReturn($entity);

        $this->orm
            ->expects($this->once())
            ->method('createRepository')
            ->with(EntityFixture::class)
            ->willReturn($repository);

        $text = self::createStub(ParameterContract::class);
        $text->method('hasCast')->willReturn(false);

        $id = $this->createMock(ParameterContract::class);
        $id->method('hasCast')->willReturn(true);
        $id->method('getCast')->willReturn(new Cast(type: EntityFixture::class));
        $id->method('getValue')->willReturn(42);
        $id
            ->expects($this->once())
            ->method('withValue')
            ->with($entity)
            ->willReturnSelf();

        $route = $this->createMock(DynamicRouteContract::class);
        $route->method('getParameters')->willReturn([$text, $id]);
        $route
            ->expects($this->once())
            ->method('withParameters')
            ->with($text, $id)
            ->willReturnSelf();

        $handler = self::createStub(RouteMatchedHandlerContract::class);
        $handler->method('routeMatched')->willReturnArgument(1);

        self::assertSame(
            $route,
            $this->middleware->routeMatched(self::createStub(ServerRequestContract::class), $route, $handler)
        );
    }
}
