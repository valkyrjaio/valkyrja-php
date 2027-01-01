<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cache;

use Override;
use Valkyrja\Cache\Manager\NullCache;

/**
 * A cache that keeps its items in an array.
 */
final class ArrayCacheFixture extends NullCache
{
    /** @var array<string, string> */
    public array $items = [];

    /** @var list<array{string, int}> The key and the seconds of each item stored with an end */
    public array $lifetimes = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function has(string $key): bool
    {
        return isset($this->items[$key]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function get(string $key): string
    {
        return $this->items[$key] ?? '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function put(string $key, string $value, int $seconds): void
    {
        $this->items[$key] = $value;
        $this->lifetimes[] = [$key, $seconds];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function forever(string $key, string $value): void
    {
        $this->items[$key] = $value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function forget(string $key): bool
    {
        $exists = $this->has($key);

        unset($this->items[$key]);

        return $exists;
    }
}
