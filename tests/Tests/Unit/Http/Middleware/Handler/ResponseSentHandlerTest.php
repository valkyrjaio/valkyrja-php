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
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\Handler\ResponseSentHandlerFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareHandlerVectorTrait;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

/**
 * Test the response sent handler.
 */
final class ResponseSentHandlerTest extends HandlerTestCase
{
    use MiddlewareHandlerVectorTrait;
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideResponseSentVectors(): array
    {
        return VectorLoaderFixture::provide('http.middleware.handler.response-sent-handler.response-sent');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $responseSentHandler = new ResponseSentHandlerFixture($this->container);

        $responseSentHandler->responseSent($this->request, $this->response);

        self::assertSame(1, $responseSentHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        ResponseSentMiddlewareChangedFixture::resetCounter();

        $handler = new ResponseSentHandlerFixture($this->container);

        $handler->add(ResponseSentMiddlewareChangedFixture::class);
        $handler->responseSent($this->request, $this->response);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, ResponseSentMiddlewareChangedFixture::getCounter());
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        ResponseSentMiddlewareChangedFixture::resetCounter();
        ResponseSentMiddlewareFixture::resetCounter();

        $handler = new ResponseSentHandlerFixture(
            $this->container,
            ResponseSentMiddlewareFixture::class
        );

        $handler->add(ResponseSentMiddlewareChangedFixture::class);
        $handler->responseSent($this->request, $this->response);

        // One time for each middleware and not once for the last iteration that checks for null nextMiddleware because
        // the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, ResponseSentMiddlewareChangedFixture::getCounter());
        self::assertSame(1, ResponseSentMiddlewareFixture::getCounter());
    }

    /**
     * Test the response sent method.
     */
    public function testResponseSent(): void
    {
        ResponseSentMiddlewareChangedFixture::resetCounter();
        ResponseSentMiddlewareFixture::resetCounter();

        $handler = new ResponseSentHandlerFixture(
            $this->container,
            ResponseSentMiddlewareFixture::class,
            ResponseSentMiddlewareFixture::class
        );

        $handler->responseSent($this->request, $this->response);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, ResponseSentMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, ResponseSentMiddlewareFixture::getAndResetCounter());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideResponseSentVectors')]
    public function testResponseSentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{middleware: list<string>, added: list<list<string>>} $input */
            $recorder = new MiddlewareRunRecorderFixture();
            $handler  = new ResponseSentHandler(self::createVectorMiddlewareContainer($recorder), ...self::vectorMiddlewareClasses($input['middleware']));

            foreach ($input['added'] as $added) {
                $handler->add(...self::vectorMiddlewareClasses($added));
            }

            $handler->responseSent(new ServerRequest(), new Response());

            return ['ran' => $recorder->ran];
        });
    }
}
