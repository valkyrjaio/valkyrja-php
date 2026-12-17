<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Request\Psr;

use Override;
use Psr\Http\Message\ServerRequestInterface;
use Valkyrja\Http\Message\File\Factory\PsrUploadedFileFactory;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;

use function array_map;

/**
 * @property ServerRequestContract $request
 */
class ServerRequest extends Request implements ServerRequestInterface
{
    public function __construct(ServerRequestContract $request)
    {
        parent::__construct($request);
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getServerParams(): array
    {
        return $this->request->getServerParams()->getAll();
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getCookieParams(): array
    {
        return array_map(
            static fn (array $values): string => $values[0],
            $this->request->getCookieParams()->getAll()
        );
    }

    /**
     * @inheritDoc
     *
     * @param array<array-key, mixed> $cookies The cookies
     */
    #[Override]
    public function withCookieParams(array $cookies): static
    {
        $new = clone $this;

        /** @var array<string, string|null> $cookies */
        $new->request = $this->request->withCookieParams(
            CookieParamCollection::fromArray($cookies)
        );

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getQueryParams(): array
    {
        return ParamFactory::getNested($this->request->getQueryParams()->getAll());
    }

    /**
     * @inheritDoc
     *
     * @param array<array-key, mixed> $query The query
     */
    #[Override]
    public function withQueryParams(array $query): static
    {
        $new = clone $this;

        $new->request = $this->request->withQueryParams(
            QueryParamCollection::fromArray($query)
        );

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getUploadedFiles(): array
    {
        return PsrUploadedFileFactory::toPsrArray($this->request->getUploadedFiles());
    }

    /**
     * @inheritDoc
     *
     * @param array<array-key, mixed> $uploadedFiles The uploaded files
     */
    #[Override]
    public function withUploadedFiles(array $uploadedFiles): static
    {
        $new = clone $this;

        $new->request = $this->request->withUploadedFiles(
            PsrUploadedFileFactory::fromPsrArray($uploadedFiles)
        );

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>|object|null
     */
    #[Override]
    public function getParsedBody(): object|array|null
    {
        return ParamFactory::getNested($this->request->getParsedBody()->getAll());
    }

    /**
     * @inheritDoc
     *
     * @param array<array-key, mixed>|object|null $data The data
     */
    #[Override]
    public function withParsedBody($data): static
    {
        $new = clone $this;

        $new->request = $this->request->withParsedBody(
            ParsedBodyParamCollection::fromArray($data !== null ? (array) $data : [])
        );

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return array<array-key, mixed>
     */
    #[Override]
    public function getAttributes(): array
    {
        return $this->request->getAttributes()->getAll();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAttribute(string $name, $default = null)
    {
        if ($name === '' || ! $this->request->getAttributes()->has($name)) {
            return $default;
        }

        return $this->request->getAttributes()->get($name);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAttribute(string $name, $value): ServerRequestInterface
    {
        $new = clone $this;

        /**
         * @var non-empty-string $name
         * @var scalar|null      $value
         */
        $attributes = $this->request->getAttributes()->withAdded([$name => $value])->getAll();

        $new->request = $this->request->withAttributes(
            AttributeParamCollection::fromArray($attributes)
        );

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutAttribute(string $name): ServerRequestInterface
    {
        $new = clone $this;

        /**
         * @var non-empty-string $name
         */
        $attributes = $this->request->getAttributes()->getAllExcept($name);

        $new->request = $this->request->withAttributes(
            AttributeParamCollection::fromArray($attributes)
        );

        return $new;
    }
}
