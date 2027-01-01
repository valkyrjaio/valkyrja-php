<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Routing\Dispatcher;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Argument\Argument;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Routing\Collection\RouteCollection;
use Valkyrja\Cli\Routing\Data\ArgumentParameter;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Data\OptionParameter;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Dispatcher\Router;
use Valkyrja\Cli\Routing\Enum\ArgumentMode;
use Valkyrja\Cli\Routing\Enum\ArgumentValueMode;
use Valkyrja\Cli\Routing\Enum\OptionMode;
use Valkyrja\Cli\Routing\Enum\OptionValueMode;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingArgumentValuesValidationException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingInvalidOptionWithValueException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingOptionValuesValidationException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Tests\Fixtures\Cli\Middleware\ProcessExitingMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Cli\Middleware\ThrowableCaughtMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Middleware\RouteDispatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Cli\Routing\Middleware\RouteMatchedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function implode;

/**
 * Test the Router service.
 */
final class RouterTest extends TestCase
{
    use VectorTrait;

    public static function dispatch(ContainerContract $container, RouteContract $route): Output
    {
        return new Output(exitCode: ExitCode::SUCCESS);
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideDispatchVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.dispatcher.router.dispatch');
    }

    public function testRouteNotFound(): void
    {
        $router = new Router();
        $input  = new Input(commandName: 'non-existing-command');

        $output = $router->dispatch($input);

        self::assertSame(ExitCode::ERROR, $output->getExitCode());
    }

    public function testRouteNotFoundWithRouteNotMatchedMiddleware(): void
    {
        $input   = new Input(commandName: 'non-existing-command');
        $handler = $this->createMock(RouteNotMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeNotMatched')
            ->with($input, self::anything())
            ->willReturnArgument(1);

        $router = new Router(routeNotMatchedHandler: $handler);

        $router->dispatch($input);
    }

    public function testRouteFound(): void
    {
        $collection = new RouteCollection();
        $router     = new Router(collection: $collection);
        $input      = new Input(commandName: 'test-command');

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $output = $router->dispatch($input);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
    }

    public function testRouteFoundWithRouteMatchedMiddleware(): void
    {
        $collection = new RouteCollection();
        $input      = new Input(commandName: 'test-command');

        $handler = $this->createMock(RouteMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeMatched')
            ->with($input, self::anything())
            ->willReturnArgument(1);

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $router = new Router(
            collection: $collection,
            routeMatchedHandler: $handler
        );
        $router->dispatch($input);
    }

    public function testRouteFoundWithRouteMatchedMiddlewareReturningOutput(): void
    {
        $collection = new RouteCollection();
        $input      = new Input(commandName: 'test-command');
        $output     = new Output(exitCode: ExitCode::SUCCESS);

        $handler = $this->createMock(RouteMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeMatched')
            ->with($input, self::anything())
            ->willReturn($output);

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $router              = new Router(
            collection: $collection,
            routeMatchedHandler: $handler
        );
        $outputAfterDispatch = $router->dispatch($input);

        self::assertSame($output, $outputAfterDispatch);
    }

    public function testRouteFoundWithRouteDispatchedMiddleware(): void
    {
        $collection = new RouteCollection();
        $input      = new Input(commandName: 'test-command');

        $handler = $this->createMock(RouteDispatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeDispatched')
            ->with($input, self::anything(), self::anything())
            ->willReturnArgument(1);

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $router = new Router(
            collection: $collection,
            routeDispatchedHandler: $handler
        );
        $router->dispatch($input);
    }

    public function testDispatchRoute(): void
    {
        $router = new Router();
        $input  = new Input(commandName: 'test-command');

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );

        $output = $router->dispatchRoute($input, $command);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
    }

    public function testDispatchRouteWithArguments(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $arg1      = new Argument(value: 'arg1');
        $arg2      = new Argument(value: 'arg2');
        $arg3      = new Argument(value: 'arg3');
        $inputArgs = [$arg1, $arg2, $arg3];
        $input     = new Input(commandName: 'test-command', arguments: $inputArgs);

        $command = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            arguments: [
                new ArgumentParameter(
                    name: 'arg1',
                    description: 'description',
                ),
                new ArgumentParameter(
                    name: 'argArray',
                    description: 'description',
                    valueMode: ArgumentValueMode::ARRAY
                ),
            ]
        );

        $output = $router->dispatchRoute($input, $command);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
        self::assertSame([$arg1], $routeAfterOutput->getArgument('arg1')->getArguments());
        self::assertSame([$arg2, $arg3], $routeAfterOutput->getArgument('argArray')->getArguments());
    }

    public function testDispatchRouteWithOptions(): void
    {
        $container    = new Container();
        $router       = new Router(container: $container);
        $inputOptions = [new Option(name: 'option', value: 'value')];
        $input        = new Input(commandName: 'test-command', options: $inputOptions);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'option',
                    description: 'option description',
                ),
            ]
        );

