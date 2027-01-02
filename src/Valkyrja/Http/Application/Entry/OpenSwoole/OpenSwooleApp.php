<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry\OpenSwoole;

use Closure;
use OpenSwoole\Http\Request;
use OpenSwoole\Http\Response;
use OpenSwoole\Http\Server;
use Throwable;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Factory\CookieFactory;
use Valkyrja\Http\Message\Header\Value\Contract\ValueContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Stream\Support\StreamPosition;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;

use function array_keys;
use function array_map;
use function array_values;
use function count;
use function rawurlencode;
use function str_replace;
use function strtoupper;

class OpenSwooleApp extends WorkerApp
{
    /**
     * Run the Swoole app.
     *
     * @see https://openswoole.com/
     */
    public static function run(HttpConfig $config): void
    {
        $app = static::bootstrap(
            config: $config,
        );

        $container = $app->getContainer();
        $data      = $container->getData();

        $server = static::getSwooleServer();

        // OpenSwoole otherwise takes the Cookie header, which the framework reads, out of the request
        $server->set(['http_parse_cookie' => false]);

        static::registerHandlers($server, $app, $data);

        static::startServer($server);
    }

    /**
     * Get the Swoole server.
     */
    public static function getSwooleServer(): Server
    {
        return new Server('127.0.0.1', 9501);
    }

    /**
     * Register the Swoole server event handlers.
     */
    public static function registerHandlers(Server $server, ApplicationContract $app, ContainerData $data): void
    {
        $server->on('start', [static::class, 'onStart']);
        $server->on('request', static::getRequestHandler($app, $data));
    }

    /**
     * Get the request handler closure for the Swoole server.
     */
    public static function getRequestHandler(ApplicationContract $app, ContainerData $data): Closure
    {
        return static function (Request $request, Response $response) use ($app, $data): void {
            static::onRequest($app, $data, $request, $response);
        };
    }

    /**
     * Handle a single Swoole request.
     *
     * Converts the OpenSwoole request into a framework request, dispatches it
     * through an isolated child application, and writes the framework response
     * back out through the OpenSwoole response.
     */
    public static function onRequest(ApplicationContract $app, ContainerData $data, Request $request, Response $response): void
    {
        try {
            try {
                $serverRequest = static::getRequestFromSwooleRequest($request);
            } catch (HttpInvalidArgumentException $exception) {
                static::emitSwooleResponse(static::getInvalidRequestResponse($exception), $response);

                return;
            }

            $frameworkResponse = static::handleSwooleRequest($app, $data, $serverRequest);

            static::emitSwooleResponse($frameworkResponse, $response);
        } catch (Throwable $throwable) {
            static::handleThrowable($throwable, $response);
        }
    }

    /**
     * Get the framework server request from a given OpenSwoole request.
     */
    public static function getRequestFromSwooleRequest(Request $request): ServerRequestContract
    {
        $server = static::getServerParamsFromSwooleRequest($request);

        /** @var array<array-key, mixed> $body */
        $body = $request->post ?? [];
        /** @var array<array-key, mixed> $files */
        $files = $request->files ?? [];

        $stream = new Stream();
        $stream->write(static::getContentFromSwooleRequest($request));
        $stream->rewind();

        return RequestFactory::fromGlobals(
            server: $server,
            body: $body,
            files: $files,
            stream: $stream,
        );
    }

    /**
     * Handle a framework request through an isolated child application and
     * return the resulting framework response.
     *
     * Mirrors the request handler's run() pipeline (handle, then the sending
     * response middleware) but returns the response for the worker to emit
     * instead of sending it through the PHP SAPI.
     */
    public static function handleSwooleRequest(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): ResponseContract
    {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        return static::getResponse($childContainer, $request);
    }

    /**
     * Write a framework response back out through the OpenSwoole response.
     */
    public static function emitSwooleResponse(ResponseContract $response, Response $swooleResponse): void
    {
        static::sendSwooleStatus(
            $swooleResponse,
            $response->getStatusCode()->value,
            $response->getReasonPhrase()
        );

        foreach ($response->getHeaders()->getAll() as $header) {
            static::emitSwooleHeader($header, $swooleResponse);
        }

        $body = $response->getBody();
        StreamPosition::rewind($body);

        static::sendSwooleBody($swooleResponse, $body->getContents());
    }

    /**
     * Handle the Swoole server start event.
     */
    public static function onStart(Server $server): void
    {
        // The OpenSwoole http server has started.
    }

    /**
     * Start the Swoole server.
     *
     * @codeCoverageIgnore The OpenSwoole event loop blocks indefinitely and cannot run under test.
     */
    public static function startServer(Server $server): void
    {
        $server->start();
    }

    /**
     * Handle a throwable that no other part of the application handled.
     */
    protected static function handleThrowable(Throwable $throwable, Response $swooleResponse): void
    {
        // The answer comes first, so a log that fails does not take it away
        try {
            if (static::isSwooleResponseWritable($swooleResponse)) {
                static::discardSwooleHeaders($swooleResponse);
                static::sendSwooleStatus(
                    $swooleResponse,
                    StatusCode::INTERNAL_SERVER_ERROR->value,
                    StatusCode::INTERNAL_SERVER_ERROR->asPhrase()
                );
                static::sendSwooleBody($swooleResponse, '');
            }
        } finally {
            static::logThrowable($throwable);
        }
    }

