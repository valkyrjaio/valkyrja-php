<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Interaction\Option\Factory;

use Valkyrja\Cli\Interaction\Enum\OptionType;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidEmptyValueException;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidNonEmptyValueException;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidOptionNameException;

use function explode;
use function ltrim;
use function str_split;
use function str_starts_with;
use function strlen;
use function trim;

abstract class OptionFactory
{
    /**
     * @param non-empty-string $arg The arg
     *
     * @return Option[]
     */
    public static function fromArg(string $arg): array
    {
        static::validateArgIsOption($arg);

        $type = static::getOptionType($arg);

        // Split on the first `=` only, so a value that itself contains one survives intact
        // (`--expr=a=b` yields `a=b`, not `a`).
        $parts = explode('=', $arg, 2);
        // A long option keeps a trailing dash in its name; a short option group drops it.
        $name = $type === OptionType::SHORT
            ? trim($parts[0], '- ')
            : trim(ltrim($parts[0], '-'));
        $value = $parts[1] ?? '';

        static::validateNonEmptyName($name);

        // Finds short options combined together
        // e.g. -abc instead of -a -b -c
        if ($type === OptionType::SHORT && strlen($name) > 1) {
            static::validateValueIsEmpty($value);

            return static::splitCombinedShortOptions($type, $name);
        }

        return [
            new Option(
                name: $name,
                value: $value,
                type: $type
            ),
        ];
    }

    /**
     * Validate that an arg is an option.
     *
     * @param non-empty-string $arg The arg
     */
    protected static function validateArgIsOption(string $arg): void
    {
        if (! str_starts_with($arg, '-')) {
            throw new CliInteractionInvalidOptionNameException('Options must begin with either a `-` or `--`');
        }
    }

    /**
     * Validate that an option name is not empty.
     *
     * @psalm-assert non-empty-string $name
     *
     * @phpstan-assert non-empty-string $name
     */
    protected static function validateNonEmptyName(string $name): void
    {
        if ($name === '') {
            throw new CliInteractionInvalidNonEmptyValueException('Option name cannot be empty');
        }
    }

    /**
     * Get the type of option based on the name prefix.
     *
     * @param non-empty-string $arg The arg
     */
    protected static function getOptionType(string $arg): OptionType
    {
        return str_starts_with($arg, '--')
            ? OptionType::LONG
            : OptionType::SHORT;
    }

    /**
     * Validate that a value is not provided when multiple options are provided.
     *
     * @param string $value The value
     */
    protected static function validateValueIsEmpty(string $value): void
    {
        if ($value !== '') {
            throw new CliInteractionInvalidEmptyValueException('Cannot combine multiple options and include a value');
        }
    }

    /**
     * Split a combined short option into individual options.
     *
     * @param OptionType       $type The type
     * @param non-empty-string $name The name to split
     *
     * @return Option[]
     */
    protected static function splitCombinedShortOptions(OptionType $type, string $name): array
    {
        $options = [];

        foreach (str_split($name) as $item) {
            /** @var non-empty-string $item */
            $options[] = new Option(
                name: $item,
                type: $type
            );
        }

        return $options;
    }
}
