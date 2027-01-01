<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Server\Collection\Contract;

use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;

interface ResponseCookieCollectionContract
{
    /**
     * Add a cookie, which replaces an earlier one with the same name, domain and path.
     */
    public function add(CookieContract $cookie): void;

    /**
     * Get all the cookies.
     *
     * @return list<CookieContract>
     */
    public function getAll(): array;
}
