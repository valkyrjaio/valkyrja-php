<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Server\Middleware\RequestReceived;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\RedirectResponseContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Server\Middleware\RequestReceived\RedirectTrailingSlashMiddleware;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class RedirectTrailingSlashMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRequestReceivedVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.middleware.request-received.redirect-trailing-slash-middleware.request-received');
    }

    public function testBeforeHandling(): void
    {
        $request    = new ServerRequest();
        $handler    = new RequestReceivedHandler();
        $middleware = new RedirectTrailingSlashMiddleware();

        $result = $middleware->requestReceived($request, $handler);

        self::assertSame($request, $result);
    }

    public function testRedirectResponse(): void
    {
        $request    = new ServerRequest(uri: new Uri(path: '/test/'));
        $request2   = new ServerRequest(uri: new Uri(path: '/test/', query: 'test=foo'));
        $request3   = new ServerRequest(uri: new Uri(path: '/test/', fragment: 'test'));
        $request4   = new ServerRequest(uri: new Uri(path: '/test/', query: 'test=foo', fragment: 'test'));
        $handler    = new RequestReceivedHandler();
        $middleware = new RedirectTrailingSlashMiddleware();

        $result  = $middleware->requestReceived($request, $handler);
        $result2 = $middleware->requestReceived($request2, $handler);
        $result3 = $middleware->requestReceived($request3, $handler);
        $result4 = $middleware->requestReceived($request4, $handler);

        self::assertInstanceOf(RedirectResponseContract::class, $result);
        self::assertInstanceOf(RedirectResponseContract::class, $result2);
        self::assertInstanceOf(RedirectResponseContract::class, $result3);
        self::assertInstanceOf(RedirectResponseContract::class, $result4);
        self::assertSame('/test', $result->getUri()->__toString());
        self::assertSame('/test?test=foo', $result2->getUri()->__toString());
        self::assertSame('/test#test', $result3->getUri()->__toString());
        self::assertSame('/test?test=foo#test', $result4->getUri()->__toString());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRequestReceivedVectors')]
    public function testRequestReceivedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{scheme?: string, username?: string, password?: string, host?: string, port?: int, path: string, query?: string, fragment?: string} $input */
            $scheme  = Scheme::from($input['scheme'] ?? '');
            $request = new ServerRequest(uri: new Uri(...[...$input, 'scheme' => $scheme]));
            $result  = new RedirectTrailingSlashMiddleware()->requestReceived($request, new RequestReceivedHandler());

            $redirected = $result instanceof ResponseContract;

            return [
                'redirected' => $redirected,
                'status'     => $redirected ? $result->getStatusCode()->value : null,
                'location'   => $redirected ? $result->getHeaders()->getHeaderLine('Location') : null,
            ];
        });
    }

    public function testTheUriOfTheRedirectHasAnAbsolutePath(): void
    {
        $result = new RedirectTrailingSlashMiddleware()->requestReceived(
            new ServerRequest(uri: new Uri(path: '/test/')),
            new RequestReceivedHandler()
        );

        self::assertInstanceOf(RedirectResponseContract::class, $result);
        self::assertSame('/test', $result->getUri()->getPath());
    }
}
