<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Response\Psr;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Factory\PsrHeaderFactory;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response as ValkyrjaResponse;
use Valkyrja\Http\Message\Stream\Factory\PsrStreamFactory;
use Valkyrja\Http\Message\Stream\Psr\Stream;

use function is_array;

class Response implements ResponseInterface
{
    public function __construct(
        protected ResponseContract $response = new ValkyrjaResponse(),
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getProtocolVersion(): string
    {
        return $this->response->getProtocolVersion()->value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withProtocolVersion(string $version): ResponseInterface
    {
        $new = clone $this;

        $new->response = $this->response->withProtocolVersion(ProtocolVersion::fromVersion($version));

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaders(): array
    {
        return PsrHeaderFactory::toPsr($this->response->getHeaders());
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasHeader(string $name): bool
    {
        if ($name === '') {
            return false;
        }

        return $this->response->getHeaders()->has($name);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeader(string $name): array
    {
        if ($name === '') {
            return [];
        }

        if (! $this->response->getHeaders()->has($name)) {
            return [];
        }

        $header = $this->response->getHeaders()->get($name);

        return PsrHeaderFactory::toPsrValues($header);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaderLine(string $name): string
    {
        if ($name === '') {
            return '';
        }

        return $this->response->getHeaders()->getHeaderLine($name);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHeader(string $name, $value): ResponseInterface
    {
        $new = clone $this;

        $value = is_array($value) ? $value : [$value];

        $new->response = $this->response->withHeaders(
            $this->response->getHeaders()->withHeader(new Header($name, ...$value))
        );

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedHeader(string $name, $value): ResponseInterface
    {
        $new = clone $this;

        $value = is_array($value) ? $value : [$value];

        $new->response = $this->response->withHeaders(
            $this->response->getHeaders()->withAddedHeaders(new Header($name, ...$value))
        );

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutHeader(string $name): ResponseInterface
    {
        $new = clone $this;

        if ($name === '') {
            return $new;
        }

        $new->response = $this->response->withHeaders(
            $this->response->getHeaders()->withoutHeader($name)
        );

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getBody(): StreamInterface
    {
        $stream = $this->response->getBody();

        return new Stream($stream);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withBody(StreamInterface $body): ResponseInterface
    {
        $new = clone $this;

        $stream        = PsrStreamFactory::fromPsr($body);
        $new->response = $this->response->withBody($stream);

        $new->response->getBody()->rewind();

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getStatusCode(): int
    {
        return $this->response->getStatusCode()->value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withStatus(int $code, string $reasonPhrase = ''): ResponseInterface
    {
        $new = clone $this;

        $new->response = $this->response->withStatusCode(StatusCode::from($code))->withReasonPhrase($reasonPhrase);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getReasonPhrase(): string
    {
        return $this->response->getReasonPhrase();
    }
}
