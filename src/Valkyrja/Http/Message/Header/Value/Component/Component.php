<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header\Value\Component;

use Override;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Value\Component\Contract\ComponentContract;

use function explode;
use function trim;

/**
 * @phpstan-consistent-constructor
 */
class Component implements ComponentContract
{
    public function __construct(
        protected string $token,
        protected string $text = ''
    ) {
        $this->token = $this->filterPart($token);
        $this->text  = $this->filterText($text);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function fromValue(string $value): static
    {
        $parts = explode('=', $value, 2);

        return new static(
            token: trim($parts[0]),
            text: trim($parts[1] ?? '')
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withToken(string $token): static
    {
        $new = clone $this;

        $new->token = $this->filterPart($token);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getText(): string
    {
        return $this->text;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withText(string $text): static
    {
        $new = clone $this;

        $new->text = $this->filterText($text);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): string
    {
        return $this->__toString();
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->token !== '' && $this->text !== ''
            ? "$this->token=$this->text"
            : $this->token;
    }

    /**
     * Filter text.
     */
    protected function filterText(string $text): string
    {
        if ($text === '') {
            return '';
        }

        return $this->filterPart($text);
    }

    /**
     * Filter a part of the component (token or text).
     */
    protected function filterPart(string $part): string
    {
        $part = HeaderFactory::filterValue($part);

        HeaderFactory::assertValidValue($part);

        return $part;
    }
}
