<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Session;

use Override;
use SessionHandlerInterface;
use SessionIdInterface;
use SessionUpdateTimestampHandlerInterface;

use function bin2hex;
use function random_bytes;

/**
 * A session store that holds an id only after a write, as a cache server does.
 */
final class LazySessionHandlerFixture implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    /** @var array<string, string> */
    public array $sessions = [];

    /**
     * @param string $missing The data that a read returns for an id that the store does not hold
     */
    public function __construct(
        private readonly string $missing = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function open(string $path, string $name): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function close(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function read(string $id): string
    {
        return $this->sessions[$id] ?? $this->missing;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function write(string $id, string $data): bool
    {
        $this->sessions[$id] = $data;

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function destroy(string $id): bool
    {
        unset($this->sessions[$id]);

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function gc(int $max_lifetime): int
    {
        return 0;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function create_sid(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function validateId(string $id): bool
    {
        return isset($this->sessions[$id]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function updateTimestamp(string $id, string $data): bool
    {
        return true;
    }
}
