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
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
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
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function headers_list;
use function is_a;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function max;
use function md5;
use function stripos;
use function strval;
use function trim;
use function unlink;

use const JSON_THROW_ON_ERROR;

class CacheResponseMiddleware implements RequestReceivedMiddlewareContract, ResponseSentMiddlewareContract
{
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

        $filePath = $this->getCachePathForRequest($request);

        if ($this->shouldLoadCachedResponse($filePath)) {
            if ($this->isCachedResponseFileExpired($filePath)) {
                @unlink($filePath);

                return $handler->requestReceived($request);
            }

            $response = $this->loadCachedResponse($filePath);

            // Ensure a valid response before returning it
            if ($response !== null && $this->isValidCachedResponse($response)) {
                return $this->withAge($response, $filePath);
            }

            // Remove the bad cache
            @unlink($filePath);
        }

        return $handler->requestReceived($request);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function responseSent(ServerRequestContract $request, ResponseContract $response, ResponseSentHandlerContract $handler): void
    {
        if ($this->isCacheableRequest($request) && ! $this->shouldNotCache($request, $response)) {
            $this->cacheResponse($this->getCachePathForRequest($request), $response);
        }

        $handler->responseSent($request, $response);
    }

    /**
     * Determine if the cache may answer a request, and store the response to it.
     */
    protected function isCacheableRequest(ServerRequestContract $request): bool
    {
        return $request->getCookieParams()->getAll() === [];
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
        try {
            file_put_contents($filePath, $this->serializeResponse($response));
        } catch (Throwable) {
            // Ignore cache write failures and continue
        }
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
     * Load and reconstruct a cached response from its JSON file.
     */
    protected function loadCachedResponse(string $filePath): ResponseContract|null
    {
        try {
            $json = file_get_contents($filePath);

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
        /** @var mixed $data */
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

        /** @var mixed $header */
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
     * Determine if a response should not be cached.
     */
    protected function shouldNotCache(ServerRequestContract $request, ResponseContract $response): bool
    {
        // A replayed response has an Age. A stage 1 middleware can change the path, so the
        // path of the given request can differ from the path that the response belongs to.
        return $response->getHeaders()->has(HeaderName::AGE)
            || $response->getHeaders()->has(HeaderName::SET_COOKIE)
            || $this->hasCookieOutsideTheResponse()
            || $response->getStatusCode()->value >= StatusCode::INTERNAL_SERVER_ERROR->value
            || is_file($this->getCachePathForRequest($request));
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
     * Determine if a response is valid.
     *
     * @psalm-assert ResponseContract $response
     *
     * @phpstan-assert ResponseContract $response
     */
    protected function isValidCachedResponse(mixed $response): bool
    {
        return $response instanceof ResponseContract
            && $response->getStatusCode()->value < StatusCode::INTERNAL_SERVER_ERROR->value;
    }

    /**
     * Get the ttl.
     */
    protected function getTtl(): int
    {
        return 1800;
    }

    /**
     * Get a hashed version of the request path.
     */
    protected function getHashedPath(ServerRequestContract $request): string
    {
        return md5($request->getUri()->getPath() . $request->getMethod()->value);
    }

    /**
     * Get the cache path for a request.
     *
     * @return non-empty-string
     */
    protected function getCachePathForRequest(ServerRequestContract $request): string
    {
        return '/' . trim($this->filePath, '/') . '/' . $this->getHashedPath($request);
    }
}
