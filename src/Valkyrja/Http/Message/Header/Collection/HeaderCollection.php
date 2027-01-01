<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header\Collection;

use Override;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Throwable\Exception\Abstract\HttpHeaderInvalidArgumentException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidHeaderNameException;

use function array_filter;
use function array_map;
use function in_array;
use function strtolower;

use const ARRAY_FILTER_USE_KEY;

class HeaderCollection implements HeaderCollectionContract
{
    /** @var array<non-empty-lowercase-string, HeaderContract> */
    protected array $headers = [];

    /**
     * The position during iteration.
     *
     * @var int
     */
    protected int $position = 0;

    /**
     * @param HeaderContract ...$headers The headers
     */
    public function __construct(HeaderContract ...$headers)
    {
        $this->setHeaders(...$headers);
    }

    /**
     * Create a new instance from an array.
     *
     * @param array<array-key, mixed> $data The data to create from
     */
    public static function fromArray(array $data): static
    {
        $headers = [];

        /** @var scalar|object|array<array-key, mixed>|resource|null $param */
        foreach ($data as $param) {
            HeaderFactory::assertValidHeader($param);

            // PHP turns a numeric name into an int key, and a call cannot unpack an int key after a string key
            $headers[] = $param;
        }

        return new static(...$headers);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function has(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function get(string $name): HeaderContract
    {
        return $this->headers[strtolower($name)]
            ?? throw new HttpHeaderInvalidHeaderNameException("Header $name does not exist");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaderLine(string $name): string
    {
        if (! $this->has($name)) {
            return '';
        }

        return $this->get($name)->getHeaderLine();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAll(): array
    {
        return $this->headers;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOnly(string ...$names): array
    {
        $names = array_map(strtolower(...), $names);

        return array_filter(
            $this->headers,
            static fn (string $name): bool => in_array($name, $names, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAllExcept(string ...$names): array
    {
        $names = array_map(strtolower(...), $names);

        return array_filter(
            $this->headers,
            static fn (string $name): bool => ! in_array($name, $names, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHeader(HeaderContract $header): static
    {
        $new = clone $this;

        $new->overrideHeader($header);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutHeader(string $name): static
    {
        if (! $this->has($name)) {
            return clone $this;
        }

        $headerName = strtolower($name);
        $new        = clone $this;

        unset($new->headers[$headerName]);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHeaders(HeaderContract ...$headers): static
    {
        $new = clone $this;

        $new->setHeaders(...$headers);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedHeaders(HeaderContract ...$headers): static
    {
        $new = clone $this;

        foreach ($headers as $header) {
            $new->addHeader($header);
        }

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutHeaders(string ...$names): static
    {
        $new = clone $this;

        foreach ($names as $name) {
            $new->removeHeader($name);
        }

        return $new;
    }

    /**
     * Remove a header.
     *
     * @param non-empty-string $name The header name to remove
     */
    protected function removeHeader(string $name): void
    {
        if (! $this->has($name)) {
            return;
        }

        $headerName = strtolower($name);

        unset($this->headers[$headerName]);
    }

    /**
     * Override a header.
     */
    protected function overrideHeader(HeaderContract $header): void
    {
        $name = $header->getNormalizedName();

        $this->headers[$name] = $header;
    }

    /**
     * Add a header.
     */
    protected function addHeader(HeaderContract $header): void
    {
        $name = $header->getNormalizedName();

        if (! $this->has($name)) {
            $this->headers[$name] = $header;

            return;
        }

        $existingHeader = $this->get($name);

        $this->headers[$name] = $existingHeader->withAddedValues(...$header->getValues());
    }

    /**
     * Set headers.
     *
     * @param HeaderContract ...$originalHeaders The original headers
     *
     * @throws HttpHeaderInvalidArgumentException
     */
    protected function setHeaders(HeaderContract ...$originalHeaders): void
    {
        $headers = [];

        foreach ($originalHeaders as $header) {
            $headerName = $header->getNormalizedName();

            $headers[$headerName] = $header;
        }

        $this->headers = $headers;
    }
}
