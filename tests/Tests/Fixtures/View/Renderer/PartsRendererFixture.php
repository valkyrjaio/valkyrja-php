<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\View\Renderer;

use Override;
use RuntimeException;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;
use Valkyrja\View\Template\Template;

use function array_key_last;
use function array_pop;
use function is_string;

/**
 * Renders the templates that a View vector lists as parts.
 */
final class PartsRendererFixture implements RendererContract
{
    /** @var list<string> */
    private array $captures = [];

    /**
     * @param array<string, list<string|array{var: string}|array{call: string, args?: list<mixed>}>> $templates The parts, keyed by the template name
     */
    public function __construct(
        private readonly array $templates,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function startRender(): void
    {
        $this->captures[] = '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function endRender(): string
    {
        return array_pop($this->captures) ?? '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function render(string $name, array $variables = []): string
    {
        return $this->createTemplate($name, $variables)->render();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function createTemplate(string $name, array $variables = []): TemplateContract
    {
        return new Template($this, $name, $variables);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function renderFile(string $name, array $variables = []): string
    {
        $parts = $this->templates[$name] ?? throw new RuntimeException("No template named `$name`");

        $this->startRender();

        foreach ($parts as $part) {
            $this->write(match (true) {
                is_string($part)    => $part,
                isset($part['var']) => $variables[$part['var']],
                default             => $variables['template']->{$part['call']}(...($part['args'] ?? [])),
            });
        }

        return $this->endRender();
    }

    /**
     * Add a text to the newest capture, and ignore any other value.
     */
    private function write(mixed $value): void
    {
        if (is_string($value)) {
            $this->captures[array_key_last($this->captures)] .= $value;
        }
    }
}
