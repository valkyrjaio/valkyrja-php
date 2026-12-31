<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\View\Renderer;

use Override;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;
use Valkyrja\View\Template\Template;

class NullRenderer implements RendererContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function startRender(): void
    {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function endRender(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function render(string $name, array $variables = []): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function createTemplate(string $name, array $variables = []): TemplateContract
    {
        return new Template(
            renderer: $this,
            name: $name,
            variables: $variables
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function renderFile(string $name, array $variables = []): string
    {
        return '';
    }
}
