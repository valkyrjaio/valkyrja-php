<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Cli\Interaction\Input;

use Override;
use Valkyrja\Cli\Interaction\Argument\Contract\ArgumentContract;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Interaction\Option\Contract\OptionContract;

use function array_filter;
use function array_values;

class Input implements InputContract
{
    /** @var list<ArgumentContract> */
    protected array $arguments;

    /** @var list<OptionContract> */
    protected array $options;

    /**
     * @param non-empty-string   $caller      The caller (application name)
     * @param non-empty-string   $commandName The command name
     * @param ArgumentContract[] $arguments   The arguments
     * @param OptionContract[]   $options     The options
     */
    public function __construct(
        protected string $caller = 'valkyrja',
        protected string $commandName = 'list',
        array $arguments = [],
        array $options = []
    ) {
        $this->arguments = array_values($arguments);
        $this->options   = array_values($options);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCaller(): string
    {
        return $this->caller;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withCaller(string $caller): static
    {
        $new = clone $this;

        $new->caller = $caller;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCommandName(): string
    {
        return $this->commandName;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withCommandName(string $commandName): static
    {
        $new = clone $this;

        $new->commandName = $commandName;

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return list<ArgumentContract>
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
    public function withArguments(ArgumentContract ...$arguments): static
    {
        $new = clone $this;

        $new->arguments = array_values($arguments);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedArgument(ArgumentContract $argument): static
    {
        $new = clone $this;

        $new->arguments[] = $argument;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutArgument(string $value): static
    {
        $new = clone $this;

        $new->arguments = array_values(array_filter(
            $this->arguments,
            static fn (ArgumentContract $argument): bool => $argument->getValue() !== $value,
        ));

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutArguments(): static
    {
        $new = clone $this;

        $new->arguments = [];

        return $new;
    }

    /**
     * @inheritDoc
     *
     * @return list<OptionContract>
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
    public function getOption(string $name): array
    {
        return array_values(array_filter(
            $this->options,
            static fn (OptionContract $option): bool => $option->getName() === $name,
        ));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasOption(string $name): bool
    {
        return $this->getOption($name) !== [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withOptions(OptionContract ...$options): static
    {
        $new = clone $this;

        $new->options = array_values($options);

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withAddedOption(OptionContract $option): static
    {
        $new = clone $this;

        $new->options[] = $option;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutOption(string $name): static
    {
        $new = clone $this;

        $new->options = array_values(array_filter(
            $this->options,
            static fn (OptionContract $option): bool => $option->getName() !== $name,
        ));

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutOptions(): static
    {
        $new = clone $this;

        $new->options = [];

        return $new;
    }
}
