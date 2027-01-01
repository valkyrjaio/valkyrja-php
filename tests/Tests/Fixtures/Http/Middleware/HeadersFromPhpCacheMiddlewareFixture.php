<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware;

use Override;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

/**
 * Cache middleware fixture that gets the header lines of PHP from the test, because the command line lists none.
 */
final class HeadersFromPhpCacheMiddlewareFixture extends CacheResponseMiddleware
{
    /**
     * @param non-empty-string $filePath       The file path
     * @param list<string>     $headersFromPhp The header lines
     */
    public function __construct(
        string $filePath,
        private readonly array $headersFromPhp,
    ) {
        parent::__construct($filePath);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getHeadersFromPhp(): array
    {
        return $this->headersFromPhp;
    }
}
