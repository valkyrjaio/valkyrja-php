<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Request\Factory;

use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\File\Factory\UploadedFileFactory;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Factory\CookieFactory;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Param\ServerParamCollection;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidJsonBodyException;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidMethodException;
use Valkyrja\Http\Message\Stream\Contract\StreamContract;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Throwable\Exception\HttpMessageInvalidProtocolVersionException;
use Valkyrja\Http\Message\Uri\Factory\MarshalUriFactory;

use function explode;
use function preg_match;
use function sprintf;
use function strtolower;
use function trim;

abstract class RequestFactory
{
    /**
     * Create a request from the supplied superglobal values.
     *
     * The query comes from the raw query string, unless a query array is supplied.
     * A form comes from the raw body when the content type is
     * application/x-www-form-urlencoded, and from the body array otherwise.
     * The cookies come from the raw Cookie header, unless a cookie array is supplied.
     *
     * @param array<string, string|int|float|array<scalar>>|null $server  [optional] $_SERVER superglobal
     * @param array<array-key, mixed>|null                       $query   [optional] A nested query array
     * @param array<array-key, mixed>|null                       $body    [optional] $_POST superglobal
     * @param array<array-key, mixed>|null                       $cookies [optional] A cookie array
     * @param array<array-key, mixed>|null                       $files   [optional] $_FILES superglobal
     * @param class-string<ServerRequest>                        $class   [optional] The request class to return
     * @param StreamContract|null                                $stream  [optional] The raw body
     */
    public static function fromGlobals(
        array|null $server = null,
        array|null $query = null,
        array|null $body = null,
        array|null $cookies = null,
        array|null $files = null,
        string $class = ServerRequest::class,
        StreamContract|null $stream = null,
    ): ServerRequest {
        $files ??= $_FILES;
        $stream ??= new Stream(stream: PhpWrapper::input);

        /** @var array<string, string> $serverParams */
        $serverParams = $server ?? $_SERVER;
        $serverParams = ServerFactory::normalizeServer($serverParams);

        $headers = static::replaceHostHeader($serverParams, HeaderFactory::marshalHeaders($serverParams));
        $uri     = MarshalUriFactory::marshalUriFromServer($serverParams, $headers);

        $queryParams = $query !== null
            ? QueryParamCollection::fromArray($query)
            : new QueryParamCollection(ParamFactory::getParsedUrlEncoded($uri->getQuery()));

        $parsedBody = static::isUrlEncodedForm($headers)
            ? static::getParsedUrlEncodedBody($stream)
            : ParsedBodyParamCollection::fromArray($body ?? $_POST);

        $cookieParams = $cookies !== null
            ? CookieParamCollection::fromArray($cookies)
            : new CookieParamCollection(CookieFactory::parseCookieHeader(($headers['cookie'] ?? null)?->getHeaderLine() ?? ''));

        return new $class(
            uri: $uri,
            method: static::getRequestMethod($serverParams['REQUEST_METHOD'] ?? RequestMethod::GET->value),
            body: $stream,
            headers: HeaderCollection::fromArray($headers),
            server: ServerParamCollection::fromArray($serverParams),
            cookies: $cookieParams,
            query: $queryParams,
            parsedBody: $parsedBody,
            protocol: static::getProtocolVersionFromServer($serverParams),
            files: UploadedFileFactory::normalizeFiles($files),
        );
    }

    /**
     * Get the request method from its name.
     *
     * @throws HttpRequestInvalidMethodException
     */
    public static function getRequestMethod(string $method): RequestMethod
    {
        $requestMethod = RequestMethod::tryFrom($method);

        // Only a route can name ANY, and a request with it would match a route of any method
        if ($requestMethod === null || $requestMethod === RequestMethod::ANY) {
            throw new HttpRequestInvalidMethodException("Invalid request method `$method` provided");
        }

        return $requestMethod;
    }

    /**
     * Create a json request.
     *
     * @param array<string, string>|null   $server  [optional] $_SERVER superglobal
     * @param array<array-key, mixed>|null $query   [optional] A nested query array
     * @param array<array-key, mixed>|null $body    [optional] $_POST superglobal
     * @param array<array-key, mixed>|null $cookies [optional] A cookie array
     * @param array<array-key, mixed>|null $files   [optional] $_FILES superglobal
     * @param StreamContract|null          $stream  [optional] The raw body
     *
     * @throws HttpRequestInvalidJsonBodyException
     */
    public static function jsonFromGlobals(
        array|null $server = null,
        array|null $query = null,
        array|null $body = null,
        array|null $cookies = null,
        array|null $files = null,
        StreamContract|null $stream = null,
    ): ServerRequest {
        return static::fromGlobals(
            server: $server,
            query: $query,
            body: $body,
            cookies: $cookies,
            files: $files,
            class: JsonServerRequest::class,
            stream: $stream,
        );
    }

    /**
     * Replace the Host header with the host of a request target that is a full uri.
     *
     * @param array<string, string>                   $server  The server
     * @param array<lowercase-string, HeaderContract> $headers The headers
     *
     * @return array<lowercase-string, HeaderContract>
     */
    protected static function replaceHostHeader(array $server, array $headers): array
    {
        $host = MarshalUriFactory::getHostFromFullUriTarget($server);

        // RFC 9112 section 3.2.2: a server must ignore the received header for such a target
        if ($host !== null) {
            $headers['host'] = new Header(HeaderName::HOST, $host);
        }

        return $headers;
    }

    /**
     * Parse an application/x-www-form-urlencoded body, and leave the body at its start for the next reader.
     */
    protected static function getParsedUrlEncodedBody(StreamContract $stream): ParsedBodyParamCollection
    {
        $params = ParamFactory::getParsedUrlEncoded($stream->__toString());

        $stream->rewind();

        return new ParsedBodyParamCollection($params);
    }

    /**
     * Determine if the content type is application/x-www-form-urlencoded.
     *
     * @param array<array-key, HeaderContract> $headers The headers
     */
    protected static function isUrlEncodedForm(array $headers): bool
    {
        $contentType = ($headers['content-type'] ?? null)?->getHeaderLine() ?? '';
        $mediaType   = strtolower(trim(explode(';', $contentType, 2)[0]));

        return $mediaType === 'application/x-www-form-urlencoded';
    }

    /**
     * Return HTTP protocol version (X.Y).
     *
     * @param array<string, string> $server
     *
     * @throws HttpMessageInvalidProtocolVersionException
     */
    protected static function getProtocolVersionFromServer(array $server): ProtocolVersion
    {
        $serverProtocol = $server['SERVER_PROTOCOL'] ?? null;

        if ($serverProtocol === null) {
            return ProtocolVersion::V1_1;
        }

        if (! preg_match('#^(HTTP/)?(?P<version>[1-9]\d*(?:\.\d)?)$#', $serverProtocol, $matches)) {
            throw new HttpMessageInvalidProtocolVersionException(
                sprintf(
                    'Unrecognized protocol version (%s)',
                    $serverProtocol
                )
            );
        }

        return ProtocolVersion::fromVersion($matches['version']);
    }
}
