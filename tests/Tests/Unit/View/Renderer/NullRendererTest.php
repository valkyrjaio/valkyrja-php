<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\View\Renderer;

use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Renderer\NullRenderer;

final class NullRendererTest extends TestCase
{
    public function testImplementsContract(): void
    {
        self::assertInstanceOf(RendererContract::class, new NullRenderer());
    }

    public function testACaptureHoldsNoText(): void
    {
        $renderer = new NullRenderer();

        $renderer->startRender();

        self::assertSame('', $renderer->endRender());
    }

    public function testRendersEmptyTextForAnyTemplate(): void
    {
        $renderer = new NullRenderer();

        self::assertSame('', $renderer->render('page', ['name' => 'World']));
        self::assertSame('', $renderer->renderFile('page', ['name' => 'World']));
    }

    public function testCreateTemplateReturnsATemplateThatRendersEmptyText(): void
    {
        $template = new NullRenderer()->createTemplate('page', ['name' => 'World'])->setLayout('layout');

        $template->startBlock('content');
        $template->endBlock();

        self::assertSame('page', $template->getName());
        self::assertSame(['name' => 'World'], $template->getVariables());
        self::assertSame('', $template->getBlock('content'));
        self::assertSame('', $template->render());
    }
}
