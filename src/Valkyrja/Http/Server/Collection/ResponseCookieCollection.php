<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Collection;

use Override;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;

use function array_values;

class ResponseCookieCollection implements ResponseCookieCollectionContract
{
    /** @var array<non-empty-string, CookieContract> */
    protected array $cookies = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function add(CookieContract $cookie): void
    {
        // A valid domain or path holds no semicolon, so two different cookies never share a key
        $this->cookies["{$cookie->getDomain()};{$cookie->getPath()};{$cookie->getName()}"] = $cookie;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAll(): array
    {
        return array_values($this->cookies);
    }
}
