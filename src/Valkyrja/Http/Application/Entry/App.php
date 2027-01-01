<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry;

<<<<<<< HEAD:src/Valkyrja/Http/Application/Entry/App.php
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Entry\Abstract\App as AbstractApp;
=======
use Valkyrja\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Application\Entry\Abstract\App;
use Valkyrja\Http\Message\Enum\StatusCode;
>>>>>>> df2a386a4 ([Application] fix: Answer 400 to a request that is not valid (#1582)):src/Valkyrja/Application/Entry/Http.php
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;

class App extends AbstractApp
{
    /**
     * Run the http app.
     */
    public static function run(HttpConfigContract $config): void
    {
        $app = static::start(
            config: $config,
        );

        $container = $app->getContainer();

        static::bootstrapThrowableHandler($app, $container);

        $handler = $container->getSingleton(RequestHandlerContract::class);

        try {
            $request = static::getRequest();
        } catch (HttpInvalidArgumentException $exception) {
            static::getInvalidRequestResponse($exception)->send();

            return;
        }

        $handler->run($request);
    }

    /**
     * Get the request.
     */
    public static function getRequest(): ServerRequestContract
    {
        return RequestFactory::fromGlobals();
    }

    /**
     * Get the response to a request that is not valid.
     */
    protected static function getInvalidRequestResponse(HttpInvalidArgumentException $exception): ResponseContract
    {
        return new Response(statusCode: StatusCode::BAD_REQUEST);
    }
}
