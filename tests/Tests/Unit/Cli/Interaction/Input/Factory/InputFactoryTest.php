<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Interaction\Input\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Argument\Contract\ArgumentContract;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Input\Factory\InputFactory;
use Valkyrja\Tests\Fixtures\Cli\Interaction\InteractionVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;

/**
 * Test the ArgumentFactory class.
 */
final class InputFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFromGlobalsVectors(): array
    {
        return VectorLoaderFixture::provide('cli.interaction.input.factory.input-factory.from-globals');
    }

    /**
     * Project an input to neutral data.
     *
     * @return array<string, mixed>
     */
    private static function inputVectorData(InputContract $input): array
    {
        return [
            'caller'      => $input->getCaller(),
            'commandName' => $input->getCommandName(),
            'arguments'   => array_map(static fn (ArgumentContract $argument): string => $argument->getValue(), $input->getArguments()),
            'options'     => InteractionVectorFixture::optionsData($input->getOptions()),
        ];
    }

    public function testDefaults(): void
    {
        $input = InputFactory::fromGlobals(
            args: [],
            applicationName: 'valkyrja',
            commandName: 'list',
        );

        self::assertSame('valkyrja', $input->getCaller());
        self::assertSame('list', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testApplicationName(): void
    {
        $_SERVER['argv'] = [];

        $input = InputFactory::fromGlobals(
            args: [],
            applicationName: 'test',
            commandName: 'list',
        );

        self::assertSame('test', $input->getCaller());
        self::assertSame('list', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testCommandName(): void
    {
        $_SERVER['argv'] = [];

        $input = InputFactory::fromGlobals(
            args: [],
            applicationName: 'valkyrja',
            commandName: 'test'
        );

        self::assertSame('valkyrja', $input->getCaller());
        self::assertSame('test', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testFromGlobals(): void
    {
        $args = $_SERVER['argv'] = [
            'cli',
            'command',
            '-t',
            '-v=value',
            '--value',
            '--value2=test',
            'argument',
            'argument2',
        ];

        $input = InputFactory::fromGlobals(
            args: $args,
            applicationName: 'valkyrja',
            commandName: 'list'
        );

        self::assertSame('cli', $input->getCaller());
        self::assertSame('command', $input->getCommandName());
        self::assertCount(2, $input->getArguments());
        self::assertCount(4, $input->getOptions());
    }

    public function testFromGlobalsWithPassedArgs(): void
    {
        $args = [
            'cli',
            'command',
            '-t',
            '-v=value',
            '--value',
            '--value2=test',
            'argument',
            'argument2',
        ];

        $input = InputFactory::fromGlobals(
            args: $args,
            applicationName: 'valkyrja',
            commandName: 'list'
        );

        self::assertSame('cli', $input->getCaller());
        self::assertSame('command', $input->getCommandName());
        self::assertCount(2, $input->getArguments());
        self::assertCount(4, $input->getOptions());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFromGlobalsVectors')]
    public function testFromGlobalsVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{applicationName: string, commandName: string, caller?: string, args: list<string>} $input */
            // PHP's argument vector holds the caller in its first slot, so a vector that names a caller puts it there.
            $args = isset($input['caller']) ? [$input['caller'], ...$input['args']] : $input['args'];

            return self::inputVectorData(InputFactory::fromGlobals($args, $input['applicationName'], $input['commandName']));
        });
    }
}
