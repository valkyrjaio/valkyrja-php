<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Option;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\OptionType;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Option class.
 */
final class OptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.option.option.construct');
    }

    public function testDefaults(): void
    {
        $name = 'name';

        $option = new Option(name: $name);

        self::assertSame($name, $option->getName());
        self::assertFalse($option->hasValue());
        self::assertSame(OptionType::LONG, $option->getType());
    }

    public function testName(): void
    {
        $name    = 'name';
        $newName = 'name2';

        $option = new Option(name: $name);

        self::assertSame($name, $option->getName());

        $argument2 = $option->withName($newName);

        self::assertNotSame($option, $argument2);
        self::assertSame($newName, $argument2->getName());
    }

    public function testValue(): void
    {
        $value    = 'value';
        $newValue = 'value2';

        $option = new Option(name: 'name', value: $value);

        self::assertSame($value, $option->getValue());

        $argument2 = $option->withValue($newValue);

        self::assertNotSame($option, $argument2);
        self::assertSame($newValue, $argument2->getValue());

        $argument3 = $option->withoutValue();

        self::assertNotSame($option, $argument3);
        self::assertFalse($argument3->hasValue());
    }

    public function testType(): void
    {
        $type    = OptionType::LONG;
        $newType = OptionType::SHORT;

        $option = new Option(name: 'name', type: $type);

        self::assertSame($type, $option->getType());

        $argument2 = $option->withType($newType);

        self::assertNotSame($option, $argument2);
        self::assertSame($newType, $argument2->getType());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{name: string, value?: string, type?: string} $input */
            $named = ['name' => $input['name']];

            if (isset($input['value'])) {
                $named['value'] = $input['value'];
            }

            if (isset($input['type'])) {
                $named['type'] = InteractionVectorFixture::caseNamed(OptionType::class, $input['type']);
            }

            $option = new Option(...$named);

            return [
                'name'     => $option->getName(),
                'value'    => $option->getValue(),
                'hasValue' => $option->hasValue(),
                'type'     => $option->getType()->name,
            ];
        });
    }
}
