<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Interaction;

use LogicException;
use UnitEnum;
use Valkyrja\Cli\Interaction\Enum\BackgroundColor;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Enum\OptionType;
use Valkyrja\Cli\Interaction\Enum\Style;
use Valkyrja\Cli\Interaction\Enum\TextColor;
use Valkyrja\Cli\Interaction\Format\BackgroundColorFormat;
use Valkyrja\Cli\Interaction\Format\Contract\FormatContract;
use Valkyrja\Cli\Interaction\Format\Format;
use Valkyrja\Cli\Interaction\Format\StyleFormat;
use Valkyrja\Cli\Interaction\Format\TextColorFormat;
use Valkyrja\Cli\Interaction\Formatter\Formatter;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Message\Message;
use Valkyrja\Cli\Interaction\Option\Contract\OptionContract;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;

use function array_map;
use function is_int;
use function is_string;
use function ob_get_clean;
use function ob_start;

/**
 * Builds Cli interaction objects from the neutral data of a vector case, and projects them back to neutral data.
 */
final class InteractionVectorFixture
{
    /**
     * Get the case of an enum by its canonical case name.
     *
     * @template T of UnitEnum
     *
     * @param class-string<T> $enum The enum class
     * @param string          $name The case name
     *
     * @return T
     */
    public static function caseNamed(string $enum, string $name): UnitEnum
    {
        foreach ($enum::cases() as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }

        throw new LogicException("The enum $enum has no case named `$name`");
    }

    /**
     * Build one format from a spec such as {"textColor": "RED"} or {"setCode": "1", "unsetCode": "22"}.
     *
     * @param array<string, mixed> $spec The format spec
     */
    public static function format(array $spec): FormatContract
    {
        return match (true) {
            isset($spec['textColor'])       => new TextColorFormat(self::caseNamed(TextColor::class, (string) $spec['textColor'])),
            isset($spec['backgroundColor']) => new BackgroundColorFormat(self::caseNamed(BackgroundColor::class, (string) $spec['backgroundColor'])),
            isset($spec['style'])           => new StyleFormat(self::caseNamed(Style::class, (string) $spec['style'])),
            isset($spec['setCode'])         => new Format((string) $spec['setCode'], (string) ($spec['unsetCode'] ?? '')),
            default                         => throw new LogicException('Unknown format spec'),
        };
    }

    /**
     * Build a formatter from a list of format specs.
     *
     * @param list<array<string, mixed>> $specs The format specs
     */
    public static function formatter(array $specs): Formatter
    {
        return new Formatter(...array_map(self::format(...), $specs));
    }

    /**
     * Build a message from a string, or from a spec with a text and optional formats.
     *
     * @param string|array<string, mixed> $spec The message spec
     */
    public static function message(string|array $spec): Message
    {
        if (is_string($spec)) {
            return new Message($spec);
        }

        /** @var list<array<string, mixed>>|null $formats */
        $formats = $spec['formats'] ?? null;

        return new Message(
            (string) $spec['text'],
            $formats !== null ? self::formatter($formats) : null
        );
    }

    /**
     * Build a list of messages from a list of message specs.
     *
     * @param list<string|array<string, mixed>> $specs The message specs
     *
     * @return list<Message>
     */
    public static function messages(array $specs): array
    {
        return array_map(self::message(...), $specs);
    }

    /**
     * Build an option from a spec with a name, a value, and an OptionType case name.
     *
     * @param array<string, mixed> $spec The option spec
     */
    public static function option(array $spec): Option
    {
        return new Option(
            (string) $spec['name'],
            (string) ($spec['value'] ?? ''),
            self::caseNamed(OptionType::class, (string) ($spec['type'] ?? 'LONG'))
        );
    }

    /**
     * Build a list of options from a list of option specs.
     *
     * @param list<array<string, mixed>> $specs The option specs
     *
     * @return list<Option>
     */
    public static function options(array $specs): array
    {
        return array_map(self::option(...), $specs);
    }

    /**
     * Project an option to neutral data.
     *
     * @return array{name: string, value: string, type: string}
     */
    public static function optionData(OptionContract $option): array
    {
        return [
            'name'  => $option->getName(),
            'value' => $option->getValue(),
            'type'  => $option->getType()->name,
        ];
    }

    /**
     * Project options to neutral data, and keep the keys the code returned.
     *
     * @param array<array-key, OptionContract> $options The options
     *
     * @return array<array-key, array{name: string, value: string, type: string}>
     */
    public static function optionsData(array $options): array
    {
        return array_map(self::optionData(...), $options);
    }

    /**
     * Get an exit code from an ExitCode case name, or keep an integer as given.
     */
    public static function exitCode(mixed $spec): ExitCode|int
    {
        if (is_int($spec)) {
            return $spec;
        }

        return self::caseNamed(ExitCode::class, (string) ($spec ?? 'SUCCESS'));
    }

    /**
     * Project the written messages of an output to the text of each.
     *
     * @return list<string>
     */
    public static function writtenText(OutputContract $output): array
    {
        return array_map(
            static fn (MessageContract $message): string => $message->getText(),
            $output->getWrittenMessages()
        );
    }

    /**
     * Get the output constructor flags that a case names, in constructor order, with the defaults of the contract.
     *
     * @param array<string, mixed> $input The case input
     *
     * @return array{0: bool, 1: bool, 2: bool, 3: ExitCode|int}
     */
    public static function outputFlags(array $input): array
    {
        return [
            (bool) ($input['isInteractive'] ?? true),
            (bool) ($input['isQuiet'] ?? false),
            (bool) ($input['isSilent'] ?? false),
            self::exitCode($input['exitCode'] ?? 'SUCCESS'),
        ];
    }

    /**
     * Write the messages of an output a number of times, and capture what the output echoed.
     *
     * @return array{output: OutputContract, stdout: string}
     */
    public static function writeMessages(OutputContract $output, int $times = 1): array
    {
        ob_start();

        try {
            for ($i = 0; $i < $times; $i++) {
                $output = $output->writeMessages();
            }
        } finally {
            $stdout = (string) ob_get_clean();
        }

        return ['output' => $output, 'stdout' => $stdout];
    }
}
