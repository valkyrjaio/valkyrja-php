<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cache\Manager;

use JsonException;
use Override;
use Valkyrja\Cache\Manager\Contract\CacheContract;
use Valkyrja\Cache\Tagger\Contract\TaggerContract;
use Valkyrja\Cache\Tagger\Tagger;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Type\Array\Factory\ArrayFactory;

use function array_map;

class LogCache implements CacheContract
{
    public function __construct(
        protected LoggerContract $logger,
        protected string $prefix = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function has(string $key): bool
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " has: $key");

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function get(string $key): string
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " get: $key");

        return '';
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function many(string ...$keys): array
    {
        $keysString = ArrayFactory::toString(array_map($this->getKey(...), $keys));

        $this->logger->info(self::class . " many: $keysString");

        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function put(string $key, string $value, int $seconds): void
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " put: $key, value $value, seconds $seconds");
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     *
     * @psalm-suppress RedundantCastGivenDocblockType PHP turns an array key of digits into an integer
     */
    #[Override]
    public function putMany(array $values, int $seconds): void
    {
        $prefixedValues = [];

        foreach ($values as $key => $value) {
            $prefixedValues[$this->getKey((string) $key)] = $value;
        }

        $valuesString = ArrayFactory::toString($prefixedValues);

        $this->logger->info(self::class . " putMany: $valuesString, seconds $seconds");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function increment(string $key, int $value = 1): int
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " increment: $key, value $value");

        return $value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function decrement(string $key, int $value = 1): int
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " decrement: $key, value $value");

        return $value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function forever(string $key, string $value): void
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " forever: $key, value $value");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function forget(string $key): bool
    {
        $key = $this->getKey($key);

        $this->logger->info(self::class . " forget: $key");

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function flush(): bool
    {
        $this->logger->info(self::class . ' flush');

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getTagger(string ...$tags): TaggerContract
    {
        return Tagger::make($this, ...$tags);
    }

    /**
     * Get key.
     */
    protected function getKey(string $key): string
    {
        return $this->getPrefix() . $key;
    }
}
