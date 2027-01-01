<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Client\Manager;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Valkyrja\Http\Client\Manager\Contract\ClientContract;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Factory\PsrHeaderFactory;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;
use Valkyrja\Http\Message\Request\Contract\JsonServerRequestContract;
use Valkyrja\Http\Message\Request\Contract\RequestContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;
use Valkyrja\Http\Message\Stream\Support\StreamPosition;

use function implode;
use function preg_replace_callback;
use function rawurlencode;
use function urlencode;

class GuzzleClient implements ClientContract
{
    public function __construct(
        protected Client $client,
        protected ResponseFactoryContract $responseFactory,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws GuzzleException
     */
    #[Override]
    public function sendRequest(RequestContract $request): ResponseContract
    {
        return $this->fromPsr7($this->getGuzzleResponse($request));
    }

    /**
     * Get a Guzzle response from a Valkyrja request.
     *
     * @param RequestContract $request The request
     *
     * @throws GuzzleException
     */
    protected function getGuzzleResponse(RequestContract $request): ResponseInterface
    {
        /** @var array<string, mixed> $options */
        $options = [];

        $this->setGuzzleHeaders($request, $options);
        $this->setGuzzleBody($request, $options);

        if ($request instanceof ServerRequestContract) {
            $this->setGuzzleCookies($request, $options);
            $this->setGuzzleFormParams($request, $options);
        }

        return $this->client->request(
            method: $request->getMethod()->value,
            uri: $request->getUri()->__toString(),
            options: $options
        );
    }

    /**
     * Set the Guzzle headers.
     *
     * @param RequestContract      $request  The request
     * @param array<string, mixed> &$options The options
     */
    protected function setGuzzleHeaders(RequestContract $request, array &$options): void
    {
        if ($headers = $request->getHeaders()->getAll()) {
            $options['headers'] = [];

            foreach ($headers as $value) {
                $options['headers'][$value->getName()] = $value->getHeaderLine();
            }
        }
    }

    /**
     * Set the Guzzle cookies.
     *
     * @param ServerRequestContract $request  The request
     * @param array<string, mixed>  &$options The options
     */
    protected function setGuzzleCookies(ServerRequestContract $request, array &$options): void
    {
        // The header holds the cookies as the client sent them
        if ($request->getHeaders()->has('Cookie')) {
            return;
        }

        $pairs = [];

        foreach ($request->getCookieParams()->getAll() as $name => $values) {
            // A server does not decode a name, so only the characters that a name cannot hold are encoded
            $encodedName = (string) preg_replace_callback(
                '/[^!#$%&\'*+\-.^_`|~0-9A-Za-z]/',
                static fn (array $matches): string => rawurlencode($matches[0]),
                (string) $name
            );

            foreach ($values as $value) {
                $pairs[] = $encodedName . '=' . urlencode($value);
            }
        }

        if ($pairs !== []) {
            /** @var array<string, string> $headers */
            $headers = $options['headers'] ?? [];

            $headers['Cookie'] = implode('; ', $pairs);

            $options['headers'] = $headers;
        }
    }

    /**
     * Set the Guzzle form params.
     *
     * @param ServerRequestContract $request  The request
     * @param array<string, mixed>  &$options The options
     */
    protected function setGuzzleFormParams(ServerRequestContract $request, array &$options): void
    {
        if (
            ! isset($options['body'])
            && ($body = $request->getParsedBody()->getAll())
            && ! ($request instanceof JsonServerRequestContract && $request->getParsedJson()->getAll())
        ) {
            $options['body'] = ParamFactory::getUrlEncoded($body);

            if (! $request->getHeaders()->has(HeaderName::CONTENT_TYPE)) {
                /** @var array<string, string> $headers */
                $headers = $options['headers'] ?? [];

                $headers[HeaderName::CONTENT_TYPE] = 'application/x-www-form-urlencoded';

                $options['headers'] = $headers;
            }
        }
    }

    /**
     * Set the Guzzle body.
     *
     * @param RequestContract      $request  The request
     * @param array<string, mixed> &$options The options
     */
    protected function setGuzzleBody(RequestContract $request, array &$options): void
    {
        $body = $request->getBody();
        StreamPosition::rewind($body);

        $contents = $body->getContents();

        if ($contents !== '') {
            $options['body'] = $contents;
        }
    }

    /**
     * Convert a Guzzle Response to Valkyrja Response.
     *
     * @param ResponseInterface $guzzleResponse The Guzzle Response
     *
     * @psalm-suppress MixedArgumentTypeCoercion
     */
    protected function fromPsr7(ResponseInterface $guzzleResponse): ResponseContract
    {
        $headers = PsrHeaderFactory::fromPsr($guzzleResponse->getHeaders());

        return $this->responseFactory->createResponse(
            content: $guzzleResponse->getBody()->getContents(),
            statusCode: StatusCode::from($guzzleResponse->getStatusCode()),
            headers: HeaderCollection::fromArray($headers)
        );
    }
}