    /**
     * Marshal a $_SERVER-style params array from an OpenSwoole request.
     *
     * OpenSwoole exposes lowercase server keys (e.g. `request_uri`) and keeps
     * request headers in a separate lowercase map, whereas the framework
     * expects PHP's uppercase `$_SERVER` conventions with headers folded in as
     * `HTTP_*` (and `CONTENT_TYPE`/`CONTENT_LENGTH`) entries.
     *
     * @return array<string, string|int|float|array<scalar>>
     */
    protected static function getServerParamsFromSwooleRequest(Request $request): array
    {
        $server = [];

        /** @var array<array-key, string|int|float|array<scalar>> $swooleServer */
        $swooleServer = $request->server ?? [];

        foreach ($swooleServer as $key => $value) {
            $server[strtoupper((string) $key)] = $value;
        }

        /** @var array<array-key, string> $swooleHeaders */
        $swooleHeaders = $request->header ?? [];

        foreach ($swooleHeaders as $name => $value) {
            $normalizedName = strtoupper(str_replace('-', '_', (string) $name));

            if ($normalizedName === 'CONTENT_TYPE' || $normalizedName === 'CONTENT_LENGTH') {
                $server[$normalizedName] = $value;

                continue;
            }

            $server['HTTP_' . $normalizedName] = $value;
        }

        /** @var array<string, string> $swooleCookies */
        $swooleCookies = $request->cookie ?? [];

        // OpenSwoole never gives the Cookie header of an HTTP/2 request, only the decoded cookies
        if ($swooleCookies !== [] && ! isset($server['HTTP_COOKIE'])) {
            $server['HTTP_COOKIE'] = CookieFactory::convertCookieArrayToHeaderString(array_map(rawurlencode(...), $swooleCookies));
        }

        return $server;
    }

    /**
     * Write one header of a framework response through the OpenSwoole response.
     */
    protected static function emitSwooleHeader(HeaderContract $header, Response $swooleResponse): void
    {
        $lines = static::getSwooleHeaderLines($header);

        if (count($lines) > 1) {
            static::sendSwooleHeaderLines($swooleResponse, $header->getName(), $lines);

            return;
        }

        static::sendSwooleHeader($swooleResponse, $header->getName(), $lines[0] ?? '');
    }

    /**
     * Get the value of each line that sends one header of a framework response.
     *
     * @return list<string>
     */
    protected static function getSwooleHeaderLines(HeaderContract $header): array
    {
        // A browser does not split a Set-Cookie line, so each cookie needs its own
        if ($header->getNormalizedName() !== 'set-cookie') {
            return [$header->getHeaderLine()];
        }

        return array_map(
            static fn (ValueContract|string $value): string => $header->withValues($value)->getHeaderLine(),
            array_values($header->getValues())
        );
    }

    /**
     * Get the raw request body content from an OpenSwoole request.
     *
     * @codeCoverageIgnore The raw content is only available for a live OpenSwoole request.
     */
    protected static function getContentFromSwooleRequest(Request $request): string
    {
        return (string) $request->rawContent();
    }

    /**
     * Determine whether the OpenSwoole response was not ended.
     *
     * @codeCoverageIgnore The OpenSwoole response is only writable for a live request.
     */
    protected static function isSwooleResponseWritable(Response $response): bool
    {
        return $response->isWritable();
    }

    /**
     * Discard the headers that the OpenSwoole response holds.
     *
     * @codeCoverageIgnore The OpenSwoole response only holds headers for a live request.
     */
    protected static function discardSwooleHeaders(Response $response): void
    {
        // OpenSwoole keeps a pointer to each array, so replacing one corrupts memory at the next header.
        // A foreach over the property itself would copy the array.
        if ($response->header !== null) {
            foreach (array_keys($response->header) as $name) {
                unset($response->header[$name]);
            }
        }

        if ($response->cookie !== null) {
            foreach (array_keys($response->cookie) as $name) {
                unset($response->cookie[$name]);
            }
        }
    }

    /**
     * Send the status line through the OpenSwoole response.
     *
     * @codeCoverageIgnore The OpenSwoole response is only writable for a live request.
     */
    protected static function sendSwooleStatus(Response $response, int $statusCode, string $reasonPhrase): void
    {
        $response->status($statusCode, $reasonPhrase);
    }

    /**
     * Send a single header through the OpenSwoole response.
     *
     * @codeCoverageIgnore The OpenSwoole response is only writable for a live request.
     */
    protected static function sendSwooleHeader(Response $response, string $name, string $value): void
    {
        $response->header($name, $value);
    }

    /**
     * Send a header with several lines through the OpenSwoole response.
     *
     * @param list<string> $values The value of each line
     *
     * @codeCoverageIgnore The OpenSwoole response is only writable for a live request.
     */
    protected static function sendSwooleHeaderLines(Response $response, string $name, array $values): void
    {
        // A second call with the same name would replace the first line
        /** @psalm-suppress InvalidArgument The extension accepts a list, and its signature declares a string */
        $response->header($name, $values); // @phpstan-ignore argument.type
    }

    /**
     * Send the response body through the OpenSwoole response.
     *
     * @codeCoverageIgnore The OpenSwoole response is only writable for a live request.
     */
    protected static function sendSwooleBody(Response $response, string $body): void
    {
        $response->end($body);
    }
}
