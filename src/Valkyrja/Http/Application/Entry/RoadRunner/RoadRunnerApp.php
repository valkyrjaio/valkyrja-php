<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Application\Entry\RoadRunner;

use Spiral\RoadRunner\Http\GlobalState;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Spiral\RoadRunner\Worker;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\WorkerApp;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Value\Contract\ValueContract;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Stream\Support\StreamPosition;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;

use function array_map;
use function array_values;
use function implode;
use function is_string;
use function parse_url;
use function strtolower;

use const PHP_URL_QUERY;

class RoadRunnerApp extends WorkerApp
{
    /**
     * Run the RoadRunner app.
     *
     * @see https://docs.roadrunner.dev/docs/php-worker/worker
     */
    public static function run(HttpConfig $config): void
    {
        $app = static::bootstrap(
            config: $config,
        );

        $container = $app->getContainer();
        $data      = $container->getData();

        $worker = static::getWorker();

        while (true) {
            $roadRunnerRequest = static::waitForRequest($worker);

            if ($roadRunnerRequest === null) {
                break;
            }

            try {
                $request = static::getRequestFromRoadRunnerRequest($roadRunnerRequest);
            } catch (HttpInvalidArgumentException $exception) {
                static::respondToWorker($worker, static::getInvalidRequestResponse($exception));

                continue;
            }

            $response = static::handleRoadRunnerRequest($app, $data, $request);

            static::respondToWorker($worker, $response);
        }
    }

    /**
     * Get the RoadRunner HTTP worker.
     *
     * @codeCoverageIgnore Requires the RoadRunner worker runtime and relay.
     */
    public static function getWorker(): HttpWorker
    {
        return new HttpWorker(
            Worker::create()
        );
    }

    /**
     * Wait for the next request from the RoadRunner worker.
     *
     * Returns null when the worker should stop.
     *
     * @codeCoverageIgnore Requires the RoadRunner worker runtime and relay.
     */
    public static function waitForRequest(HttpWorker $worker): Request|null
    {
        return $worker->waitRequest();
    }

    /**
     * Get the server request from a given RoadRunner request.
     */
    public static function getRequestFromRoadRunnerRequest(Request $roadRunnerRequest): ServerRequestContract
    {
        /** @var array<string, string|int|float|array<scalar>> $server */
        $server = GlobalState::enrichServerVars($roadRunnerRequest);

        // RoadRunner sets no QUERY_STRING, and the uri reads the query from it.
        $server['QUERY_STRING'] = (string) parse_url($roadRunnerRequest->uri, PHP_URL_QUERY);

        // RoadRunner joins repeated headers with a comma, which the Cookie header does not allow.
        $cookieLines = static::getCookieLinesFromRoadRunnerRequest($roadRunnerRequest);

        if ($cookieLines !== []) {
            $server['HTTP_COOKIE'] = implode('; ', $cookieLines);
        }

        $stream = new Stream();
        $stream->write($roadRunnerRequest->body);
        $stream->rewind();

        $parsedBody = $roadRunnerRequest->getParsedBody();

        $request = RequestFactory::fromGlobals(
            server: $server,
            body: $parsedBody,
            files: static::getFilesFromRoadRunnerUploads($roadRunnerRequest->uploads),
            stream: $stream,
        );

        // RoadRunner sends a form it parsed as JSON in place of the raw body. http.raw_body keeps a urlencoded body raw.
        if ($parsedBody !== null) {
            return $request->withParsedBody(ParsedBodyParamCollection::fromArray($parsedBody));
        }

        return $request;
    }

