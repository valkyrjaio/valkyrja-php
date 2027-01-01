<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Response;

use JsonException;
use Override;
use RuntimeException;
use Valkyrja\Http\Message\Constant\ContentTypeValue;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\JsonResponseContract;
use Valkyrja\Http\Message\Response\Throwable\Exception\HttpRequestInvalidJsonCallbackException;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamInvalidStreamException;
use Valkyrja\Http\Message\Throwable\Exception\Abstract\HttpMessageInvalidArgumentException;
use Valkyrja\Type\Array\Factory\ArrayFactory;

use function explode;
use function json_encode;
use function preg_match;
use function sprintf;

use const JSON_THROW_ON_ERROR;

class JsonResponse extends Response implements JsonResponseContract
{
    /**
     * @param array<array-key, mixed> $data            [optional] The data
     * @param int                     $encodingOptions [optional] The encoding options
     *
     * @throws HttpMessageInvalidArgumentException
     * @throws RuntimeException
     * @throws HttpStreamInvalidStreamException
     * @throws JsonException
     */
    public function __construct(
        protected array $data = [],
        StatusCode $statusCode = StatusCode::OK,
        HeaderCollectionContract $headers = new HeaderCollection(),
        protected int $encodingOptions = 79
    ) {
        $body = new Stream();
        $body->write((string) json_encode($data, JSON_THROW_ON_ERROR | $this->encodingOptions));
        $body->rewind();

        parent::__construct(
            $body,
            $statusCode,
            $this->injectHeader(new Header(HeaderName::CONTENT_TYPE, ContentTypeValue::APPLICATION_JSON), $headers, true)
        );
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public static function createFromData(
        array|null $data = null,
        StatusCode|null $statusCode = null,
        HeaderCollectionContract|null $headers = null
    ): static {
        return new static(
            $data ?? [],
            $statusCode ?? StatusCode::OK,
            $headers ?? new HeaderCollection()
        );
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function getBodyAsJson(): array
    {
        return ArrayFactory::fromString((string) $this->getBody());
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function withJsonAsBody(array $data): static
    {
        $body = new Stream();
        $body->write((string) json_encode($data, JSON_THROW_ON_ERROR | $this->encodingOptions));
        $body->rewind();

        $new = $this->withBody($body);

        $new->data = $data;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withCallback(string $callback): static
    {
        $this->verifyCallback($callback);

        // Not using application/javascript for compatibility reasons with older browsers.
        $new = $this->withHeaders(
            $this->headers->withHeader(new ContentType(ContentTypeValue::TEXT_JAVASCRIPT))
        );

        $this->stream->rewind();

        $new->stream = new Stream();
        $new->stream->write(sprintf('/**/%s(%s);', $callback, $this->stream->getContents()));
        $new->stream->rewind();
        $this->stream->rewind();

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function withoutCallback(): static
    {
        // Not using application/javascript for compatibility reasons with older browsers.
        $new = $this->withHeaders(
            $this->headers->withHeader(new ContentType(ContentTypeValue::APPLICATION_JSON))
        );

        $new->stream = new Stream();
        $new->stream->write((string) json_encode($new->data, JSON_THROW_ON_ERROR | $new->encodingOptions));
        $new->stream->rewind();
        $this->stream->rewind();

        return $new;
    }

    /**
     * Verify a callback.
     *
     * @param string $callback The callback
     */
    protected function verifyCallback(string $callback): void
    {
        // taken from http://www.geekality.net/2011/08/03/valid-javascript-identifier/
        $pattern = '/^[$_\p{L}][$_\p{L}\p{Mn}\p{Mc}\p{Nd}\p{Pc}\x{200C}\x{200D}]*+$/u';

        foreach (explode('.', $callback) as $part) {
            if (! preg_match($pattern, $part)) {
                throw new HttpRequestInvalidJsonCallbackException(
                    'The callback name is not valid.'
                );
            }
        }
    }
}
