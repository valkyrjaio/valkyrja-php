<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header;

use Override;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetSetException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderUnsupportedOffsetUnsetException;
use Valkyrja\Http\Message\Header\Value\Contract\ValueContract;

use function array_filter;
use function array_map;
use function array_merge;
use function count;
use function explode;
use function implode;
use function is_string;
use function str_contains;
use function strtolower;
use function trim;

class Header implements HeaderContract
{
    /**
     * The header name.
     *
     * @var non-empty-string
     */
    protected string $name;

    /**
     * The normalized name, useful for comparison.
     *
     * @var non-empty-lowercase-string
     */
    protected string $normalizedName;

    /**
     * The values.
     *
     * @var array<array-key, ValueContract|string>
     */
    protected array $values = [];

    /**
     * The position during iteration.
     *
     * @var int
     */
    protected int $position = 0;

    public function __construct(string $name, ValueContract|string ...$values)
    {
        $this->rewind();
        $this->updateName($name);
        $this->updateValues(...$values);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function fromValue(string $value): static
    {
        $header         = $value;
        $valuesAsString = '';
        $values         = [];

        $deliminator = ':';

        if (str_contains($header, $deliminator)) {
            [$header, $valuesAsString] = explode($deliminator, $value, 2);
            $values                    = [$valuesAsString];
        }

        $valueDeliminator = ',';

        if (str_contains($valuesAsString, $valueDeliminator)) {
            $values = explode($valueDeliminator, $valuesAsString);
        }

        return new static($header, ...$values);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getNormalizedName(): string
    {
        return $this->normalizedName;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withName(string $name): static
    {
        $new = clone $this;

        $new->updateName($name);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withValues(ValueContract|string ...$values): static
    {
        $new = clone $this;

        $new->updateValues(...$values);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedValues(ValueContract|string ...$values): static
    {
        $new = $this->withValues(...$values);

        $new->values = array_merge($this->values, $new->values);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaderLine(): string
    {
        return $this->valuesToString();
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
        $values = $this->valuesToString();

        if ($values === '') {
            return '';
        }

        return $this->nameToString() . $values;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetGet(mixed $offset): ValueContract|string
    {
        return $this->values[$offset];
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
        return count($this->values);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function current(): ValueContract|string
    {
        return $this->values[$this->position];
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
        return isset($this->values[$this->position]);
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
     * Update the header name.
     */
    protected function updateName(string $name): void
    {
        HeaderFactory::assertValidName($name);

        $this->name = $name;

        $this->normalizedName = strtolower($name);
    }

    /**
     * Update the header values.
     */
    protected function updateValues(ValueContract|string ...$values): void
    {
        $this->values = $this->filterValues(...$values);
    }

    /**
     * Conver the header name to a string.
     *
     * @return non-empty-string
     */
    protected function nameToString(): string
    {
        return $this->name . ': ';
    }

    /**
     * Get the values as a string.
     *
     * @see https://greenbytes.de/tech/webdav/rfc2616.html#message.headers
     */
    protected function valuesToString(): string
    {
        $filteredValues = array_filter(
            $this->values,
            static fn (ValueContract|string $value): bool => (is_string($value) ? $value : $value->__toString()) !== ''
        );

        return implode(
            ', ',
            array_map(static fn (ValueContract|string $value): string => trim((string) $value), $filteredValues)
        );
    }

    /**
     * Filter header values.
     *
     * @param ValueContract|string ...$values Header values
     *
     * @return array<array-key, ValueContract|string>
     */
    protected function filterValues(ValueContract|string ...$values): array
    {
        $filteredValues = [];

        foreach ($values as $value) {
            if (is_string($value)) {
                $value = HeaderFactory::filterValue($value);

                HeaderFactory::assertValidValue($value);
            }

            $filteredValues[] = $value;
        }

        return $filteredValues;
    }
}
