<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Routing\Data;

use Override;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Middleware\Contract\ProcessExitingMiddlewareContract;
use Valkyrja\Cli\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Cli\Routing\Data\Contract\ArgumentParameterContract;
use Valkyrja\Cli\Routing\Data\Contract\OptionParameterContract;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingInvalidArgumentNameException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingInvalidHelpTextCallableException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingInvalidOptionNameException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingNoHelpTextException;
use Valkyrja\Container\Manager\Contract\ContainerContract;

use function array_filter;
use function array_merge;
use function is_array;
use function reset;

class Route implements RouteContract
{
    /**
     * The help text callable.
     *
     * @var (callable():MessageContract)|null
     */
    protected $helpText;
    /** @var callable(ContainerContract, RouteContract): OutputContract */
    protected $handler;

    /**
     * @param non-empty-string                                          $name                      The name
     * @param non-empty-string                                          $description               The description
     * @param callable(ContainerContract, RouteContract):OutputContract $handler                   The handler
     * @param (callable():MessageContract)|null                         $helpText                  The help text
     * @param class-string<RouteMatchedMiddlewareContract>[]            $routeMatchedMiddleware    The command matched middleware
     * @param class-string<RouteDispatchedMiddlewareContract>[]         $routeDispatchedMiddleware The command dispatched middleware
     * @param class-string<ThrowableCaughtMiddlewareContract>[]         $throwableCaughtMiddleware The throwable caught middleware
     * @param class-string<ProcessExitingMiddlewareContract>[]          $processExitingMiddleware  The process exiting middleware
     * @param ArgumentParameterContract[]                               $arguments                 The arguments
     * @param OptionParameterContract[]                                 $options                   The options
     */
    public function __construct(
        protected string $name,
        protected string $description,
        callable $handler,
        callable|null $helpText = null,
        protected array $routeMatchedMiddleware = [],
        protected array $routeDispatchedMiddleware = [],
        protected array $throwableCaughtMiddleware = [],
        protected array $processExitingMiddleware = [],
        protected array $arguments = [],
        protected array $options = [],
    ) {
        $this->validateHelpText($helpText);

        $this->helpText = $helpText;
        $this->handler  = $handler;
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
    public function withName(string $name): static
    {
        $new = clone $this;

        $new->name = $name;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withDescription(string $description): static
    {
        $new = clone $this;

        $new->description = $description;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasHelpText(): bool
    {
        return $this->helpText !== null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHelpText(): callable
    {
        return $this->helpText
            ?? throw new CliRoutingNoHelpTextException('No help text has been set for this route');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHelpTextMessage(): MessageContract
    {
        $helpText = $this->getHelpText();

        return $helpText();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHelpText(callable $helpText): static
    {
        $new = clone $this;

        $new->validateHelpText($helpText);

        $new->helpText = $helpText;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasArguments(): bool
    {
        return $this->arguments !== [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getArguments(): array
    {
        return $this->arguments;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasArgument(string $name): bool
    {
        return $this->filterArgumentByName($name) !== [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getArgument(string $name): ArgumentParameterContract
    {
        $arguments = $this->filterArgumentByName($name);

        return reset($arguments)
            ?: throw new CliRoutingInvalidArgumentNameException("The argument `$name` was not found");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasProvidedArgument(string $name): bool
    {
        $arguments = $this->filterArgumentByName($name);
        $argument  = reset($arguments);

        return $argument !== false && $argument->isProvided();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getArgumentValue(string $name, string $default = ''): string
    {
        $arguments = $this->filterArgumentByName($name);
        $argument  = reset($arguments);

        if ($argument === false || ! $argument->hasFirstValue()) {
            return $default;
        }

        return $argument->getFirstValue();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withArguments(ArgumentParameterContract ...$arguments): static
    {
        $new = clone $this;

        $new->arguments = $arguments;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedArguments(ArgumentParameterContract ...$arguments): static
    {
        $new = clone $this;

        $new->arguments = [
            ...$this->arguments,
            ...$arguments,
        ];

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasOptions(): bool
    {
        return $this->options !== [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasOption(string $name): bool
    {
        return $this->filterOptionByName($name) !== [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOption(string $name): OptionParameterContract
    {
        $options = $this->filterOptionByName($name);

        return reset($options)
            ?: throw new CliRoutingInvalidOptionNameException("The option `$name` was not found");
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasProvidedOption(string $name): bool
    {
        $options = $this->filterOptionByName($name);
        $option  = reset($options);

        return $option !== false && $option->isProvided();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getOptionValue(string $name, string|null $default = null): string
    {
        $options = $this->filterOptionByName($name);
        $option  = reset($options);

        if ($option !== false && $option->hasFirstValue()) {
            return $option->getFirstValue();
        }

        if ($default !== null) {
            return $default;
        }

        return $option !== false
            ? $option->getDefaultValue()
            : '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withOptions(OptionParameterContract ...$options): static
    {
        $new = clone $this;

        $new->options = $options;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedOptions(OptionParameterContract ...$options): static
    {
        $new = clone $this;

        $new->options = [
            ...$this->options,
            ...$options,
        ];

        return $new;
    }

    /**
     * Get the command matched middleware.
     *
     * @return class-string<RouteMatchedMiddlewareContract>[]
     */
    #[Override]
    public function getRouteMatchedMiddleware(): array
    {
        return $this->routeMatchedMiddleware;
    }

    /**
     * Create a new command with the specified command matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withRouteMatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeMatchedMiddleware = $middleware;

        return $new;
    }

    /**
     * Create a new command with added command matched middleware.
     *
     * @param class-string<RouteMatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedRouteMatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeMatchedMiddleware = array_merge($this->routeMatchedMiddleware, $middleware);

        return $new;
    }

    /**
     * Get the command dispatched middleware.
     *
     * @return class-string<RouteDispatchedMiddlewareContract>[]
     */
    #[Override]
    public function getRouteDispatchedMiddleware(): array
    {
        return $this->routeDispatchedMiddleware;
    }

    /**
     * Create a new command with the specified command dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withRouteDispatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeDispatchedMiddleware = $middleware;

        return $new;
    }

    /**
     * Create a new command with added command dispatched middleware.
     *
     * @param class-string<RouteDispatchedMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedRouteDispatchedMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->routeDispatchedMiddleware = array_merge($this->routeDispatchedMiddleware, $middleware);

        return $new;
    }

    /**
     * Get the throwable caught middleware.
     *
     * @return class-string<ThrowableCaughtMiddlewareContract>[]
     */
    #[Override]
    public function getThrowableCaughtMiddleware(): array
    {
        return $this->throwableCaughtMiddleware;
    }

    /**
     * Create a new command with the specified throwable caught middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withThrowableCaughtMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->throwableCaughtMiddleware = $middleware;

        return $new;
    }

    /**
     * Create a new command with added throwable caught middleware.
     *
     * @param class-string<ThrowableCaughtMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedThrowableCaughtMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->throwableCaughtMiddleware = array_merge($this->throwableCaughtMiddleware, $middleware);

        return $new;
    }

    /**
     * Get the process exiting middleware.
     *
     * @return class-string<ProcessExitingMiddlewareContract>[]
     */
    #[Override]
    public function getProcessExitingMiddleware(): array
    {
        return $this->processExitingMiddleware;
    }

    /**
     * Create a new command with the specified process exiting middleware.
     *
     * @param class-string<ProcessExitingMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withProcessExitingMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->processExitingMiddleware = $middleware;

        return $new;
    }

    /**
     * Create a new command with added process exiting middleware.
     *
     * @param class-string<ProcessExitingMiddlewareContract> ...$middleware The middleware
     */
    #[Override]
    public function withAddedProcessExitingMiddleware(string ...$middleware): static
    {
        $new = clone $this;

        $new->processExitingMiddleware = array_merge($this->processExitingMiddleware, $middleware);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHandler(): callable
    {
        return $this->handler;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHandler(callable $handler): static
    {
        $new = clone $this;

        $new->handler = $handler;

        return $new;
    }

    /**
     * Validate help text.
     *
     * @param (callable():MessageContract)|null $helpText The help text
     */
    protected function validateHelpText(callable|null $helpText = null): void
    {
        if ($helpText !== null && ! is_array($helpText)) {
            throw new CliRoutingInvalidHelpTextCallableException('Help text must be a callable array');
        }
    }

    /**
     * Filter the arguments by a given name.
     *
     * @param string $name The name
     *
     * @return ArgumentParameterContract[]
     */
    protected function filterArgumentByName(string $name): array
    {
        return array_filter(
            $this->arguments,
            static fn (ArgumentParameterContract $argument) => $argument->getName() === $name
        );
    }

    /**
     * Filter the options by a given name.
     *
     * @param string $name The name
     *
     * @return OptionParameterContract[]
     */
    protected function filterOptionByName(string $name): array
    {
        return array_filter(
            $this->options,
            static fn (OptionParameterContract $option) => $option->getName() === $name
        );
    }
}
