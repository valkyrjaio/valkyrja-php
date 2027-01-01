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

use Override;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Location;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\RedirectResponseContract;
use Valkyrja\Http\Message\Response\Throwable\Exception\HttpRequestInvalidRedirectStatusCodeException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamInvalidStreamException;
use Valkyrja\Http\Message\Throwable\Exception\Abstract\HttpMessageInvalidArgumentException;
use Valkyrja\Http\Message\Uri\Contract\UriContract;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Throwable\Exception\Abstract\HttpUriInvalidArgumentException;
use Valkyrja\Http\Message\Uri\Uri;

class RedirectResponse extends Response implements RedirectResponseContract
{
    /**
     * @throws HttpMessageInvalidArgumentException
     * @throws HttpStreamInvalidStreamException
     */
    public function __construct(
        protected UriContract $uri = new Uri(path: '/'),
        StatusCode $statusCode = StatusCode::FOUND,
        HeaderCollectionContract $headers = new HeaderCollection()
    ) {
        if (! $statusCode->isRedirect()) {
            throw new HttpRequestInvalidRedirectStatusCodeException(
                "Invalid redirect status code $statusCode->value used."
            );
        }

        parent::__construct(
            statusCode: $statusCode,
            headers: $this->injectHeader($this->getHeaderFromUri($uri), $headers, true)
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function createFromUri(
        UriContract|null $uri = null,
        StatusCode|null $statusCode = null,
        HeaderCollectionContract|null $headers = null
    ): static {
        return new static(
            $uri ?? new Uri(path: '/'),
            $statusCode ?? StatusCode::FOUND,
            $headers ?? new HeaderCollection()
        );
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
    public function withUri(UriContract $uri): static
    {
        $headers = $this->headers->withHeader($this->getHeaderFromUri($uri));

        // Set the location header for the redirect
        $new = $this->withHeaders($headers);
        // Set the uri
        $new->uri = $uri;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function secure(string $path, ServerRequestContract $request): static
    {
        $requestUri = $request->getUri();

        $uri = new Uri(
            scheme: Scheme::HTTPS,
            host: $requestUri->getHost(),
            port: $requestUri->getPort(),
            path: $path
        );

        return $this->withUri($uri);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function back(ServerRequestContract $request): static
    {
        $refererHeaderLine = $request->getHeaders()->getHeaderLine('Referer') ?: '/';

        try {
            $refererUri = UriFactory::fromString($refererHeaderLine);
        } catch (HttpUriInvalidArgumentException) {
            // A client writes the header, so an invalid one is no error of the application
            return $this->withUri(new Uri(path: '/'));
        }

        $refererUri = $this->isInternalUri($request, $refererUri)
            ? $refererUri
            : new Uri(path: '/');

        return $this->withUri($refererUri);
    }

    /**
     * Determine if a uri is internal.
     */
    protected function isInternalUri(ServerRequestContract $request, UriContract $uri): bool
    {
        // Get the host of the uri
        $host = $uri->getHost();

        // If the host matches the current request uri's host
        return $host === '' || $host === $request->getUri()->getHost();
    }

    /**
     * Get a header from a uri.
     */
    protected function getHeaderFromUri(UriContract $uri): HeaderContract
    {
        $uriString = (string) $uri;

        if ($uriString === '') {
            $uriString = '/';
        }

        return new Location($uriString);
    }
}
