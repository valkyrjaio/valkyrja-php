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
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

use function is_file;

/**
 * Fixture for a cache that looks for the entry before its write is complete, as another request can.
 */
final class ObservedWriteCacheMiddlewareFixture extends CacheResponseMiddleware
{
    public bool $isVisibleDuringWrite = false;

    /** @var list<string> */
    public array $writtenPaths = [];

    private string $entryPath = '';

    /**
     * @inheritDoc
     */
    #[Override]
    protected function cacheResponse(string $filePath, ResponseContract $response): void
    {
        $this->entryPath = $filePath;

        parent::cacheResponse($filePath, $response);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function writeEntry(string $filePath, string $json): int|false
    {
        $length = parent::writeEntry($filePath, $json);

        $this->isVisibleDuringWrite = is_file($this->entryPath);
        $this->writtenPaths[]       = $filePath;

        return $length;
    }
}
