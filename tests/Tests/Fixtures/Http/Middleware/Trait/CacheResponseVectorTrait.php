<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Trait;

use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Tests\Fixtures\Http\Middleware\EveryResponseCacheMiddlewareFixture;

use function array_keys;
use function array_map;
use function clearstatcache;
use function file_put_contents;
use function filemtime;
use function glob;
use function hex2bin;
use function intdiv;
use function is_array;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function time;
use function touch;
use function uniqid;
use function unlink;

/**
 * @phpstan-type VectorRequest array{method: string, scheme?: string, host?: string, port?: int<0, max>, path?: string, query?: string, headers?: array<string, string>, cookies?: array<string, string>, attributes?: array<string, string>}
 * @phpstan-type VectorEntry array{request: VectorRequest, status?: int, headers?: array<string, string>, body?: string|array{hex: string}, text?: string, age?: int}
 */
trait CacheResponseVectorTrait
{
    /**
     * Create a server request from the request of a vector.
     *
     * @param VectorRequest $request The request
     */
    protected static function createVectorRequest(array $request): ServerRequest
    {
        return new ServerRequest(
            uri: self::createVectorUri($request),
            method: RequestMethod::from($request['method']),
            headers: self::createVectorHeaders($request['headers'] ?? []),
            cookies: CookieParamCollection::fromArray($request['cookies'] ?? []),
            attributes: AttributeParamCollection::fromArray($request['attributes'] ?? [])
        );
    }

    /**
     * Create a uri from the request of a vector.
     *
     * @param VectorRequest $request The request
     */
    protected static function createVectorUri(array $request): Uri
    {
        return new Uri(
            scheme: Scheme::from($request['scheme'] ?? ''),
            host: $request['host'] ?? '',
            port: $request['port'] ?? 0,
            path: $request['path'] ?? '',
            query: $request['query'] ?? ''
        );
    }

    /**
     * Create the headers of a vector.
     *
     * @param array<string, string> $headers The value of each header
     */
    protected static function createVectorHeaders(array $headers): HeaderCollection
    {
        return new HeaderCollection(...array_map(
            static fn (string $name, string $value): Header => new Header($name, $value),
            array_keys($headers),
            $headers
        ));
    }

    /**
     * Create a response from a vector.
     *
     * @param array{status?: int, headers?: array<string, string>, body?: string|array{hex: string}, ...} $response The response
     */
    protected static function createVectorResponse(array $response): Response
    {
        $body   = $response['body'] ?? '';
        $stream = new Stream();

        $stream->write(is_array($body) ? (string) hex2bin($body['hex']) : $body);
        $stream->rewind();

        return new Response(
            body: $stream,
            statusCode: StatusCode::from($response['status'] ?? 200),
            headers: self::createVectorHeaders($response['headers'] ?? [])
        );
    }

    /**
     * Store an entry of a vector, also one that the default rules refuse.
     *
     * @param non-empty-string $directory The cache directory
     * @param VectorEntry|null $entry     The entry
     */
    protected static function storeVectorEntry(string $directory, array|null $entry): void
    {
        if ($entry === null) {
            return;
        }

        $middleware = new EveryResponseCacheMiddlewareFixture($directory);
        $request    = $middleware->requestReceived(self::createVectorRequest($entry['request']), new RequestReceivedHandler());

        self::assertInstanceOf(ServerRequestContract::class, $request);

        $middleware->responseSent($request, self::createVectorResponse($entry), new ResponseSentHandler());

        $files = self::getVectorCacheFiles($directory);

        self::assertCount(1, $files);

        if (isset($entry['text'])) {
            file_put_contents($files[0], $entry['text']);
        }

        if (isset($entry['age'])) {
            touch($files[0], time() - $entry['age']);
        }
    }

    /**
     * Get the files in the cache directory of a vector case.
     *
     * @return list<string>
     */
    protected static function getVectorCacheFiles(string $directory): array
    {
        return glob($directory . '/*') ?: [];
    }

    /**
     * Get the seconds since the cache stored the entry of a vector case, rounded down to a whole minute.
     */
    protected static function getVectorEntryAge(string $directory): int|null
    {
        $file = self::getVectorCacheFiles($directory)[0] ?? null;

        if ($file === null) {
            return null;
        }

        clearstatcache();

        return self::roundDownToAMinute(time() - (int) filemtime($file));
    }

    /**
     * Round a number of seconds down to a whole minute, because the clock goes on while a test runs.
     */
    protected static function roundDownToAMinute(int $seconds): int
    {
        return intdiv($seconds, 60) * 60;
    }

    /**
     * Create an empty cache directory for one vector case.
     *
     * @return non-empty-string
     */
    protected static function createVectorCacheDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/valkyrja-vector-cache-' . uniqid('', true);

        mkdir($directory);

        return $directory;
    }

    /**
     * Remove the cache directory of one vector case.
     */
    protected static function removeVectorCacheDirectory(string $directory): void
    {
        foreach (self::getVectorCacheFiles($directory) as $file) {
            unlink($file);
        }

        rmdir($directory);
    }
}
