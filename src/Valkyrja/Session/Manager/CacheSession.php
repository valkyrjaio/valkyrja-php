<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Session\Manager;

use JsonException;
use Override;
use Random\RandomException;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Session\Manager\Abstract\Session;
use Valkyrja\Type\Array\Factory\ArrayFactory;

use function bin2hex;
use function random_bytes;

class CacheSession extends Session
{
    /**
     * The id that the cache holds an entry for.
     */
    private string|null $storedId = null;

    /**
     * @param string|null           $sessionId   The session id, or null or an empty string for a random one
     * @param non-empty-string|null $sessionName The session id
     * @param positive-int|null     $lifetime    The seconds that an unused session stays in the cache, or null for no end
     */
    public function __construct(
        protected CacheContract $cache,
        string|null $sessionId = null,
        string|null $sessionName = null,
        private int|null $lifetime = null
    ) {
        parent::__construct(
            sessionId: $sessionId === '' ? null : $sessionId,
            sessionName: $sessionName
        );
    }

    /**
     * @inheritDoc
     *
     * @param string $id The session id, or an empty string for a random one
     *
     * @throws JsonException
     * @throws RandomException
     */
    #[Override]
    public function setId(string $id): void
    {
        $previousId  = $this->id;
        $previousKey = $this->getCacheSessionId();

        parent::setId($id === '' ? $this->createRandomId() : $id);

        // The constructor sets the id first, and then starts the session
        if ($previousId === '' || $previousKey === $this->getCacheSessionId()) {
            return;
        }

        $hasStoredValues = $this->storedId !== null || $this->data !== [];

        // The id can name the session of a visitor, which the current values must not replace
        if ($this->loadCacheSession() || ! $hasStoredValues) {
            return;
        }

        $this->cache->forget($previousKey);
        $this->storedId = null;
        $this->updateCacheSession();
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     * @throws RandomException
     */
    #[Override]
    public function start(): void
    {
        if ($this->id === '') {
            // Without an id of its own, the session would share one entry with every other session
            $this->id = $this->createRandomId();
        }

        $this->loadCacheSession();
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function set(string $id, $value): void
    {
        parent::set($id, $value);

        $this->updateCacheSession();
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function remove(string $id): bool
    {
        $removed = parent::remove($id);

        if ($removed) {
            $this->updateCacheSession();
        }

        return $removed;
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function clear(): void
    {
        parent::clear();

        $this->updateCacheSession();
    }

    /**
     * @inheritDoc
     *
     * @throws RandomException
     */
    #[Override]
    public function destroy(): void
    {
        parent::destroy();

        $key = $this->getCacheSessionId();

        // The id changes first, so a cache that fails does not leave the session under the ended id
        $this->storedId = null;
        $this->id       = $this->createRandomId();

        $this->cache->forget($key);
    }

    /**
     * Load the values that the cache holds under the current id.
     *
     * @throws JsonException
     *
     * @return bool Whether the cache holds the session
     */
    protected function loadCacheSession(): bool
    {
        $key = $this->getCacheSessionId();

        if (! $this->cache->has($key)) {
            return false;
        }

        $value = $this->cache->get($key);

        // A cache that stores nothing can still say that it has the entry
        if ($value === '') {
            return false;
        }

        $this->setDataFromCacheValue($value);
        $this->storedId = $this->id;

        if ($this->lifetime !== null && $this->data !== []) {
            // The lifetime counts from the last use, and a read is a use too
            $this->storeCacheValue($value);
        }

        return true;
    }

    /**
     * Get the cache session id.
     */
    protected function getCacheSessionId(): string
    {
        return $this->getId() . '_session';
    }

    /**
     * @param non-empty-string $value The cookie value
     *
     * @throws JsonException
     */
    protected function setDataFromCacheValue(string $value): void
    {
        /** @psalm-suppress MixedPropertyTypeCoercion */
        $this->data = ArrayFactory::fromString($value);
    }

    /**
     * @throws JsonException
     */
    protected function getDataAsCacheValue(): string
    {
        return ArrayFactory::toString($this->data);
    }

    /**
     * Update the cache session.
     *
     * @throws JsonException
     */
    protected function updateCacheSession(): void
    {
        // A session that never held a value needs no entry
        if ($this->data === [] && $this->storedId === null) {
            return;
        }

        $this->storeCacheValue($this->getDataAsCacheValue());
        $this->storedId = $this->id;
    }

    /**
     * Store a value in the cache under the current id.
     */
    protected function storeCacheValue(string $value): void
    {
        if ($this->lifetime === null) {
            $this->cache->forever($this->getCacheSessionId(), $value);

            return;
        }

        $this->cache->put($this->getCacheSessionId(), $value, $this->lifetime);
    }

    /**
     * Create a random id.
     *
     * @throws RandomException
     *
     * @return non-empty-string
     */
    private function createRandomId(): string
    {
        return bin2hex(random_bytes(32));
    }
}
