<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Trait;

use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Stream\Contract\StreamContract;
use Valkyrja\Http\Message\Stream\Support\StreamPosition;

trait Message
{
    /**
     * The headers with normalized header names.
     */
    protected HeaderCollectionContract $headers;

    /**
     * The protocol version.
     *
     * @var ProtocolVersion
     */
    protected ProtocolVersion $protocolVersion = ProtocolVersion::V1_1;

    /**
     * The stream.
     *
     * @var StreamContract
     */
    protected StreamContract $stream;

    /**
     * @inheritDoc
     */
    public function getProtocolVersion(): ProtocolVersion
    {
        return $this->protocolVersion;
    }

    /**
     * @inheritDoc
     */
    public function withProtocolVersion(ProtocolVersion $version): static
    {
        $new = clone $this;

        $new->protocolVersion = $version;

        return $new;
    }

    /**
     * @inheritDoc
     */
    public function getHeaders(): HeaderCollectionContract
    {
        return $this->headers;
    }

    /**
     * @inheritDoc
     */
    public function withHeaders(HeaderCollectionContract $headers): static
    {
        $new = clone $this;

        $new->headers = $headers;

        return $new;
    }

    /**
     * @inheritDoc
     */
    public function getBody(): StreamContract
    {
        return $this->stream;
    }

    /**
     * @inheritDoc
     */
    public function withBody(StreamContract $body): static
    {
        $new = clone $this;

        $new->setBody($body);

        StreamPosition::rewind($body);

        return $new;
    }

    /**
     * Clone this message.
     */
    public function __clone()
    {
        $this->stream = clone $this->stream;
    }

    /**
     * Set the body.
     *
     * @param StreamContract $body The body
     */
    protected function setBody(StreamContract $body): void
    {
        $this->stream = $body;
    }

    /**
     * Inject a header in a headers array.
     *
     * @param bool $override [optional] Whether to override any existing value
     */
    protected function injectHeader(
        HeaderContract $header,
        HeaderCollectionContract $headers,
        bool $override = false
    ): HeaderCollectionContract {
        // Get the normalized header name
        $headerName = $header->getNormalizedName();

        // Set the header in the headers list
        $newHeader = $override || ! $headers->has($headerName)
            ? $header
            : $headers->get($headerName)
                ->withAddedValues(...$header->getValues());

        return $headers->withHeader($newHeader);
    }
}
