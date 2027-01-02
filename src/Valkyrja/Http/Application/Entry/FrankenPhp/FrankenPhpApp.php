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
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;

use function error_log;
use function frankenphp_handle_request;
use function gc_collect_cycles;
use function header;
use function header_remove;
use function headers_sent;
use function ob_clean;
use function ob_end_clean;
use function ob_get_level;
use function ob_get_status;

use const PHP_OUTPUT_HANDLER_CLEANABLE;
use const PHP_OUTPUT_HANDLER_REMOVABLE;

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
            $bufferLevel = ob_get_level();

            try {
                try {
                    $request = static::getRequest();
                } catch (HttpInvalidArgumentException $exception) {
                    static::getInvalidRequestResponse($exception)->send();

                    return;
                }

                static::handle($app, $data, $request);
            } catch (Throwable $throwable) {
                static::handleThrowable($throwable, $bufferLevel);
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

    /**
     * Handle a throwable that no other part of the application handled.
     *
     * @param int $bufferLevel The output buffers that were open before the request
     */
    protected static function handleThrowable(Throwable $throwable, int $bufferLevel): void
    {
        // The answer comes first, so a log that fails does not take it away
        try {
            if (! static::headersSent()) {
                header_remove();
                // A status line that the response set before it failed wins over http_response_code()
                header('HTTP/1.1 500 Internal Server Error', true, StatusCode::INTERNAL_SERVER_ERROR->value);

                static::discardOutput($bufferLevel);
            }
        } finally {
            static::logThrowable($throwable);
        }
    }

    /**
     * Log a throwable that no other part of the application handled.
     */
    protected static function logThrowable(Throwable $throwable): void
    {
        // The container can be what failed, so this uses no service of the application
        error_log((string) $throwable);
    }

    /**
     * Discard the output of a response that was not sent.
     *
     * @param int $bufferLevel The output buffers to keep open
     */
    protected static function discardOutput(int $bufferLevel): void
    {
        // The flags are read first, because debug mode throws the notice for a buffer that PHP cannot close or clean
        while (ob_get_level() > $bufferLevel && static::hasOutputBufferFlag(PHP_OUTPUT_HANDLER_REMOVABLE)) {
            ob_end_clean();
        }

        if (static::hasOutputBufferFlag(PHP_OUTPUT_HANDLER_CLEANABLE)) {
            ob_clean();
        }
    }

    /**
     * Determine whether the active output buffer has a flag.
     */
    protected static function hasOutputBufferFlag(int $flag): bool
    {
        return ((static::getOutputBufferStatus()['flags'] ?? 0) & $flag) === $flag;
    }

    /**
     * Get the status of the active output buffer, which is empty when no buffer is open.
     *
     * @return array{flags?: int}
     */
    protected static function getOutputBufferStatus(): array
    {
        /** @var array{flags?: int} $status */
        $status = ob_get_status();

        return $status;
    }

    /**
     * Determine whether the response headers were sent.
     */
    protected static function headersSent(): bool
    {
        return headers_sent();
    }
}
