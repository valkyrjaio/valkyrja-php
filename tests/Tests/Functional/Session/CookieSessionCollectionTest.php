<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Session;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Dispatcher\Router;
use Valkyrja\Http\Routing\Matcher\Matcher;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Session\Manager\Cookie\CookieSession;
use Valkyrja\Tests\Fixtures\Http\Server\DeliveryRequestHandlerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_map;
use function array_splice;

/**
 * @phpstan-type VectorStep array{call: string, args?: list<mixed>}
 * @phpstan-type VectorInput array{id: non-empty-string, collection?: string, steps: list<VectorStep>}
 */
final class CookieSessionCollectionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideVectors(): array
    {
        return [
            ...VectorLoaderFixture::provide('session.manager.cookie.cookie-session.set'),
            ...VectorLoaderFixture::provide('session.manager.cookie.cookie-session.remove'),
            ...VectorLoaderFixture::provide('session.manager.cookie.cookie-session.clear'),
            ...VectorLoaderFixture::provide('session.manager.cookie.cookie-session.destroy'),
        ];
    }

    /**
     * Put a new collection on the container.
     */
    private static function addCollection(Container $container): void
    {
        $container->setSingleton(ResponseCookieCollectionContract::class, new ResponseCookieCollection());
    }

    /**
     * Get the name of a cookie, and the values that the session reads from it on the next request.
     *
     * @param non-empty-string $id
     *
     * @return array{name: string, values: array<array-key, mixed>}
     */
    private static function readCookie(string $id, CookieContract $cookie): array
    {
        $request = new ServerRequest(cookies: new CookieParamCollection([$cookie->getName() => [$cookie->getValue()]]));

        return [
            'name'   => $cookie->getName(),
            'values' => new CookieSession(new Container(), $request, $id)->all(),
        ];
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideVectors')]
    public function testVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var VectorInput $input */
            $id         = $input['id'];
            $steps      = $input['steps'];
            $collection = $input['collection'] ?? 'early';
            $container  = new Container();

            if ($collection !== 'late') {
                self::addCollection($container);
            }

            $session = new CookieSession($container, new ServerRequest(), $id);

            if ($collection === 'late') {
                self::addCollection($container);
            }

            $last = array_splice($steps, -1);

            self::runVectorSteps($session, $steps);

            if ($collection === 'replaced') {
                self::addCollection($container);
            }

            self::runVectorSteps($session, $last);

            return [
                'cookies' => array_map(
                    static fn (CookieContract $cookie): array => self::readCookie($id, $cookie),
                    $container->getSingleton(ResponseCookieCollectionContract::class)->getAll()
                ),
            ];
        });
    }

    public function testTheResponseOfTheRequestHoldsTheCookieOfTheSession(): void
    {
        $container = new Container();
        $session   = new CookieSession($container, new ServerRequest(), 'session');

        $routes = new RouteCollection();
        $routes->add(new Route(
            path: '/',
            name: 'page',
            handler: static function () use ($session): ResponseContract {
                $session->set('user', 'one');

                return new TextResponse('page');
            },
        ));

        $handler = new DeliveryRequestHandlerFixture(
            container: $container,
            router: new Router(container: $container, matcher: new Matcher(collection: $routes, container: $container)),
        );

        $handler->run(new ServerRequest());

        self::assertSame(
            'session=%7B%22user%22%3A%22one%22%7D; path=/; httponly; samesite=lax',
            $handler->sent?->getHeaders()->getHeaderLine('Set-Cookie')
        );
    }
}
