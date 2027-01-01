<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Server\Handler;

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\SameSite;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Middleware\Handler\SendingResponseHandler;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;
use Valkyrja\Tests\Fixtures\Http\Middleware\ClosureMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\EveryResponseCacheMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Server\DeliveryRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_map;
use function glob;
use function mkdir;
use function rmdir;
use function sort;
use function strval;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * Tests that the cookies which code adds to the collection reach the client and the last stage.
 *
 * @phpstan-type VectorCookie array{name: string, value?: string, expire?: int, path?: string, domain?: string, sameSite?: string}
 * @phpstan-type VectorInput array{add?: array<string, list<VectorCookie>>, response?: list<VectorCookie>, arrival?: string, route?: string, sending?: string, sender?: string, before?: list<VectorCookie>, earlier?: list<VectorCookie>, handle?: bool, cached?: bool}
 */
final class RequestHandlerCookieTest extends TestCase
{
    use VectorTrait;

    /** @var non-empty-string */
    private string $directory;

    /** @var array{seen: list<string>, collected: list<string>|null} */
    private array $sending = ['seen' => [], 'collected' => null];

    private ResponseContract|null $last = null;

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideSendVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.handler.request-handler.send');
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideTerminateVectors(): array
    {
        return VectorLoaderFixture::provide('http.server.handler.request-handler.terminate');
    }

    private static function createRequest(): ServerRequestContract
    {
        return new ServerRequest(uri: new Uri(path: '/'));
    }

    /**
     * @param VectorInput $input
     */
    private static function createPage(array $input): ResponseContract
    {
        $response = new TextResponse('page');

        foreach ($input['response'] ?? [] as $cookie) {
            $response = $response->withCookie(self::createCookie($cookie));
        }

        return $response;
    }

    /**
     * Add the cookies that the code at one place adds.
     *
     * @param VectorInput $input
     */
    private static function collect(ContainerContract $container, array $input, string $place): void
    {
        if (isset($input['add'][$place])) {
            self::addCookies($container->getSingleton(ResponseCookieCollectionContract::class), $input['add'][$place]);
        }
    }

    /**
     * @param list<VectorCookie> $cookies
     */
    private static function addCookies(ResponseCookieCollectionContract $collection, array $cookies): void
    {
        foreach ($cookies as $cookie) {
            $collection->add(self::createCookie($cookie));
        }
    }

    /**
     * @param VectorCookie $cookie
     */
    private static function createCookie(array $cookie): Cookie
    {
        return new Cookie(
            name: $cookie['name'],
            value: $cookie['value'] ?? '',
            expire: $cookie['expire'] ?? 0,
            path: $cookie['path'] ?? '/',
            domain: $cookie['domain'] ?? '',
            sameSite: SameSite::from($cookie['sameSite'] ?? 'lax'),
        );
    }

    /**
     * Get each Set-Cookie header of a response.
     *
     * @return list<string>
     */
    private static function getCookieLines(ResponseContract|null $response): array
    {
        $headers = $response?->getHeaders();

        return $headers?->has('Set-Cookie') === true
            ? array_map(strval(...), $headers->get('Set-Cookie')->getValues())
            : [];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('cookie-vector-', true);

        mkdir($this->directory);
    }

