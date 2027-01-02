<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Option\Factory;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\OptionType;
use Valkyrja\Cli\Interaction\Option\Factory\OptionFactory;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidEmptyValueException;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidNonEmptyValueException;
use Valkyrja\Cli\Interaction\Throwable\Exception\CliInteractionInvalidOptionNameException;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the OptionFactory class.
 */
final class OptionFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromArgVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.option.factory.option-factory.from-arg');
    }

    public function testFromArgInvalidArg(): void
    {
        $this->expectException(CliInteractionInvalidOptionNameException::class);

        $arg = 'value';

        OptionFactory::fromArg(arg: $arg);
    }

    public function testFromArgLongOption(): void
    {
        $arg = '--value';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('value', $options[0]->getName());
        self::assertSame(OptionType::LONG, $options[0]->getType());
        self::assertFalse($options[0]->hasValue());
    }

    public function testFromArgLongOptionKeepsTrailingDash(): void
    {
        $arg = '--dry-run-';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('dry-run-', $options[0]->getName());
        self::assertSame(OptionType::LONG, $options[0]->getType());
        self::assertFalse($options[0]->hasValue());
    }

    public function testFromArgShortOptionDropsTrailingDash(): void
    {
        $single  = OptionFactory::fromArg(arg: '-v-');
        $grouped = OptionFactory::fromArg(arg: '-ab-');

        self::assertCount(1, $single);
        self::assertSame('v', $single[0]->getName());
        self::assertSame(OptionType::SHORT, $single[0]->getType());
        self::assertCount(2, $grouped);
        self::assertSame('a', $grouped[0]->getName());
        self::assertSame('b', $grouped[1]->getName());
    }

    public function testFromArgLongOptionStripsEveryLeadingDash(): void
    {
        $arg = '---triple';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('triple', $options[0]->getName());
        self::assertSame(OptionType::LONG, $options[0]->getType());
    }

    public function testFromArgLongOptionWithValue(): void
    {
        $arg = '--value2=something';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('value2', $options[0]->getName());
        self::assertSame(OptionType::LONG, $options[0]->getType());
        self::assertSame('something', $options[0]->getValue());
    }

    public function testFromArgLongOptionWithEmptyValue(): void
    {
        $arg = '--value=';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('value', $options[0]->getName());
        self::assertSame(OptionType::LONG, $options[0]->getType());
        self::assertFalse($options[0]->hasValue());
    }

    public function testFromArgShortOption(): void
    {
        $arg = '-v';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('v', $options[0]->getName());
        self::assertSame(OptionType::SHORT, $options[0]->getType());
        self::assertFalse($options[0]->hasValue());
    }

    public function testFromArgShortOptionWithValue(): void
    {
        $arg = '-v=value';

        $options = OptionFactory::fromArg(arg: $arg);

        self::assertCount(1, $options);
        self::assertSame('v', $options[0]->getName());
        self::assertSame(OptionType::SHORT, $options[0]->getType());
        self::assertSame('value', $options[0]->getValue());
    }

    public function testFromArgMultipleShortOptions(): void
    {
        $value3 = '-vwf';

        $options = OptionFactory::fromArg(arg: $value3);

        self::assertCount(3, $options);

        self::assertSame('v', $options[0]->getName());
        self::assertSame(OptionType::SHORT, $options[0]->getType());
        self::assertFalse($options[0]->hasValue());

        self::assertSame('w', $options[1]->getName());
        self::assertSame(OptionType::SHORT, $options[1]->getType());
        self::assertFalse($options[1]->hasValue());

        self::assertSame('f', $options[2]->getName());
        self::assertSame(OptionType::SHORT, $options[2]->getType());
        self::assertFalse($options[2]->hasValue());
    }

    public function testFromArgMultipleShortOptionsWithValueException(): void
    {
        $this->expectException(CliInteractionInvalidEmptyValueException::class);

        $value3 = '-vwf=value';

        OptionFactory::fromArg(arg: $value3);
    }

    public function testFromArgEmptyOptionNameException(): void
    {
        $this->expectException(CliInteractionInvalidNonEmptyValueException::class);
        $this->expectExceptionMessage('Option name cannot be empty');

        OptionFactory::fromArg(arg: '-');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromArgVectors')]
    public function testFromArgVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => InteractionVectorFixture::optionsData(OptionFactory::fromArg((string) $input)));
    }

    public function testFromArgRunsAnOverrideOfEachStep(): void
    {
        $factory = new class extends OptionFactory {
            /** @var string[] */
            public static array $steps = [];

            #[Override]
            protected static function validateArgIsOption(string $arg): void
            {
                self::$steps[] = 'validateArgIsOption';
            }

            #[Override]
            protected static function getOptionType(string $arg): OptionType
            {
                self::$steps[] = 'getOptionType';

                return OptionType::SHORT;
            }

            #[Override]
            protected static function validateNonEmptyName(string $name): void
            {
                self::$steps[] = 'validateNonEmptyName';
            }

            #[Override]
            protected static function validateValueIsEmpty(string $value): void
            {
                self::$steps[] = 'validateValueIsEmpty';
            }

            #[Override]
            protected static function splitCombinedShortOptions(OptionType $type, string $name): array
            {
                self::$steps[] = 'splitCombinedShortOptions';

                return [];
            }
        };

        self::assertSame([], $factory::fromArg('abc=value'));
        self::assertSame(
            ['validateArgIsOption', 'getOptionType', 'validateNonEmptyName', 'validateValueIsEmpty', 'splitCombinedShortOptions'],
            $factory::$steps
        );
    }
}
