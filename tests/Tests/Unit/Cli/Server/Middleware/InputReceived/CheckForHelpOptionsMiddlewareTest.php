<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Middleware\InputReceived;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Argument\Contract\ArgumentContract;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Option\Contract\OptionContract;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\InputReceivedHandler;
use Valkyrja\Cli\Routing\Constant\OptionName;
use Valkyrja\Cli\Routing\Constant\OptionShortName;
use Valkyrja\Cli\Server\Constant\CommandName;
use Valkyrja\Cli\Server\Middleware\InputReceived\CheckForHelpOptionsMiddleware;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function array_values;

final class CheckForHelpOptionsMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideInputReceivedVectors(): array
    {
        return VectorLoaderFixture::provide('cli.server.middleware.input-received.check-for-help-options-middleware.input-received');
    }

    public function testWithoutHelpOptions(): void
    {
        $input   = new Input();
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckForHelpOptionsMiddleware(
            commandName: CommandName::HELP,
            optionName: OptionName::HELP,
            optionShortName: OptionShortName::HELP,
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
    }

    public function testWithHelpOption(): void
    {
        $input   = new Input()->withOptions(new Option(name: OptionName::HELP));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->willReturnArgument(0);

        $middleware = new CheckForHelpOptionsMiddleware(
            commandName: CommandName::HELP,
            optionName: OptionName::HELP,
            optionShortName: OptionShortName::HELP,
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertNotSame($input, $inputAfterMiddleware);
        self::assertSame(CommandName::HELP, $inputAfterMiddleware->getCommandName());
        self::assertNotEmpty($inputAfterMiddleware->getOptions());
        self::assertSame('command', $inputAfterMiddleware->getOptions()[0]->getName());
        self::assertSame($input->getCommandName(), $inputAfterMiddleware->getOptions()[0]->getValue());
    }

    public function testWithHelpShortOption(): void
    {
        $input   = new Input()->withOptions(new Option(name: OptionShortName::HELP));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->willReturnArgument(0);

        $middleware = new CheckForHelpOptionsMiddleware(
            commandName: CommandName::HELP,
            optionName: OptionName::HELP,
            optionShortName: OptionShortName::HELP,
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertNotSame($input, $inputAfterMiddleware);
        self::assertSame(CommandName::HELP, $inputAfterMiddleware->getCommandName());
        self::assertNotEmpty($inputAfterMiddleware->getOptions());
        self::assertSame('command', $inputAfterMiddleware->getOptions()[0]->getName());
        self::assertSame($input->getCommandName(), $inputAfterMiddleware->getOptions()[0]->getValue());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideInputReceivedVectors')]
    public function testInputReceivedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $result = new CheckForHelpOptionsMiddleware(
                commandName: CommandName::HELP,
                optionName: OptionName::HELP,
                optionShortName: OptionShortName::HELP,
            )->inputReceived(RouteVectorFixture::input((array) $input), new InputReceivedHandler());

            self::assertInstanceOf(InputContract::class, $result);

            return [
                'commandName' => $result->getCommandName(),
                'arguments'   => array_values(array_map(static fn (ArgumentContract $argument): string => $argument->getValue(), $result->getArguments())),
                'options'     => array_values(array_map(
                    static fn (OptionContract $option): array => [
                        'name'  => $option->getName(),
                        'value' => $option->getValue(),
                        'type'  => $option->getType()->name,
                    ],
                    $result->getOptions()
                )),
            ];
        });
    }
}
