<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header\Value;

use Override;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetSetException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetUnsetException;
use Valkyrja\Http\Message\Header\Value\Component\Contract\ComponentContract;
use Valkyrja\Http\Message\Header\Value\Contract\ValueContract;

use function array_filter;
use function array_map;
use function array_merge;
use function count;
use function explode;
use function implode;
use function is_string;
use function trim;

class Value implements ValueContract
{
    /**
     * @var array<array-key, ComponentContract|string>
     */
    protected array $components = [];

    /**
     * The position during iteration.
     *
     * @var int
     */
    protected int $position = 0;

    public function __construct(ComponentContract|string ...$components)
    {
        $this->components = $this->filterComponents(...$components);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function fromValue(string $value): static
    {
        return new static(...array_map(trim(...), explode(';', $value)));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getComponents(): array
    {
        return $this->components;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withComponents(ComponentContract|string ...$components): static
    {
        $new = clone $this;

        $new->components = $this->filterComponents(...$components);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedComponents(ComponentContract|string ...$components): static
    {
        $new = $this->withComponents(...$components);

        $new->components = array_merge($this->components, $new->components);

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
        $components = array_map(
            static fn (ComponentContract|string $component): string => trim((string) $component),
            $this->components
        );

        return implode('; ', array_filter($components, static fn (string $component): bool => $component !== ''));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->components[$offset]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetGet(mixed $offset): ComponentContract|string
    {
        return $this->components[$offset];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new HttpHeaderUnsupportedOffsetSetException('Use withValues or withAddedValues');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetUnset(mixed $offset): void
    {
        throw new HttpHeaderUnsupportedOffsetUnsetException('Use withValues or withAddedValues');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function count(): int
    {
        return count($this->components);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function current(): ComponentContract|string
    {
        return $this->components[$this->position];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function next(): void
    {
        $this->position++;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function key(): int
    {
        return $this->position;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function valid(): bool
    {
        return isset($this->components[$this->position]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function rewind(): void
    {
        $this->position = 0;
    }

    /**
     * Map string parts to Part objects.
     *
     * @return array<array-key, ComponentContract|string>
     */
    protected function filterComponents(ComponentContract|string ...$components): array
    {
        $filteredComponents = [];

        foreach ($components as $component) {
            if (is_string($component)) {
                $component = HeaderFactory::filterValue($component);

                HeaderFactory::assertValidValue($component);
            }

            $filteredComponents[] = $component;
        }

        return $filteredComponents;
    }
}
