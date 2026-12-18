<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Routing\Data;

use Valkyrja\Cli\Interaction\Argument\Argument;
use Valkyrja\Cli\Interaction\Enum\OptionType;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Option\Contract\OptionContract;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Routing\Data\ArgumentParameter;
use Valkyrja\Cli\Routing\Data\OptionParameter;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Enum\ArgumentMode;
use Valkyrja\Cli\Routing\Enum\ArgumentValueMode;
use Valkyrja\Cli\Routing\Enum\OptionMode;
use Valkyrja\Cli\Routing\Enum\OptionValueMode;

use function array_map;
use function array_values;
use function constant;
use function is_array;
use function is_string;

/**
 * Builds the Cli routing data, the input, and the options that a vector describes as neutral data.
 */
final class RouteVectorFixture
{
    /**
     * Build an argument parameter from a spec: name, description, mode, valueMode, and the argument values.
     *
     * @param array<array-key, mixed> $spec The parameter spec
     */
    public static function argumentParameter(array $spec): ArgumentParameter
    {
        /** @var ArgumentMode $mode */
        $mode = constant(ArgumentMode::class . '::' . (string) ($spec['mode'] ?? 'OPTIONAL'));
        /** @var ArgumentValueMode $valueMode */
        $valueMode = constant(ArgumentValueMode::class . '::' . (string) ($spec['valueMode'] ?? 'DEFAULT'));

        return new ArgumentParameter(
            name: (string) ($spec['name'] ?? 'name'),
            description: (string) ($spec['description'] ?? ''),
            mode: $mode,
            valueMode: $valueMode,
            arguments: array_map(
                static fn (mixed $value): Argument => new Argument((string) $value),
                self::listOf($spec['arguments'] ?? [])
            ),
        );
    }

    /**
     * Build an option parameter from a spec: name, description, mode, valueMode, shortNames, validValues,
     * defaultValue, and the options, each an option spec or a value of an option with the parameter's name.
     *
     * @param array<array-key, mixed> $spec The parameter spec
     */
    public static function optionParameter(array $spec): OptionParameter
    {
        $name = (string) ($spec['name'] ?? 'name');

        /** @var OptionMode $mode */
        $mode = constant(OptionMode::class . '::' . (string) ($spec['mode'] ?? 'OPTIONAL'));
        /** @var OptionValueMode $valueMode */
        $valueMode = constant(OptionValueMode::class . '::' . (string) ($spec['valueMode'] ?? 'DEFAULT'));

        return new OptionParameter(
            name: $name,
            description: (string) ($spec['description'] ?? ''),
            defaultValue: (string) ($spec['defaultValue'] ?? ''),
            shortNames: self::stringsOf($spec['shortNames'] ?? []),
            validValues: self::stringsOf($spec['validValues'] ?? []),
            options: self::options($spec['options'] ?? [], $name),
            mode: $mode,
            valueMode: $valueMode,
        );
    }

    /**
     * Build input options from a list of option specs, or of values of an option with the default name.
     *
     * @return list<OptionContract>
     */
    public static function options(mixed $specs, string $defaultName = 'name'): array
    {
        return array_map(
            static fn (mixed $spec): OptionContract => is_array($spec)
                ? self::option($spec)
                : new Option($defaultName, (string) $spec),
            self::listOf($specs)
        );
    }

    /**
     * Build an input option from a spec: name, value, and the OptionType case name.
     *
     * @param array<array-key, mixed> $spec The option spec
     */
    public static function option(array $spec): Option
    {
        /** @var OptionType $type */
        $type = constant(OptionType::class . '::' . (string) ($spec['type'] ?? 'LONG'));
        /** @var non-empty-string $name */
        $name = (string) $spec['name'];

        return new Option($name, (string) ($spec['value'] ?? ''), $type);
    }

    /**
     * Build a route from a name, or from a spec: name, description, arguments, and options.
     *
     * @param callable|null $handler The handler, or null for a handler that returns an empty output
     */
    public static function route(mixed $spec, callable|null $handler = null): Route
    {
        $spec = is_string($spec) ? ['name' => $spec] : (array) $spec;

        return new Route(
            name: (string) ($spec['name'] ?? 'name'),
            description: (string) ($spec['description'] ?? ''),
            handler: $handler ?? static fn (): OutputContract => new Output(),
            arguments: array_map(
                static fn (mixed $argument): ArgumentParameter => self::argumentParameter((array) $argument),
                self::listOf($spec['arguments'] ?? [])
            ),
            options: array_map(
                static fn (mixed $option): OptionParameter => self::optionParameter((array) $option),
                self::listOf($spec['options'] ?? [])
            ),
        );
    }

    /**
     * Build an input from a spec: commandName, the argument values, and the option specs.
     *
     * @param array<array-key, mixed> $spec The input spec
     */
    public static function input(array $spec): Input
    {
        return new Input(
            commandName: (string) ($spec['commandName'] ?? 'list'),
            arguments: array_map(
                static fn (mixed $value): Argument => new Argument((string) $value),
                self::listOf($spec['arguments'] ?? [])
            ),
            options: self::options($spec['options'] ?? []),
        );
    }

    /**
     * @return list<mixed>
     */
    private static function listOf(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    /**
     * @return list<string>
     */
    private static function stringsOf(mixed $value): array
    {
        return array_map(static fn (mixed $item): string => (string) $item, self::listOf($value));
    }
}
