<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\View\Template;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Fixtures\View\Renderer\PartsRendererFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;
use Valkyrja\View\Template\Template;
use Valkyrja\View\Throwable\Exception\ViewBlockNotStartedException;
use Valkyrja\View\Throwable\Exception\ViewEscapeEncodingFailureException;

/**
 * Test the Template class.
 */
final class TemplateTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideEscapeVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.escape');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideEndBlockVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.end-block');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetBlockVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.get-block');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetPartialVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.get-partial');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVariableVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.get-variable');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideHasBlockVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.has-block');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRenderVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.render');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetLayoutVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.set-layout');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetNameVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.set-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVariableVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.set-variable');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSetVariablesVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.set-variables');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideStartBlockVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.start-block');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithoutLayoutVectors(): array
    {
        return VectorLoaderFixture::provide('view.template.template.without-layout');
    }

    /**
     * @return array<string, array{callable(Template): mixed}>
     */
    public static function pageChanges(): array
    {
        return [
            'setVariable'  => [static fn (Template $template): Template => $template->setVariable('title', 'Page')],
            'setVariables' => [
                static fn (Template $template): Template => $template
                    ->setVariables(['title' => 'Page'])
                    ->setVariables(['other' => 'Page']),
            ],
            'in a partial' => [
                static function (Template $template): void {
                    $template->setVariable('title', 'Page');
                    $template->getPartial('partial', ['title' => 'Partial']);
                },
            ],
        ];
    }

    /**
     * Run the steps of a vector input on one template, and project the result of each step.
     *
     * @return list<mixed>
     */
    private static function runSteps(mixed $input): array
    {
        /** @var array{name: non-empty-string, variables?: array<non-empty-string, mixed>, templates: array<string, list<string|array{var: string}|array{call: string, args?: list<mixed>}>>, steps: list<array{call: string, args?: list<mixed>}>} $input */
        $template = new Template(new PartsRendererFixture($input['templates']), $input['name'], $input['variables'] ?? []);

        return self::runVectorSteps(
            $template,
            $input['steps'],
            static fn (string $call, mixed $result): mixed => $result === $template ? null : $result
        );
    }

    /**
     * @throws Exception
     */
    public function testImplementsContract(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertInstanceOf(TemplateContract::class, $template);
    }

    /**
     * @throws Exception
     */
    public function testGetName(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test-template');

        self::assertSame('test-template', $template->getName());
    }

    /**
     * @throws Exception
     */
    public function testSetName(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'original');

        $result = $template->setName('updated');

        self::assertSame($template, $result);
        self::assertSame('updated', $template->getName());
    }

    /**
     * @throws Exception
     */
    public function testGetVariablesEmpty(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame([], $template->getVariables());
    }

    /**
     * @throws Exception
     */
    public function testGetVariablesFromConstructor(): void
    {
        $renderer  = self::createStub(RendererContract::class);
        $variables = ['key' => 'value', 'foo' => 'bar'];
        $template  = new Template($renderer, 'test', $variables);

        self::assertSame($variables, $template->getVariables());
    }

    /**
     * @throws Exception
     */
    public function testSetVariables(): void
    {
        $renderer  = self::createStub(RendererContract::class);
        $template  = new Template($renderer, 'test', ['existing' => 'value']);
        $variables = ['new' => 'data'];

        $result = $template->setVariables($variables);

        self::assertSame($template, $result);
        self::assertSame(['existing' => 'value', 'new' => 'data'], $template->getVariables());
    }

    /**
     * @throws Exception
     */
    public function testSetVariablesMerges(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test', ['a' => '1', 'b' => '2']);

        $template->setVariables(['b' => 'updated', 'c' => '3']);

        self::assertSame(['a' => '1', 'b' => 'updated', 'c' => '3'], $template->getVariables());
    }

    /**
     * @throws Exception
     */
    public function testGetVariable(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test', ['key' => 'value']);

        self::assertSame('value', $template->getVariable('key'));
    }

    /**
     * @throws Exception
     */
    public function testGetVariableReturnsNullForMissing(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertNull($template->getVariable('nonexistent'));
    }

    /**
     * @throws Exception
     */
    public function testSetVariable(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        $result = $template->setVariable('key', 'value');

        self::assertSame($template, $result);
        self::assertSame('value', $template->getVariable('key'));
    }

    /**
     * @throws Exception
     */
    public function testEscapeString(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $template->escape('<script>alert("xss")</script>'));
    }

    /**
     * @throws Exception
     */
    public function testEscapeInteger(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame('123', $template->escape(123));
    }

    /**
     * @throws Exception
     */
    public function testEscapeFloat(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame('3.14', $template->escape(3.14));
    }

    /**
     * @throws Exception
     */
    public function testEscapeHtmlEntities(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame('&amp;', $template->escape('&'));
        self::assertSame('&#039;', $template->escape("'"));
        self::assertSame('&quot;', $template->escape('"'));
        self::assertSame('&lt;', $template->escape('<'));
        self::assertSame('&gt;', $template->escape('>'));
    }

    /**
     * @throws Exception
     */
    public function testWithoutLayout(): void
    {
        $templateContent = '<p>Content</p>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->willReturn($templateContent);

        $template = new Template($renderer, 'test');
        $template->setLayout('layouts/main');

        $result = $template->withoutLayout();

        self::assertSame($template, $result);
        self::assertSame($templateContent, $template->render());
    }

    /**
     * @throws Exception
     */
    public function testSetLayoutWithEmptyString(): void
    {
        $templateContent = '<p>Content</p>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->willReturn($templateContent);

        $template = new Template($renderer, 'test');
        $template->setLayout('layouts/main');

        $result = $template->setLayout('');

        self::assertSame($template, $result);
        self::assertSame($templateContent, $template->render());
    }

    /**
     * @throws Exception
     */
    public function testSetLayoutWithValue(): void
    {
        $templateContent = '<p>Content</p>';
        $layoutContent   = '<html lang="en"><body><p>Content</p></body></html>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->exactly(2))
            ->method('renderFile')
            ->willReturnOnConsecutiveCalls($templateContent, $layoutContent);

        $template = new Template($renderer, 'test');

        $result = $template->setLayout('layouts/main');

        self::assertSame($template, $result);
        self::assertSame($layoutContent, $template->render());
    }

    /**
     * @throws Exception
     */
    public function testHasBlockReturnsFalseWhenNotSet(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertFalse($template->hasBlock('content'));
    }

    /**
     * @throws Exception
     */
    public function testGetBlockReturnsEmptyStringWhenNotSet(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'test');

        self::assertSame('', $template->getBlock('content'));
    }

    /**
     * @throws Exception
     */
    public function testStartAndEndBlock(): void
    {
        $blockContent = 'Block content here';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('startRender');
        $renderer->expects($this->once())
            ->method('endRender')
            ->willReturn($blockContent);

        $template = new Template($renderer, 'test');

        $template->startBlock('content');
        $template->endBlock();

        self::assertTrue($template->hasBlock('content'));
        self::assertSame($blockContent, $template->getBlock('content'));
    }

    /**
     * @throws Exception
     */
    public function testNestedBlocks(): void
    {
        $outerContent = 'Outer block';
        $innerContent = 'Inner block';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->exactly(2))
            ->method('startRender');
        $renderer->expects($this->exactly(2))
            ->method('endRender')
            ->willReturnOnConsecutiveCalls($innerContent, $outerContent);

        $template = new Template($renderer, 'test');

        $template->startBlock('outer');
        $template->startBlock('inner');
        $template->endBlock();
        $template->endBlock();

        self::assertTrue($template->hasBlock('outer'));
        self::assertTrue($template->hasBlock('inner'));
        self::assertSame($outerContent, $template->getBlock('outer'));
        self::assertSame($innerContent, $template->getBlock('inner'));
    }

    public function testEndBlockWithNoOpenBlockThrowsAndEndsNoRender(): void
    {
        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->never())->method('endRender');

        $this->expectException(ViewBlockNotStartedException::class);

        new Template($renderer, 'test')->endBlock();
    }

    public function testEndBlockThrowsAfterEachOpenBlockHasEnded(): void
    {
        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())->method('endRender')->willReturn('Block');

        $template = new Template($renderer, 'test');
        $template->startBlock('content');
        $template->endBlock();

        $this->expectException(ViewBlockNotStartedException::class);

        $template->endBlock();
    }

    /**
     * @throws Exception
     */
    public function testGetPartial(): void
    {
        $partialContent = '<div>Partial content</div>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->with(
                'partials/header',
                self::callback(static fn ($variables) => isset($variables['template']) && $variables['template'] instanceof Template)
            )
            ->willReturn($partialContent);

        $template = new Template($renderer, 'test');

        self::assertSame($partialContent, $template->getPartial('partials/header'));
    }

    /**
     * @throws Exception
     */
    public function testGetPartialWithVariables(): void
    {
        $partialContent = '<div>Welcome, John</div>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->with(
                'partials/greeting',
                self::callback(static fn ($variables) => $variables['name'] === 'John' && isset($variables['template']))
            )
            ->willReturn($partialContent);

        $template = new Template($renderer, 'test');

        self::assertSame($partialContent, $template->getPartial('partials/greeting', ['name' => 'John']));
    }

    /**
     * @throws Exception
     */
    public function testRender(): void
    {
        $renderedContent = '<html lang="en"><body>Hello</body></html>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->with(
                'home',
                self::callback(static fn ($variables) => isset($variables['template']) && $variables['template'] instanceof Template)
            )
            ->willReturn($renderedContent);

        $template = new Template($renderer, 'home');

        self::assertSame($renderedContent, $template->render());
    }

    /**
     * @throws Exception
     */
    public function testRenderWithVariables(): void
    {
        $renderedContent = '<html lang="en"><body>Hello, World</body></html>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->with(
                'greeting',
                self::callback(static fn ($variables) => $variables['name'] === 'World' && isset($variables['template']))
            )
            ->willReturn($renderedContent);

        $template = new Template($renderer, 'greeting');

        self::assertSame($renderedContent, $template->render(['name' => 'World']));
    }

    /**
     * @throws Exception
     */
    public function testRenderWithLayout(): void
    {
        $templateContent = '<main>Page content</main>';
        $layoutContent   = '<html lang="en"><body><main>Page content</main></body></html>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->exactly(2))
            ->method('renderFile')
            ->willReturnOnConsecutiveCalls($templateContent, $layoutContent);

        $template = new Template($renderer, 'page');
        $template->setLayout('layouts/main');

        self::assertSame($layoutContent, $template->render());
    }

    /**
     * @throws Exception
     */
    public function testToString(): void
    {
        $renderedContent = '<html lang="en"><body>ToString</body></html>';

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->once())
            ->method('renderFile')
            ->willReturn($renderedContent);

        $template = new Template($renderer, 'test');

        self::assertSame($renderedContent, (string) $template);
    }

    /**
     * @throws Exception
     */
    public function testRenderWithRecursiveLayoutChange(): void
    {
        $templateContent    = '<main>Page content</main>';
        $firstLayoutContent = '<div>First layout</div>';
        $finalLayoutContent = '<html lang="en"><body>Final layout</body></html>';

        $template = null;

        $renderer = $this->createMock(RendererContract::class);
        $renderer->expects($this->exactly(3))
            ->method('renderFile')
            ->willReturnCallback(
                static function (string $path) use (
                    &$template,
                    $templateContent,
                    $firstLayoutContent,
                    $finalLayoutContent
                ): string {
                    if ($path === 'page') {
                        return $templateContent;
                    }

                    if ($path === 'layouts/first') {
                        $template->setLayout('layouts/final');

                        return $firstLayoutContent;
                    }

                    return $finalLayoutContent;
                }
            );

        $template = new Template($renderer, 'page');
        $template->setLayout('layouts/first');

        self::assertSame($finalLayoutContent, $template->render());
    }

    /**
     * @param callable(Template): mixed $page The page
     *
     * @throws Exception
     */
    #[DataProvider('pageChanges')]
    public function testLayoutReceivesTheValueThatThePageSet(callable $page): void
    {
        $template = $this->createTemplateWithPage($page, ['title' => 'Constructor']);

        self::assertSame('Page', $template->render());
        self::assertSame('Page', $template->render(['title' => 'Render']));
    }

    /**
     * @throws Exception
     */
    public function testLayoutReceivesTheRenderValueThatThePageDoesNotSet(): void
    {
        $template = $this->createTemplateWithPage(
            static fn (Template $template): Template => $template->setVariable('other', 'Page')
        );
        $template->setVariable('title', 'Before the render');

        self::assertSame('Render', $template->render(['title' => 'Render']));
    }

    /**
     * @throws Exception
     */
    public function testEachOuterLayoutReceivesTheValueThatThePageSet(): void
    {
        self::assertSame(
            'Page',
            $this->renderInTwoLayouts(static fn (Template $template, string $title): Template => $template)
        );
    }

    /**
     * @throws Exception
     */
    public function testALayoutCanExtendTheValueForItsOuterLayout(): void
    {
        self::assertSame(
            'Page - Blog',
            $this->renderInTwoLayouts(
                static fn (Template $template, string $title): Template => $template
                    ->setVariable('title', "$title - Blog")
            )
        );
    }

    /**
     * @throws Exception
     */
    public function testThePageCannotReplaceTheTemplateOfTheLayout(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'page');
        $template->setLayout('layout');
        $received = null;
        $renderer->method('renderFile')->willReturnCallback(
            static function (string $path, array $variables) use ($template, &$received): string {
                if ($path === 'page') {
                    $template->setVariable('template', 'replaced');
                }

                $received = $variables['template'];

                return '';
            }
        );

        $template->render();

        self::assertSame($template, $received);
    }

    /**
     * @throws Exception
     */
    public function testEscapeThrowsExceptionOnEncodingFailure(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new class($renderer, 'test') extends Template {
            protected function convertEncoding(string $value): string|false
            {
                return false;
            }
        };

        $this->expectException(ViewEscapeEncodingFailureException::class);
        $this->expectExceptionMessage('Error occurred when encoding `test`');

        $template->escape('test');
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{name: non-empty-string, variables?: array<non-empty-string, mixed>} $input */
            $template = new Template(new PartsRendererFixture([]), ...$input);

            return ['name' => $template->getName(), 'variables' => $template->getVariables()];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideEscapeVectors')]
    public function testEscapeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): string {
            /** @var string $input */
            return new Template(new PartsRendererFixture([]), 'page')->escape($input);
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideEndBlockVectors')]
    public function testEndBlockVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetBlockVectors')]
    public function testGetBlockVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetPartialVectors')]
    public function testGetPartialVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetVariableVectors')]
    public function testGetVariableVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideHasBlockVectors')]
    public function testHasBlockVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideRenderVectors')]
    public function testRenderVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetLayoutVectors')]
    public function testSetLayoutVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetNameVectors')]
    public function testSetNameVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetVariableVectors')]
    public function testSetVariableVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSetVariablesVectors')]
    public function testSetVariablesVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideStartBlockVectors')]
    public function testStartBlockVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithoutLayoutVectors')]
    public function testWithoutLayoutVectors(array $case): void
    {
        self::assertVector($case, self::runSteps(...));
    }

    /**
     * @throws Exception
     */
    public function testAPartialRendersWithoutTheLayout(): void
    {
        $renderer = self::createStub(RendererContract::class);
        $renderer->method('renderFile')->willReturnArgument(0);

        $template = new Template($renderer, 'page');
        $template->setLayout('layouts/main');

        self::assertSame('partials/header', $template->getPartial('partials/header'));
    }

    /**
     * @throws Exception
     */
    public function testTheLayoutGetsANewVariableOfThePage(): void
    {
        $template = null;
        $renderer = self::createStub(RendererContract::class);
        $renderer
            ->method('renderFile')
            ->willReturnCallback(static function (string $name, array $variables) use (&$template): string {
                if ($name === 'page') {
                    $template->setVariable('title', 'The page title');
                }

                return $name . ':' . ($variables['title'] ?? '');
            });

        $template = new Template($renderer, 'page');
        $template->setLayout('layouts/main');

        self::assertSame('layouts/main:The page title', $template->render());
    }

    /**
     * Create a template whose layout renders the title that it receives.
     *
     * @param callable(Template): mixed      $page      The page
     * @param array<non-empty-string, mixed> $variables [optional] The variables
     *
     * @throws Exception
     */
    private function createTemplateWithPage(callable $page, array $variables = []): Template
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'page', $variables);
        $template->setLayout('layout');
        $renderer->method('renderFile')->willReturnCallback(
            static function (string $path, array $variables) use ($template, $page): string {
                if ($path === 'page') {
                    $page($template);
                }

                return $path === 'layout'
                    ? $variables['title']
                    : '';
            }
        );

        return $template;
    }

    /**
     * Render a page that sets a title, and get the title that the outer layout receives.
     *
     * @param callable(Template, string): mixed $innerLayout The inner layout
     *
     * @throws Exception
     */
    private function renderInTwoLayouts(callable $innerLayout): string
    {
        $renderer = self::createStub(RendererContract::class);
        $template = new Template($renderer, 'page', ['title' => 'Constructor']);
        $renderer->method('renderFile')->willReturnCallback(
            static function (string $path, array $variables) use ($template, $innerLayout): string {
                if ($path === 'page') {
                    $template->setVariable('title', 'Page')->setLayout('layouts/inner');
                }

                if ($path === 'layouts/inner') {
                    $innerLayout($template, $variables['title']);
                    $template->setLayout('layouts/outer');
                }

                return $variables['title'];
            }
        );

        return $template->render();
    }
}