    #[Override]
    protected function tearDown(): void
    {
        array_map(unlink(...), $this->getCacheFiles());
        rmdir($this->directory);

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendVectors')]
    public function testSendVectors(array $case): void
    {
        self::assertVector($case, function (mixed $input): array {
            /** @var VectorInput $input */
            $parent = new Container();

            if (isset($input['earlier'])) {
                $this->createHandler(new ChildContainer($parent, new ContainerData()), ['add' => ['handler' => $input['earlier']]])->run(self::createRequest());
            }

            $container = new ChildContainer($parent, new ContainerData());

            if (isset($input['before'])) {
                $collection = new ResponseCookieCollection();
                self::addCookies($collection, $input['before']);
                $container->setSingleton(ResponseCookieCollectionContract::class, $collection);
            }

            $handler = $this->createHandler($container, $input);

            if (($input['handle'] ?? true) === false) {
                $handler->handled = self::createPage($input);
            }

            $handler->run(self::createRequest());

            // send() returns no response in PHP, so the response of the last stage stands for it
            return [
                ...$this->sending,
                'sent'      => self::getCookieLines($handler->sent),
                'returned'  => self::getCookieLines($this->last),
                'container' => self::getCookieLines($container->getSingleton(ResponseContract::class)),
                'shared'    => $parent->has(ResponseCookieCollectionContract::class),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideTerminateVectors')]
    public function testTerminateVectors(array $case): void
    {
        /** @var array{cookies: list<string>} $expect */
        $expect = $case['expect'];
        sort($expect['cookies']);
        $case['expect'] = $expect;

        self::assertVector($case, function (mixed $input): array {
            /** @var VectorInput $input */
            if (($input['cached'] ?? false) === true) {
                $this->storeEntry();
            }

            $handler = $this->createHandler(new ChildContainer(new Container(), new ContainerData()), $input, CacheResponseMiddleware::class);
            $throws  = false;

            try {
                $handler->run(self::createRequest());
            } catch (RuntimeException) {
                $throws = true;
            }

            $cookies = self::getCookieLines($this->last);
            sort($cookies);

            return [
                'cookies' => $cookies,
                'body'    => (string) $this->last?->getBody(),
                'stored'  => $this->getCacheFiles() !== [],
                'throws'  => $throws,
            ];
        });
    }

    /**
     * @param VectorInput                           $input
     * @param class-string<CacheResponseMiddleware> ...$cache
     */
    private function createHandler(ContainerContract $container, array $input, string ...$cache): DeliveryRequestHandlerFixture
    {
        $container->setSingleton(CacheResponseMiddleware::class, new CacheResponseMiddleware($this->directory));
        $container->setSingleton(ClosureMiddlewareFixture::class, $this->createMiddleware($container, $input));

        $collection = new RouteCollection();

        if (($input['route'] ?? 'answers') !== 'missing') {
            $collection->add(new Route(
                path: '/',
                name: 'page',
                handler: static function () use ($container, $input): ResponseContract {
                    self::collect($container, $input, 'handler');

                    return ($input['route'] ?? 'answers') === 'answers'
                        ? self::createPage($input)
                        : throw new RuntimeException('The route handler failed');
                },
            ));
        }

        $handler = new DeliveryRequestHandlerFixture(
            container: $container,
            router: new Router(container: $container, matcher: new Matcher(collection: $collection, container: $container)),
            requestReceivedHandler: new RequestReceivedHandler($container, ClosureMiddlewareFixture::class, ...$cache),
            sendingResponseHandler: new SendingResponseHandler($container, ClosureMiddlewareFixture::class),
            responseSentHandler: new ResponseSentHandler($container, ClosureMiddlewareFixture::class, ...$cache),
        );

        $handler->failure = ($input['sender'] ?? 'sends') === 'throws' ? new RuntimeException('The client is gone') : null;

        return $handler;
    }

    /**
     * @param VectorInput $input
     */
    private function createMiddleware(ContainerContract $container, array $input): ClosureMiddlewareFixture
    {
        return new ClosureMiddlewareFixture(
            received: static function () use ($container, $input): ResponseContract|null {
                self::collect($container, $input, 'RequestReceived');

                return match ($input['arrival'] ?? 'passes') {
                    'passes'  => null,
                    'answers' => new TextResponse('answer'),
                    'throws'  => throw new RuntimeException('The first stage failed'),
                    default   => throw new LogicException('Unknown arrival'),
                };
            },
            sending: function (ResponseContract $response) use ($container, $input): ResponseContract|null {
                $this->sending = [
                    'seen'      => self::getCookieLines($response),
                    'collected' => $container->isSingleton(ResponseCookieCollectionContract::class)
                        ? array_map(strval(...), $container->getSingleton(ResponseCookieCollectionContract::class)->getAll())
                        : null,
                ];

                self::collect($container, $input, 'SendingResponse');

                return match ($input['sending'] ?? 'passes') {
                    'passes'   => null,
                    'replaces' => new TextResponse('replaced'),
                    'throws'   => throw new RuntimeException('The sending stage failed'),
                    default    => throw new LogicException('Unknown sending'),
                };
            },
            sent: function (ResponseContract $response) use ($container, $input): void {
                self::collect($container, $input, 'ResponseSent');

                $this->last = $response;
            },
        );
    }

    /**
     * Store an entry for the request of the vectors.
     */
    private function storeEntry(): void
    {
        $cache   = new EveryResponseCacheMiddlewareFixture($this->directory);
        $request = $cache->requestReceived(self::createRequest(), new RequestReceivedHandler());

        self::assertInstanceOf(ServerRequestContract::class, $request);

        $cache->responseSent($request, new TextResponse('entry'), new ResponseSentHandler());
    }

    /**
     * @return list<string>
     */
    private function getCacheFiles(): array
    {
        return glob($this->directory . '/*') ?: [];
    }
}