    /**
     * Handle a framework request through an isolated child application and
     * return the resulting framework response.
     *
     * Mirrors the request handler's run() pipeline (handle, then the sending
     * response middleware) but returns the response for the worker to emit
     * instead of sending it through the PHP SAPI.
     */
    public static function handleRoadRunnerRequest(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): ResponseContract
    {
        $childContainer = static::getChildContainer($app, $data);
        $childApp       = static::getChildApplication($app, $childContainer);

        static::bootstrapChildContainer($childApp, $childContainer);

        $handler  = $childContainer->getSingleton(RequestHandlerContract::class);
        $response = $handler->handle($request);

        $sendingResponseHandler = $childContainer->getSingleton(SendingResponseHandlerContract::class);
        $response               = $sendingResponseHandler->sendingResponse(static::getDispatchedRequest($childContainer, $request), $response);
        $response               = static::getResponseWithCollectedCookies($childContainer, $response);

        $childContainer->setSingleton(ResponseContract::class, $response);

        $handler->terminate($request, $response);

        return $response;
    }

    /**
     * Write a framework response back out through the RoadRunner worker.
     */
    public static function respondToWorker(HttpWorker $worker, ResponseContract $response): void
    {
        $body = $response->getBody();
        StreamPosition::rewind($body);

        static::sendRoadRunnerResponse(
            $worker,
            $response->getStatusCode()->value,
            $body->getContents(),
            static::getHeadersForRoadRunnerResponse($response)
        );
    }

    /**
     * Get the files in the shape of PHP's $_FILES from the uploads of a RoadRunner request.
     *
     * @param array<array-key, mixed> $uploads The uploads
     *
     * @return array<array-key, mixed>
     */
    protected static function getFilesFromRoadRunnerUploads(array $uploads): array
    {
        $files = [];

        /** @var array<array-key, mixed> $upload */
        foreach ($uploads as $name => $upload) {
            // A field with several files holds a list or a map of uploads
            if (! is_string($upload['tmpName'] ?? null)) {
                $files[$name] = static::getFilesFromRoadRunnerUploads($upload);

                continue;
            }

            /** @var array{name: string, mime: string, tmpName: string, error: int, size: int} $upload */
            $files[$name] = [
                'name'     => $upload['name'],
                'type'     => $upload['mime'],
                'tmp_name' => $upload['tmpName'],
                'error'    => $upload['error'],
                'size'     => $upload['size'],
            ];
        }

        return $files;
    }

    /**
     * Get each Cookie header line of a given RoadRunner request.
     *
     * @return list<string>
     */
    protected static function getCookieLinesFromRoadRunnerRequest(Request $roadRunnerRequest): array
    {
        $lines = [];

        foreach ($roadRunnerRequest->headers as $name => $values) {
            if (strtolower((string) $name) === 'cookie') {
                $lines = [...$lines, ...array_values($values)];
            }
        }

        return $lines;
    }

    /**
     * Marshal the RoadRunner header map from a framework response.
     *
     * RoadRunner expects each header name mapped to a list of its values; each
     * framework header (including a distinct Set-Cookie per cookie) contributes
     * one value line under its name.
     *
     * @return array<string, list<string>>
     */
    protected static function getHeadersForRoadRunnerResponse(ResponseContract $response): array
    {
        $headers = [];

        foreach ($response->getHeaders()->getAll() as $header) {
            $headers = static::getRoadRunnerHeadersWithHeader($headers, $header);
        }

        return $headers;
    }

    /**
     * Get a copy of the RoadRunner header map with one header of a framework response.
     *
     * @param array<string, list<string>> $headers
     *
     * @return array<string, list<string>>
     */
    protected static function getRoadRunnerHeadersWithHeader(array $headers, HeaderContract $header): array
    {
        foreach (static::getRoadRunnerHeaderLines($header) as $line) {
            $headers[$header->getName()][] = $line;
        }

        return $headers;
    }

    /**
     * Get the value of each line that sends one header of a framework response.
     *
     * @return list<string>
     */
    protected static function getRoadRunnerHeaderLines(HeaderContract $header): array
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
     * Send the framework response through the RoadRunner worker.
     *
     * @param array<string, list<string>> $headers
     *
     * @codeCoverageIgnore Requires the RoadRunner worker runtime and relay.
     */
    protected static function sendRoadRunnerResponse(HttpWorker $worker, int $statusCode, string $body, array $headers): void
    {
        $worker->respond($statusCode, $body, $headers);
    }
}
