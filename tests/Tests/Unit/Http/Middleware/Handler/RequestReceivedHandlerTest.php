<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Middleware\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\Handler\RequestReceivedHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\RequestReceivedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\RequestReceivedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

/**
 * Test the request received handler.
 */
final class RequestReceivedHandlerTest extends HandlerTestCase
{
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRequestReceivedVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.handler.request-received-handler.request-received');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $beforeHandler = new RequestReceivedHandlerFixture($this->container);

        $before = $beforeHandler->requestReceived($this->request);

        self::assertSame($this->request, $before);

        self::assertSame(1, $beforeHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        RequestReceivedMiddlewareChangedFixture::resetCounter();

        $handler = new RequestReceivedHandlerFixture($this->container);

        $handler->add(RequestReceivedMiddlewareChangedFixture::class);
        $before = $handler->requestReceived($this->request);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, RequestReceivedMiddlewareChangedFixture::getCounter());
        self::assertNotSame($this->request, $before);
        self::assertInstanceOf(Response::class, $before);
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        RequestReceivedMiddlewareChangedFixture::resetCounter();
        RequestReceivedMiddlewareFixture::resetCounter();

        $handler = new RequestReceivedHandlerFixture(
            $this->container,
            RequestReceivedMiddlewareFixture::class
        );

        $handler->add(RequestReceivedMiddlewareChangedFixture::class);
        $before = $handler->requestReceived($this->request);

        // One time for each middleware and not once for the last iteration that checks for null nextMiddleware because
        // the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, RequestReceivedMiddlewareChangedFixture::getCounter());
        self::assertSame(1, RequestReceivedMiddlewareFixture::getCounter());
        self::assertNotSame($this->request, $before);
        self::assertInstanceOf(Response::class, $before);
    }

    /**
     * Test the before method.
     */
    public function testBefore(): void
    {
        RequestReceivedMiddlewareChangedFixture::resetCounter();
        RequestReceivedMiddlewareFixture::resetCounter();

        $handler = new RequestReceivedHandlerFixture(
            $this->container,
            RequestReceivedMiddlewareFixture::class,
            RequestReceivedMiddlewareFixture::class
        );

        $before = $handler->requestReceived($this->request);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, RequestReceivedMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, RequestReceivedMiddlewareFixture::getAndResetCounter());
        self::assertSame($this->request, $before);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRequestReceivedVectors')]
    public function testRequestReceivedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{middleware: list<string>, added: list<list<string>>} $input */
            $recorder = new MiddlewareRunRecorderFixture();
            $handler  = new RequestReceivedHandler(self::createVectorMiddlewareContainer($recorder), ...self::vectorMiddlewareClasses($input['middleware']));

            foreach ($input['added'] as $added) {
                $handler->add(...self::vectorMiddlewareClasses($added));
            }

            $request = new ServerRequest();
            $result  = $handler->requestReceived($request);

            return [
                'ran'            => $recorder->ran,
                'shortCircuited' => $result !== $request,
            ];
        });
    }
}
