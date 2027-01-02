<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Routing\Data\Contract;

use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Middleware\Contract\ProcessExitingMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;

interface RouteContract
{
    /**
     * Get the name.
     *
     * @return non-empty-string
     */
    public function getName(): string;

    /**
     * Create a new route with the specified name.
     *
     * @param non-empty-string $name The name
     */
    public function withName(string $name): static;

    /**
     * Get the description.
     *
     * @return non-empty-string
     */
    public function getDescription(): string;

    /**
     * Create a new route with the specified description.
     *
     * @param non-empty-string $description The description
     */
    public function withDescription(string $description): static;

    /**
     * Determine whether there is help text.
     */
    public function hasHelpText(): bool;

    /**
     * Get the help text.
     *
     * @return (callable():MessageContract)
     */
    public function getHelpText(): callable;

    /**
     * Get the help text message.
     */
    public function getHelpTextMessage(): MessageContract;

    /**
     * Create a new route with the specified help text.
     *
     * @param (callable():MessageContract) $helpText The help text
     */
    public function withHelpText(callable $helpText): static;

    /**
     * Determine if the route has arguments.
     */
    public function hasArguments(): bool;

    /**
     * Get the arguments.
     *
     * @return ArgumentParameterContract[]
     */
    public function getArguments(): array;

    /**
     * Determine if an argument exists by name.
     *
     * @param string $name The name
     */
    public function hasArgument(string $name): bool;

    /**
     * Get an argument by name.
     *
     * @param string $name The name
     */
    public function getArgument(string $name): ArgumentParameterContract;

    /**
     * Determine if the input provided an argument that the route declares.
     *
     * @param string $name The argument name
     */
    public function hasProvidedArgument(string $name): bool;

    /**
     * Get the first value the input gave an argument, or the default.
     *
     * @param string $name    The argument name
     * @param string $default The value to return if the first value is empty
     */
    public function getArgumentValue(string $name, string $default = ''): string;

    /**
     * Create a new route with the specified argument parameters.
     *
     * @param ArgumentParameterContract ...$arguments The argument parameters
     */
    public function withArguments(ArgumentParameterContract ...$arguments): static;

    /**
     * Create a new route with added argument parameters.
     *
     * @param ArgumentParameterContract ...$arguments The argument parameters
     */
    public function withAddedArguments(ArgumentParameterContract ...$arguments): static;

    /**
     * Determine if the route has options.
     */
    public function hasOptions(): bool;

    /**
     * Get the option parameters.
     *
     * @return OptionParameterContract[]
     */
    public function getOptions(): array;

    /**
     * Determine if an option parameter exists by name.
     */
    public function hasOption(string $name): bool;

    /**
     * Get an option parameter by name.
     *
     * @param string $name The option name
     */
    public function getOption(string $name): OptionParameterContract;

    /**
     * Determine if the input provided an option that the route declares.
     *
     * @param string $name The option name
     */
    public function hasProvidedOption(string $name): bool;

    /**
     * Get the first value the input gave an option, or a default.
     *
     * A default given here wins, and `null` is the only value that reaches the
     * option's own declared default value. The method returns an empty string
     * when the option declares no default value.
     *
     * @param string      $name    The option name
     * @param string|null $default The value to return if the first value is empty, or null for the declared default
     */
    public function getOptionValue(string $name, string|null $default = null): string;

    /**
     * Create a new route with the specified option parameters.
     *
     * @param OptionParameterContract ...$options The option parameters
     */
    public function withOptions(OptionParameterContract ...$options): static;

    /**
     * Create a new route with added option parameters.
     *
     * @param OptionParameterContract ...$options The option parameters
     */
    public function withAddedOptions(OptionParameterContract ...$options): static;

    /**
     * Get the route matched middleware.
     *
     * @return class-string<RouteMatchedMiddlewareContract>[]
     */
    public function getRouteMatchedMiddleware(): array;

    /**
     * Create a new route with the specified route matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withRouteMatchedMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added route matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedRouteMatchedMiddleware(string ...$middleware): static;

    /**
     * Get the route dispatched middleware.
     *
     * @return class-string<RouteDispatchedMiddlewareContract>[]
     */
    public function getRouteDispatchedMiddleware(): array;

    /**
     * Create a new route with the specified route dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withRouteDispatchedMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added route dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedRouteDispatchedMiddleware(string ...$middleware): static;

    /**
     * Get the throwable caught middleware.
     *
     * @return class-string<ThrowableCaughtMiddlewareContract>[]
     */
    public function getThrowableCaughtMiddleware(): array;

    /**
     * Create a new route with the specified throwable caught middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    public function withThrowableCaughtMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added throwable caught middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedThrowableCaughtMiddleware(string ...$middleware): static;

    /**
     * Get the process exiting middleware.
     *
     * @return class-string<ProcessExitingMiddlewareContract>[]
     */
    public function getProcessExitingMiddleware(): array;

    /**
     * Create a new route with the specified process exiting middleware.
     *
     * @param class-string<ProcessExitingMiddlewareContract> ...$middleware The middleware
     */
    public function withProcessExitingMiddleware(string ...$middleware): static;

    /**
     * Create a new route with added process exiting middleware.
     *
     * @param class-string<ProcessExitingMiddlewareContract> ...$middleware The middleware
     */
    public function withAddedProcessExitingMiddleware(string ...$middleware): static;

    /**
     * Get the handler.
     *
     * @return callable(ContainerContract, self): OutputContract
     */
    public function getHandler(): callable;

    /**
     * Create a new route with the specified handler.
     *
     * @param callable(ContainerContract, self): OutputContract $handler The handler
     */
    public function withHandler(callable $handler): static;
}
