<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Middleware;

use Override;
use Throwable;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\Contract\AttributeParamCollectionContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\RedirectResponseContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Middleware\Contract\RequestReceivedMiddlewareContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Support\Time\Time;

use function array_any;
use function array_filter;
use function array_map;
use function array_values;
use function bin2hex;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function hash;
use function headers_list;
use function implode;
use function in_array;
use function is_a;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function max;
use function random_bytes;
use function rename;
use function stripos;
use function strlen;
use function strtolower;
use function strval;
use function trim;
use function unlink;

use const JSON_THROW_ON_ERROR;

class CacheResponseMiddleware implements RequestReceivedMiddlewareContract, ResponseSentMiddlewareContract
{
    /**
     * The request attribute that holds the key of the cache entry.
     *
     * @var non-empty-string
     */
    protected const string KEY_ATTRIBUTE = 'valkyrja.http.responseCacheKey';

    /**
     * @param non-empty-string $filePath The file path
     */
    public function __construct(
        protected string $filePath,
        protected bool $debug = false,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function requestReceived(ServerRequestContract $request, RequestReceivedHandlerContract $handler): ServerRequestContract|ResponseContract
    {
        if (! $this->isCacheableRequest($request)) {
            return $handler->requestReceived($request);
        }

        $key      = $this->getCacheKey($request);
        $response = $this->getCachedResponse($this->getCachePath($key));

        if ($response !== null) {
            return $response;
        }

        // The write half stores only the response to a request that has the key
        /** @var AttributeParamCollectionContract $attributes */
        $attributes = $request->getAttributes()->withAdded([static::KEY_ATTRIBUTE => $key]);

        return $handler->requestReceived($request->withAttributes($attributes));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function responseSent(ServerRequestContract $request, ResponseContract $response, ResponseSentHandlerContract $handler): void
    {
        $key = $this->getCacheKey($request);

        // No protected method makes the check of the key, so an override cannot drop it
        if (
            $request->getAttributes()->get(static::KEY_ATTRIBUTE) === $key
            && ! $this->hasCookieOutsideTheResponse()
            && $this->isCacheableResponse($response)
        ) {
            $this->cacheResponse($this->getCachePath($key), $response);
        }

        $handler->responseSent($request, $response);
    }

    /**
     * Get the text that names the cache entry of a request.
     */
    protected function getCacheKey(ServerRequestContract $request): string
    {
        $uri = $request->getUri();

        // Uri encodes a line break in the path and in the query, so two parts cannot run together
        return implode("\n", [
            $request->getMethod()->value,
            $uri->getScheme()->value,
            $uri->getHostPort(),
            $uri->getPath(),
            $uri->getQuery(),
        ]);
    }

    /**
     * Determine if the cache may answer a request, and store the response to it.
     */
    protected function isCacheableRequest(ServerRequestContract $request): bool
    {
        return in_array($request->getMethod(), [RequestMethod::GET, RequestMethod::HEAD], true)
            && ! $request->getHeaders()->has(HeaderName::AUTHORIZATION)
            && $request->getCookieParams()->getAll() === [];
    }

    /**
     * Determine if the cache may store a response, and replay it to every visitor.
     */
    protected function isCacheableResponse(ResponseContract $response): bool
    {
        $statusCode = $response->getStatusCode();
        $headers    = $response->getHeaders();

        return $statusCode->value < StatusCode::BAD_REQUEST->value
            && $statusCode !== StatusCode::PARTIAL_CONTENT
            && $statusCode !== StatusCode::NOT_MODIFIED
            && ! $headers->has(HeaderName::SET_COOKIE)
            && ! $headers->has(HeaderName::VARY)
            && ! $this->hasUncacheableDirective($headers->getHeaderLine(HeaderName::CACHE_CONTROL));
    }

    /**
     * Determine if a Cache-Control header keeps a response out of a shared cache.
     */
    protected function hasUncacheableDirective(string $cacheControl): bool
    {
        foreach (explode(',', $cacheControl) as $directive) {
            $name = strtolower(trim(explode('=', $directive)[0]));

            if (in_array($name, ['no-store', 'no-cache', 'private'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cache a response by serializing it to JSON.
     *
     * Storing the response as JSON (status code, headers, body — plus the uri for
     * redirects) keeps the cache language-agnostic and avoids executing a cached
     * PHP file on load.
     */
    protected function cacheResponse(string $filePath, ResponseContract $response): void
    {
        if (is_file($filePath)) {
            return;
        }

        try {
            $json = $this->serializeResponse($response);
        } catch (Throwable) {
            // JSON cannot hold the response
            return;
        }

        // A rename makes the whole entry visible at once, so no reader meets a part of it
        $temporaryPath = $filePath . '.' . bin2hex(random_bytes(8));

        if ($this->writeEntry($temporaryPath, $json) !== strlen($json) || ! @rename($temporaryPath, $filePath)) {
            @unlink($temporaryPath);
        }
    }

    /**
     * Write the contents of an entry to a file, and get the number of bytes that were written.
     */
    protected function writeEntry(string $filePath, string $json): int|false
    {
        return @file_put_contents($filePath, $json);
    }

    /**
     * Serialize a response to its JSON cache representation.
     */
    protected function serializeResponse(ResponseContract $response): string
    {
        $body = $response->getBody();
        $body->rewind();

        $headers = [];

        foreach ($response->getHeaders()->getAll() as $header) {
            $headers[] = [
                'name'   => $header->getName(),
                'values' => array_map(strval(...), array_values($header->getValues())),
            ];
        }

        $data = [
            'class'        => $response::class,
            'statusCode'   => $response->getStatusCode()->value,
            'reasonPhrase' => $response->getReasonPhrase(),
            'headers'      => $headers,
            'body'         => $body->getContents(),
        ];

        if ($response instanceof RedirectResponseContract) {
            $data['uri'] = $response->getUri()->__toString();
        }

        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * Get the cached response to replay, and remove an entry that cannot be replayed.
     */
    protected function getCachedResponse(string $filePath): ResponseContract|null
    {
        if (! $this->shouldLoadCachedResponse($filePath)) {
            return null;
        }

        $response = $this->isCachedResponseFileExpired($filePath)
            ? null
            : $this->loadCachedResponse($filePath);

        if ($response !== null && $this->isCacheableResponse($response)) {
            return $this->withAge($response, $filePath);
        }

        @unlink($filePath);

        return null;
    }

    /**
     * Load and reconstruct a cached response from its JSON file.
     */
    protected function loadCachedResponse(string $filePath): ResponseContract|null
    {
        try {
            $json = @file_get_contents($filePath);

            if ($json === false || $json === '') {
                return null;
            }

            return $this->deserializeResponse($json);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Reconstruct a response from its JSON cache representation.
     *
     * Mirrors how a response is built generically: instantiate with only the
     * headers (the one constructor argument shared by every response subclass)
     * and apply the status code, reason phrase and body via the immutable
     * `with*` methods.
     */
    protected function deserializeResponse(string $json): ResponseContract|null
    {
        /** @var scalar|array<array-key, mixed>|null $data */
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (
            ! is_array($data)
            || ! isset($data['class'], $data['statusCode'], $data['reasonPhrase'], $data['headers'], $data['body'])
            || ! is_string($data['class'])
            || ! is_array($data['headers'])
            || ! is_a($data['class'], Response::class, true)
        ) {
            return null;
        }

        /** @var class-string<Response> $class */
        $class = $data['class'];

        $headers = $this->deserializeHeaders($data['headers']);

        if ($headers === null) {
            return null;
        }

        $stream = new Stream();
        $stream->write((string) $data['body']);
        $stream->rewind();

        /** @psalm-suppress UnsafeInstantiation Every response subclass accepts a headers named argument */
        $response = new $class(headers: new HeaderCollection(...$headers))
            ->withStatusCode(StatusCode::from((int) $data['statusCode']))
            ->withReasonPhrase((string) $data['reasonPhrase'])
            ->withBody($stream);

        if (isset($data['uri']) && is_string($data['uri']) && $response instanceof RedirectResponseContract) {
            $response = $response->withUri(UriFactory::fromString($data['uri']));
        }

        return $response;
    }

    /**
     * Reconstruct the headers from their JSON cache representation.
     *
     * @param array<array-key, mixed> $data The cached headers
     *
     * @return list<Header>|null
     */
    protected function deserializeHeaders(array $data): array|null
    {
        $headers = [];

        /** @var scalar|array<array-key, mixed>|null $header */
        foreach ($data as $header) {
            if (
                ! is_array($header)
                || ! isset($header['name'], $header['values'])
                || ! is_string($header['name'])
                || $header['name'] === ''
                || ! is_array($header['values'])
            ) {
                return null;
            }

            $values = array_filter($header['values'], static fn (mixed $value): bool => is_string($value));

            $headers[] = new Header($header['name'], ...array_values($values));
        }

        return $headers;
    }

    /**
     * Get a cached response with the number of seconds since it was stored.
     */
    protected function withAge(ResponseContract $response, string $filePath): ResponseContract
    {
        // Another process can remove the file after this process loaded it.
        $timestamp = @filemtime($filePath);
        $age       = $timestamp === false
            ? 0
            : max(0, Time::get() - $timestamp);

        return $response->withHeaders(
            $response->getHeaders()->withHeader(new Header(HeaderName::AGE, (string) $age))
        );
    }

    /**
     * Determine if PHP sends a cookie that the response does not hold.
     */
    protected function hasCookieOutsideTheResponse(): bool
    {
        // setcookie() and session_start() give the cookie to PHP and not to the response
        return array_any(
            $this->getHeadersFromPhp(),
            static fn (string $header): bool => stripos($header, HeaderName::SET_COOKIE . ':') === 0
        );
    }

    /**
     * Get the header lines that PHP sends.
     *
     * @return list<string>
     */
    protected function getHeadersFromPhp(): array
    {
        return headers_list();
    }

    /**
     * Determine if a cached response should be loaded.
     */
    protected function shouldLoadCachedResponse(string $filePath): bool
    {
        return ! $this->debug && is_file($filePath);
    }

    /**
     * Determine if a cached response file is expired.
     */
    protected function isCachedResponseFileExpired(string $filePath): bool
    {
        $timestamp = filemtime($filePath);

        return $timestamp !== false && Time::get() - $timestamp > $this->getTtl();
    }

    /**
     * Get the ttl.
     */
    protected function getTtl(): int
    {
        return 1800;
    }

    /**
     * Get the path of the cache entry with a key.
     *
     * @return non-empty-string
     */
    protected function getCachePath(string $key): string
    {
        return '/' . trim($this->filePath, '/') . '/' . hash('sha256', $key);
    }
}
