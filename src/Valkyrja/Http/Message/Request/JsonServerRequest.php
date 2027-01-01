<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Request;

use JsonException;
use Override;
use Valkyrja\Http\Message\Constant\ContentTypeValue;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\File\Collection\Contract\UploadedFileCollectionContract;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Param\Contract\CookieParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\ParsedBodyParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\ParsedJsonParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\QueryParamCollectionContract;
use Valkyrja\Http\Message\Param\Contract\ServerParamCollectionContract;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Param\ServerParamCollection;
use Valkyrja\Http\Message\Request\Contract\JsonServerRequestContract;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidJsonBodyException;
use Valkyrja\Http\Message\Stream\Contract\StreamContract;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Contract\UriContract;
use Valkyrja\Http\Message\Uri\Uri;

use function explode;
use function is_array;
use function json_decode;
use function strtolower;
use function trim;

use const JSON_ERROR_DEPTH;
use const JSON_THROW_ON_ERROR;

class JsonServerRequest extends ServerRequest implements JsonServerRequestContract
{
    /** @var int<1, 2147483646> */
    protected const int MAX_DEPTH = 512;

    protected bool $hadParsedBody = true;

    /**
     * @throws HttpRequestInvalidJsonBodyException
     */
    public function __construct(
        UriContract $uri = new Uri(),
        RequestMethod $method = RequestMethod::GET,
        StreamContract $body = new Stream(stream: PhpWrapper::input),
        HeaderCollectionContract $headers = new HeaderCollection(),
        ProtocolVersion $protocol = ProtocolVersion::V1_1,
        protected ServerParamCollectionContract $server = new ServerParamCollection(),
        protected CookieParamCollectionContract $cookies = new CookieParamCollection(),
        protected QueryParamCollectionContract $query = new QueryParamCollection(),
        protected ParsedBodyParamCollectionContract $parsedBody = new ParsedBodyParamCollection(),
        protected ParsedJsonParamCollectionContract $parsedJson = new ParsedJsonParamCollection(),
        protected UploadedFileCollectionContract $files = new UploadedFileCollection()
    ) {
        parent::__construct(
            uri: $uri,
            method: $method,
            body: $body,
            headers: $headers,
            protocol: $protocol,
            server: $server,
            cookies: $cookies,
            query: $query,
            parsedBody: $parsedBody,
            files: $files
        );

        $contentType = $headers->getHeaderLine(name: HeaderName::CONTENT_TYPE);

        if ($this->isJson($contentType)) {
            $bodyContents = (string) $body;

            if ($bodyContents === '') {
                return;
            }

            $this->parsedJson = $this->parseJson($bodyContents);

            if (empty($parsedBody->getAll())) {
                $this->hadParsedBody = false;
            }
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getParsedJson(): ParsedJsonParamCollectionContract
    {
        return $this->parsedJson;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withParsedJson(ParsedJsonParamCollectionContract $params): static
    {
        $new = clone $this;

        $new->parsedJson = $params;

        return $new;
    }

    /**
     * Determine whether the media type of a content type is JSON.
     */
    protected function isJson(string $contentType): bool
    {
        $mediaType = explode(';', $contentType, 2)[0];

        return strtolower(trim($mediaType)) === ContentTypeValue::APPLICATION_JSON;
    }

    /**
     * Parse a JSON body, which must be an object or an array.
     *
     * @throws HttpRequestInvalidJsonBodyException
     */
    protected function parseJson(string $contents): ParsedJsonParamCollectionContract
    {
        try {
            // json_decode() rejects a body that nests as many levels as its depth
            /** @var scalar|array<array-key, mixed>|null $parsed */
            $parsed = json_decode($contents, true, static::MAX_DEPTH + 1, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new HttpRequestInvalidJsonBodyException($this->getJsonErrorMessage($exception), previous: $exception);
        }

        if (! is_array($parsed)) {
            throw new HttpRequestInvalidJsonBodyException('The JSON body must be an object or an array');
        }

        return ParsedJsonParamCollection::fromArray($parsed);
    }

    /**
     * Get the message for a body that is not valid JSON.
     */
    protected function getJsonErrorMessage(JsonException $exception): string
    {
        return $exception->getCode() === JSON_ERROR_DEPTH
            ? 'The JSON body must not nest more than ' . ((string) static::MAX_DEPTH) . ' levels'
            : 'The body is not valid JSON';
    }
}
