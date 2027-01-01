<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Psr;

use PHPUnit\Framework\MockObject\Exception;
use Throwable;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Psr\ServerRequest as PsrServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Handler\RequestHandler;
use Valkyrja\Http\Server\Psr\RequestHandler as PsrRequestHandler;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Class RequestHandlerTest.
 */
final class RequestHandlerTest extends TestCase
{
    /**
     * @throws Throwable
     * @throws Exception
     */
    public function testHandle(): void
    {
        $value = 'test';

        $body = new Stream();
        $body->write($value);
        $body->rewind();

        $response   = new Response(body: $body);
        $request    = new ServerRequest();
        $psrRequest = new PsrServerRequest(request: $request);

        $router = $this->createMock(Router::class);
        $router
            ->expects($this->once())
            ->method('dispatch')
            ->withAnyParameters()
            ->willReturn($response);

        $container = new Container();

        $requestHandler    = new RequestHandler(
            container: $container,
            router: $router,
        );
        $psrRequestHandler = new PsrRequestHandler(
            requestHandler: $requestHandler
        );

        $handledResponse = $psrRequestHandler->handle($psrRequest);

        self::assertSame($value, (string) $handledResponse->getBody());
        self::assertSame($response, $container->get(ResponseContract::class));
    }

    /**
     * @throws Throwable
     */
    public function testHandleAddsTheCollectedCookies(): void
    {
        $container = new Container();
        $router    = self::createStub(Router::class);
        $router->method('dispatch')->willReturnCallback(static function () use ($container): ResponseContract {
            $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('theme', 'dark'));

            return new Response();
        });

        $response = new PsrRequestHandler(new RequestHandler(container: $container, router: $router), $container)
            ->handle(new PsrServerRequest(request: new ServerRequest()));

        self::assertStringStartsWith('theme=dark;', $response->getHeaderLine('Set-Cookie'));
    }
}
