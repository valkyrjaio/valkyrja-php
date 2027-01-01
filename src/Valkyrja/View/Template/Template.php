<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\View\Template;

use Override;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;
use Valkyrja\View\Throwable\Exception\ViewBlockNotStartedException;
use Valkyrja\View\Throwable\Exception\ViewEscapeEncodingFailureException;

use function array_merge;
use function array_pop;
use function htmlentities;
use function is_string;
use function mb_convert_encoding;

use const ENT_QUOTES;

class Template implements TemplateContract
{
    /**
     * The layout template.
     */
    protected string $layout = '';

    /**
     * The block status.
     *
     * @var non-empty-string[]
     */
    protected array $blockStatus = [];

    /**
     * The view blocks.
     *
     * @var array<non-empty-string, string>
     */
    protected array $blocks = [];

    /**
     * Whether to track layout changes.
     *
     * @var bool
     */
    protected bool $trackLayoutChanges = false;

    /**
     * Whether a layout change has occurred.
     *
     * @var bool
     */
    protected bool $hasLayoutChanged = false;

    /**
     * The variables set since the last render began.
     *
     * @var array<non-empty-string, mixed>
     */
    protected array $changedVariables = [];

    /**
     * @param non-empty-string               $name      The template name
     * @param array<non-empty-string, mixed> $variables The variables
     */
    public function __construct(
        protected RendererContract $renderer,
        protected string $name,
        protected array $variables = []
    ) {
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
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getVariables(): array
    {
        return $this->variables;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVariables(array $variables = []): static
    {
        $this->variables        = array_merge($this->variables, $variables);
        $this->changedVariables = array_merge($this->changedVariables, $variables);

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getVariable(string $key): mixed
    {
        return $this->variables[$key] ?? null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setVariable(string $key, mixed $value): static
    {
        /** @var scalar|object|array<array-key, mixed>|null $value */
        $this->variables[$key]        = $value;
        $this->changedVariables[$key] = $value;

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function escape(string|int|float $value): string
    {
        $encodedValue = $this->convertEncoding((string) $value);

        if (! is_string($encodedValue)) {
            throw new ViewEscapeEncodingFailureException("Error occurred when encoding `$value`");
        }

        return htmlentities($encodedValue, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setLayout(string $layout): static
    {
        // If we should be tracking layout changes
        if ($this->trackLayoutChanges) {
            // Set the flag
            $this->hasLayoutChanged = true;
        }

        $this->layout = $layout;

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withoutLayout(): static
    {
        $this->layout = '';

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getPartial(string $partial, array $variables = []): string
    {
        return $this->renderFile($partial, $variables);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getBlock(string $name): string
    {
        return $this->blocks[$name] ?? '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasBlock(string $name): bool
    {
        return isset($this->blocks[$name]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function startBlock(string $name): void
    {
        $this->blockStatus[] = $name;

        $this->renderer->startRender();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function endBlock(): void
    {
        // Without an open block, endRender would end a render that this template did not start
        $block = array_pop($this->blockStatus)
            ?? throw new ViewBlockNotStartedException('Cannot end a block, because no block is open');

        $this->blocks[$block] = $this->renderer->endRender();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function render(array $variables = []): string
    {
        return $this->renderFile($this->name, $variables, true);
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * Convert encoding of a string.
     *
     * @param string $value The value to convert
     *
     * @return string|false
     */
    protected function convertEncoding(string $value): string|false
    {
        return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
    }

    /**
     * Render a file.
     *
     * @param non-empty-string               $name         The file name
     * @param array<non-empty-string, mixed> $variables    [optional] The variables to set
     * @param bool                           $renderLayout [optional] Whether to render the layout
     */
    protected function renderFile(string $name, array $variables = [], bool $renderLayout = false): string
    {
        // Set the variables with the new variables and this view instance
        $variables = array_merge($this->variables, $variables, ['template' => $this]);

        // A partial keeps the changes that the page made before it
        if ($renderLayout) {
            $this->changedVariables = [];
        }

        // Render the template
        $template = $this->renderTemplate($name, $variables);

        // Check if a layout has been set
        if ($this->layout === '' || ! $renderLayout) {
            return $template;
        }

        // Begin tracking layout changes for recursive layout
        $this->trackLayoutChanges = true;

        return $this->renderLayout($this->layout, $variables);
    }

    /**
     * Render a layout.
     *
     * @param non-empty-string               $layout    The layout
     * @param array<non-empty-string, mixed> $variables [optional] The variables to set
     */
    protected function renderLayout(string $layout, array $variables = []): string
    {
        // The last value that a template set wins over the value that the page was rendered with
        $layoutVariables = array_merge($variables, $this->changedVariables, ['template' => $this]);

        // Render the layout
        $renderedLayout = $this->renderTemplate($layout, $layoutVariables);

        // Check if the layout has changed
        if ($this->trackLayoutChanges && $this->hasLayoutChanged && $this->layout !== '') {
            // Reset the flag
            $this->hasLayoutChanged = false;
            // Render the new layout
            $renderedLayout = $this->renderLayout($this->layout, $variables);
        }

        return $renderedLayout;
    }

    /**
     * Render a template.
     *
     * @param non-empty-string               $path      The path to render
     * @param array<non-empty-string, mixed> $variables [optional] The variables to set
     */
    protected function renderTemplate(string $path, array $variables = []): string
    {
        $variables = array_merge($this->variables, $variables);

        return $this->renderer->renderFile($path, $variables);
    }
}
