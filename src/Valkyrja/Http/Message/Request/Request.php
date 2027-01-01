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

use Override;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Request\Contract\RequestContract;
use Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidRequestTargetException;
use Valkyrja\Http\Message\Stream\Contract\StreamContract;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Throwable\Exception\Abstract\HttpMessageInvalidArgumentException;
use Valkyrja\Http\Message\Trait\Message;
use Valkyrja\Http\Message\Uri\Contract\UriContract;
use Valkyrja\Http\Message\Uri\Uri;

use function preg_match;

class Request implements RequestContract
{
    use Message;

    /**
     * The request target.
     *
     * @var string|null
     */
    protected string|null $requestTarget = null;

    /**
     * @throws HttpMessageInvalidArgumentException
     */
    public function __construct(
        protected UriContract $uri = new Uri(),
        protected RequestMethod $method = RequestMethod::GET,
        StreamContract $body = new Stream(PhpWrapper::input),
        protected HeaderCollectionContract $headers = new HeaderCollection()
    ) {
        $this->setBody($body);
        $this->addHostHeaderFromUri();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRequestTarget(): string
    {
        if ($this->requestTarget !== null) {
            return $this->requestTarget;
        }

        $target = $this->uri->getPath();

        if ($target === '') {
            $target = '/';
        }

        if ($this->uri->getQuery() !== '') {
            $target .= '?' . $this->uri->getQuery();
        }

        return $target;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withRequestTarget(string $requestTarget): static
    {
        $this->validateRequestTarget($requestTarget);

        $new = clone $this;

        $new->requestTarget = $requestTarget;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getMethod(): RequestMethod
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withMethod(RequestMethod $method): static
    {
        $new = clone $this;

        $new->method = $method;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getUri(): UriContract
    {
        return $this->uri;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withUri(UriContract $uri, bool $preserveHost = false): static
    {
        $new = clone $this;

        $new->uri = $uri;

        if ($preserveHost && $this->headers->has(HeaderName::HOST)) {
            return $new;
        }

        if ($uri->getHost() === '') {
            return $new;
        }

        $host = $new->getHostFromUri();

        $new->headers = $this->headers->withHeader(new Header(HeaderName::HOST, $host));

        return $new;
    }

    /**
     * Clone the object.
     */
    public function __clone()
    {
        $this->uri = clone $this->uri;

        $this->stream = clone $this->stream;
    }

    /**
     * Validate a request target.
     *
     * @param string $requestTarget The request target
     *
     * @throws HttpRequestInvalidRequestTargetException
     */
    protected function validateRequestTarget(string $requestTarget): void
    {
        if (preg_match('#\s#', $requestTarget)) {
            throw new HttpRequestInvalidRequestTargetException('Invalid request target provided; cannot contain whitespace');
        }
    }

    /**
     * Retrieve the host from the URI instance.
     */
    protected function getHostFromUri(): string
    {
        $host = $this->uri->getHost();
        $port = $this->uri->getPort();
        $host .= $port !== 0
            ? ':' . ((string) $port)
            : '';

        return $host;
    }

    /**
     * Add the host header from the URI.
     */
    protected function addHostHeaderFromUri(): void
    {
        if (! $this->headers->has(HeaderName::HOST) && $this->uri->getHost() !== '') {
            $header = new Header(HeaderName::HOST, $this->getHostFromUri());

            $this->headers = $this->headers->withHeader($header);
        }
    }
}
