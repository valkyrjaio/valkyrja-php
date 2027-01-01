<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry\FrankenPhp;

use Throwable;
<<<<<<< HEAD:src/Valkyrja/Http/Application/Entry/FrankenPhp/FrankenPhpApp.php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\WorkerApp;
=======
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Entry\Abstract\WorkerHttp;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;
>>>>>>> df2a386a4 ([Application] fix: Answer 400 to a request that is not valid (#1582)):src/Valkyrja/Application/Entry/FrankenPhp/FrankenPhpHttp.php

use function frankenphp_handle_request;
use function gc_collect_cycles;

class FrankenPhpApp extends WorkerApp
{
    /**
     * Run the FrankenPHP app.
     *
     * @see https://frankenphp.dev/docs/worker/
     */
    public static function run(HttpConfig $config): void
    {
        $app = static::bootstrap(
            config: $config,
        );

        $container = $app->getContainer();
        $data      = $container->getData();

        // Handler outside the loop for better performance (doing less work)
        $handler = static function () use ($app, $data): void {
            try {
                try {
                    $request = static::getRequest();
                } catch (HttpInvalidArgumentException $exception) {
                    static::getInvalidRequestResponse($exception)->send();

                    return;
                }

                static::handle($app, $data, $request);
            } catch (Throwable) {
                // Currently not handled
            }
        };

        $maxRequests = static::getMaxRequests();

        for ($nbRequests = 0; $maxRequests === 0 || $nbRequests < $maxRequests; $nbRequests++) {
            $keepRunning = static::handleFrankenPhpRequest($handler);

            // Call the garbage collector to reduce the chances of it being triggered in the middle of a page generation
            gc_collect_cycles();

            if (! $keepRunning) {
                break;
            }
        }
    }

    /**
     * Get the maximum number of requests to handle before the worker stops.
     *
     * A value of 0 means the worker handles requests indefinitely.
     */
    public static function getMaxRequests(): int
    {
        /** @var int|string $maxRequests */
        $maxRequests = $_SERVER['MAX_REQUESTS'] ?? 0;

        return (int) $maxRequests;
    }

    /**
     * Handle a single request through the FrankenPHP runtime.
     *
     * Returns whether the worker should keep running.
     *
     * @codeCoverageIgnore The FrankenPHP runtime function is unavailable outside the worker runtime.
     */
    public static function handleFrankenPhpRequest(callable $handler): bool
    {
        return frankenphp_handle_request($handler);
    }
}