        $output = $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
        self::assertSame($inputOptions, $routeAfterOutput->getOption('option')->getOptions());
    }

    public function testDispatchRouteBindsOptionByShortName(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $option    = new Option(name: 'f');
        $input     = new Input(commandName: 'test-command', options: [$option]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'force',
                    description: 'Force the command',
                    shortNames: ['f'],
                ),
            ]
        );

        $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame([$option], $routeAfterOutput->getOption('force')->getOptions());
    }

    public function testDispatchRouteBindsMultipleOptionsToArrayOption(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $optionA   = new Option(name: 'tag', value: 'a');
        $optionB   = new Option(name: 'tag', value: 'b');
        $input     = new Input(commandName: 'test-command', options: [$optionA, $optionB]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'tag',
                    description: 'A repeatable tag',
                    valueMode: OptionValueMode::ARRAY,
                ),
            ]
        );

        $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame([$optionA, $optionB], $routeAfterOutput->getOption('tag')->getOptions());
    }

    public function testDispatchRouteLeavesUnmatchedOptionParameterEmpty(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $input     = new Input(commandName: 'test-command', options: [new Option(name: 'other')]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'unused',
                    description: 'Never provided',
                ),
            ]
        );

        $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame([], $routeAfterOutput->getOption('unused')->getOptions());
    }

    public function testDispatchRouteThrowsWhenNoneFlagReceivesValue(): void
    {
        $this->expectException(CliRoutingInvalidOptionWithValueException::class);

        $router = new Router();
        $input  = new Input(commandName: 'test-command', options: [new Option(name: 'flag', value: 'nope')]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'flag',
                    description: 'A valueless flag',
                    valueMode: OptionValueMode::NONE,
                ),
            ]
        );

        $router->dispatchRoute($input, $route);
    }

    public function testDispatchRouteThrowsWhenRequiredOptionMissing(): void
    {
        $this->expectException(CliRoutingOptionValuesValidationException::class);

        $router = new Router();
        $input  = new Input(commandName: 'test-command');

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'required',
                    description: 'A required option',
                    mode: OptionMode::REQUIRED,
                ),
            ]
        );

        $router->dispatchRoute($input, $route);
    }

    public function testDispatchRouteThrowsWhenDefaultOptionReceivesMultiple(): void
    {
        $this->expectException(CliRoutingOptionValuesValidationException::class);

        $router = new Router();
        $input  = new Input(
            commandName: 'test-command',
            options: [new Option(name: 'single', value: 'a'), new Option(name: 'single', value: 'b')]
        );

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            options: [
                new OptionParameter(
                    name: 'single',
                    description: 'A single-value option',
                    valueMode: OptionValueMode::DEFAULT,
                ),
            ]
        );

        $router->dispatchRoute($input, $route);
    }

    public function testDispatchRouteWithFewerArgumentsThanParameters(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $argument  = new Argument(value: 'only');
        $input     = new Input(commandName: 'test-command', arguments: [$argument]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            arguments: [
                new ArgumentParameter(name: 'first', description: 'First argument'),
                new ArgumentParameter(name: 'second', description: 'Second argument'),
            ]
        );

        $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame([$argument], $routeAfterOutput->getArgument('first')->getArguments());
        self::assertSame([], $routeAfterOutput->getArgument('second')->getArguments());
    }

    public function testDispatchRouteThrowsWhenRequiredArgumentMissing(): void
    {
        $this->expectException(CliRoutingArgumentValuesValidationException::class);

        $router = new Router();
        $input  = new Input(commandName: 'test-command');

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            arguments: [
                new ArgumentParameter(
                    name: 'required',
                    description: 'A required argument',
                    mode: ArgumentMode::REQUIRED,
                ),
            ]
        );

        $router->dispatchRoute($input, $route);
    }

    public function testDispatchRouteArrayArgumentConsumesRemaining(): void
    {
        $container = new Container();
        $router    = new Router(container: $container);
        $first     = new Argument(value: 'a');
        $restB     = new Argument(value: 'b');
        $restC     = new Argument(value: 'c');
        $input     = new Input(commandName: 'test-command', arguments: [$first, $restB, $restC]);

        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            arguments: [
                new ArgumentParameter(name: 'first', description: 'First argument'),
                new ArgumentParameter(
                    name: 'rest',
                    description: 'Remaining arguments',
                    valueMode: ArgumentValueMode::ARRAY
                ),
            ]
        );

        $router->dispatchRoute($input, $route);

        $routeAfterOutput = $container->get(RouteContract::class);

        self::assertSame([$first], $routeAfterOutput->getArgument('first')->getArguments());
        self::assertSame([$restB, $restC], $routeAfterOutput->getArgument('rest')->getArguments());
    }

    public function testHelpRoute(): void
    {
        $collection = new RouteCollection();
        $router     = new Router(collection: $collection);
        $input      = new Input(commandName: 'help');

        $command = new Route(
            name: 'help',
            description: 'Help Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $output = $router->dispatch($input);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
    }

    public function testHelpRouteWithSpecificRoute(): void
    {
        $collection = new RouteCollection();
        $router     = new Router(collection: $collection);
        $input      = new Input(commandName: 'help', arguments: [new Argument(value: 'test-command')]);

        $command = new Route(
            name: 'help',
            description: 'Help Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command);

        $command2 = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch']
        );
        $collection->add($command2);

        $output = $router->dispatch($input);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideDispatchVectors')]
    public function testDispatchVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input   = (array) $input;
            $matched = null;
            $handler = static function (ContainerContract $container, RouteContract $route) use (&$matched): OutputContract {
                $matched = $route;

                return new Output();
            };

            $collection = new RouteCollection();

            foreach ((array) $input['routes'] as $route) {
                $collection->add(RouteVectorFixture::route($route, $handler));
            }

            $output = new Router(collection: $collection)->dispatch(RouteVectorFixture::input((array) $input['input']));
            $result = [
                'exitCode'  => $output->getExitCode() instanceof ExitCode ? $output->getExitCode()->name : $output->getExitCode(),
                'matched'   => $matched !== null,
                'arguments' => [],
                'options'   => [],
                'text'      => implode('', array_map(static fn (MessageContract $message): string => $message->getText(), $output->getMessages())),
            ];

            if ($matched instanceof RouteContract) {
                foreach ($matched->getArguments() as $argument) {
                    $result['arguments'][$argument->getName()] = $argument->getValues();
                }

                foreach ($matched->getOptions() as $option) {
                    $result['options'][$option->getName()] = $option->getValues();
                }
            }

            return $result;
        });
    }

    public function testDispatchRouteGivesTheMiddlewareOfTheRouteToEachStage(): void
    {
        $route = new Route(
            name: 'test-command',
            description: 'Test Command',
            handler: [self::class, 'dispatch'],
            routeMatchedMiddleware: [RouteMatchedMiddlewareFixture::class],
            routeDispatchedMiddleware: [RouteDispatchedMiddlewareFixture::class],
            throwableCaughtMiddleware: [ThrowableCaughtMiddlewareFixture::class],
            processExitingMiddleware: [ProcessExitingMiddlewareFixture::class],
        );

        $routeMatchedHandler = $this->createMock(RouteMatchedHandlerContract::class);
        $routeMatchedHandler->expects($this->once())->method('add')->with(RouteMatchedMiddlewareFixture::class);
        $routeMatchedHandler->method('routeMatched')->willReturnArgument(1);

        $routeDispatchedHandler = $this->createMock(RouteDispatchedHandlerContract::class);
        $routeDispatchedHandler->expects($this->once())->method('add')->with(RouteDispatchedMiddlewareFixture::class);
        $routeDispatchedHandler->method('routeDispatched')->willReturnArgument(1);

        $throwableCaughtHandler = $this->createMock(ThrowableCaughtHandlerContract::class);
        $throwableCaughtHandler->expects($this->once())->method('add')->with(ThrowableCaughtMiddlewareFixture::class);

        $processExitingHandler = $this->createMock(ProcessExitingHandlerContract::class);
        $processExitingHandler->expects($this->once())->method('add')->with(ProcessExitingMiddlewareFixture::class);

        $router = new Router(
            throwableCaughtHandler: $throwableCaughtHandler,
            routeMatchedHandler: $routeMatchedHandler,
            routeDispatchedHandler: $routeDispatchedHandler,
            processExitingHandler: $processExitingHandler,
        );

        $router->dispatchRoute(new Input(commandName: 'test-command'), $route);
    }

    public function testEachStageFindsItsRouteInTheContainer(): void
    {
        $container = new Container();
        $seen      = [];
        $matched   = new Route(name: 'test-command', description: 'Test Command', handler: [self::class, 'dispatch']);
        $replaced  = new Route(
            name: 'another-command',
            description: 'Another Command',
            handler: static function (ContainerContract $container) use (&$seen): OutputContract {
                $seen['Handler'] = $container->getSingleton(RouteContract::class)->getName();

                return new Output();
            }
        );

        $routeMatchedHandler = self::createStub(RouteMatchedHandlerContract::class);
        $routeMatchedHandler->method('routeMatched')->willReturnCallback(
            static function () use (&$seen, $container, $replaced): RouteContract {
                $seen['RouteMatched'] = $container->getSingleton(RouteContract::class)->getName();

                return $replaced;
            }
        );

        $router = new Router(container: $container, routeMatchedHandler: $routeMatchedHandler);
        $router->dispatchRoute(new Input(commandName: 'test-command'), $matched);

        self::assertSame(['RouteMatched' => 'test-command', 'Handler' => 'another-command'], $seen);
    }
}
