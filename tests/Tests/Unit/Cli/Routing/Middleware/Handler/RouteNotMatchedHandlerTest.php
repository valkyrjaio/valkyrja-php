<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Routing\Middleware\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Tests\Fixtures\Cli\Middleware\LabelMiddlewareLogFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Middleware\Handler\RouteNotMatchedHandlerFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Middleware\RouteNotMatchedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Middleware\RouteNotMatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Cli\Middleware\Handler\HandlerTestCase;

/**
 * Test the route not matched handler.
 */
final class RouteNotMatchedHandlerTest extends HandlerTestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteNotMatchedVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.middleware.handler.route-not-matched-handler.route-not-matched');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $beforeHandler = new RouteNotMatchedHandlerFixture($this->container);

        $before = $beforeHandler->routeNotMatched($this->input, $this->output);

        self::assertSame($this->output, $before);

        self::assertSame(1, $beforeHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture($this->container);

        $handler->add(RouteNotMatchedMiddlewareChangedFixture::class);
        $before = $handler->routeNotMatched($this->input, $this->output);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getCounter());
        self::assertNotSame($this->output, $before);
        self::assertInstanceOf(OutputContract::class, $before);
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();
        RouteNotMatchedMiddlewareFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture(
            $this->container,
            RouteNotMatchedMiddlewareFixture::class
        );

        $handler->add(RouteNotMatchedMiddlewareChangedFixture::class);
        $before = $handler->routeNotMatched($this->input, $this->output);

        // One time for each middleware and not once for the last iteration that checks for null nextMiddleware because
        // the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, RouteNotMatchedMiddlewareChangedFixture::getCounter());
        self::assertSame(1, RouteNotMatchedMiddlewareFixture::getCounter());
        self::assertNotSame($this->output, $before);
        self::assertInstanceOf(OutputContract::class, $before);
    }

    /**
     * Test the before method.
     */
    public function testBefore(): void
    {
        RouteNotMatchedMiddlewareChangedFixture::resetCounter();
        RouteNotMatchedMiddlewareFixture::resetCounter();

        $handler = new RouteNotMatchedHandlerFixture(
            $this->container,
            RouteNotMatchedMiddlewareFixture::class,
            RouteNotMatchedMiddlewareFixture::class
        );

        $before = $handler->routeNotMatched($this->input, $this->output);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, RouteNotMatchedMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, RouteNotMatchedMiddlewareFixture::getAndResetCounter());
        self::assertSame($this->output, $before);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideRouteNotMatchedVectors')]
    public function testRouteNotMatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input   = (array) $input;
            $handler = new RouteNotMatchedHandler(
                self::makeLabelMiddlewareContainer(),
                ...LabelMiddlewareLogFixture::classesOf((array) $input['middleware'])
            );

            $handler->add(...LabelMiddlewareLogFixture::classesOf((array) $input['added']));
            $handler->routeNotMatched(new Input(), new Output());

            return LabelMiddlewareLogFixture::getLabels();
        });
    }
}
