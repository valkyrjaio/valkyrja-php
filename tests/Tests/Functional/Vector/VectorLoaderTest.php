<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Vector;

use Override;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use RuntimeException;
use Valkyrja\Tests\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_keys;
use function file_put_contents;
use function getenv;
use function json_encode;
use function mkdir;
use function putenv;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const JSON_THROW_ON_ERROR;

final class VectorLoaderTest extends TestCase
{
    use VectorTrait;

    private string $path = '';

    private string $vectorsPath = '';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->vectorsPath = (string) getenv(VectorLoaderFixture::PATH_VARIABLE);
        $this->path        = sys_get_temp_dir() . '/valkyrja-loader-' . uniqid('', true);

        mkdir($this->path . '/component/view/vectors', recursive: true);
        mkdir($this->path . '/component/view/fixtures/php', recursive: true);

        $this->writeVector('template.render');
        $this->writeVector('renderer.php-renderer.render', 'php');
        $this->writeVector('renderer.php-renderer.end-render', 'php');
        $this->writeVector('renderer.twig-renderer.render', 'twig');
        file_put_contents($this->path . '/component/view/fixtures/php/home.phtml', 'Home');
    }

    #[Override]
    protected function tearDown(): void
    {
        putenv(VectorLoaderFixture::PATH_VARIABLE . '=' . $this->vectorsPath);

        foreach (['template.render', 'renderer.php-renderer.render', 'renderer.php-renderer.end-render', 'renderer.twig-renderer.render'] as $name) {
            unlink($this->path . "/component/view/vectors/$name.json");
        }

        unlink($this->path . '/component/view/fixtures/php/home.phtml');
        unlink($this->path . '/parity.json');

        foreach (['/component/view/fixtures/php', '/component/view/fixtures', '/component/view/vectors', '/component/view', '/component', ''] as $directory) {
            rmdir($this->path . $directory);
        }

        parent::tearDown();
    }

    public function testOperationsLeaveOutAnUndeclaredAdapter(): void
    {
        $loader = $this->createLoader(['view' => ['php']]);

        self::assertSame(
            ['view.renderer.php-renderer.end-render', 'view.renderer.php-renderer.render', 'view.template.render'],
            $loader->getOperations('view')
        );
    }

    public function testOperationsWithNoDeclaredAdapterHoldOnlyTheUnscopedFiles(): void
    {
        self::assertSame(['view.template.render'], $this->createLoader([])->getOperations('view'));
    }

    public function testAnAdapterOfAnotherComponentDeclaresNothing(): void
    {
        self::assertSame(['view.template.render'], $this->createLoader(['mail' => ['php']])->getOperations('view'));
    }

    public function testKnownAdaptersListEachAdapterOnce(): void
    {
        self::assertSame(['php', 'twig'], $this->createLoader([])->getKnownAdapters('view'));
    }

    public function testDeclaredAdaptersComeFromTheManifest(): void
    {
        self::assertSame(['view' => ['php', 'twig']], $this->createLoader(['view' => ['php', 'twig']])->getDeclaredAdapters());
    }

    public function testUnknownAdaptersNameTheComponentAndTheAdapter(): void
    {
        $loader = $this->createLoader(['view' => ['php', 'blade'], 'mail' => ['php']]);

        self::assertSame(['view.blade', 'mail.php'], $loader->getUnknownAdapters());
    }

    public function testCasesOfAnUnscopedFileNeedNoAdapter(): void
    {
        self::assertSame(['a-case'], array_keys($this->createLoader([])->getCases('view.template.render')));
    }

    public function testCasesOfADeclaredAdapterRunAsAGapUntilTheComponentIsDeclared(): void
    {
        $operation = 'view.renderer.php-renderer.render';

        self::assertFalse($this->createLoader(['view' => ['php']])->getCases($operation)['a-case']['case']['declared']);
        self::assertTrue($this->createLoader(['view' => ['php']], ['view'])->getCases($operation)['a-case']['case']['declared']);
    }

    /**
     * @param array<string, list<string>> $adapters The declared adapters
     */
    #[TestWith([[]])]
    #[TestWith([['view' => ['php']]])]
    #[TestWith([['mail' => ['twig']]])]
    public function testCasesThrowForAnUndeclaredAdapter(array $adapters): void
    {
        $loader = $this->createLoader($adapters, ['view']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The operation `view.renderer.twig-renderer.render` needs the adapter `twig`, which parity.json does not declare for `view`');

        $loader->getCases('view.renderer.twig-renderer.render');
    }

    public function testCasesThrowForAnUnknownOperation(): void
    {
        $loader = $this->createLoader([]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No vectors exist for the operation `view.template.missing`');

        $loader->getCases('view.template.missing');
    }

    public function testAnAdapterThatIsNotAStringThrows(): void
    {
        $loader = $this->createLoader(['view' => ['php']]);

        $this->writeVector('template.render', ['php']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The `adapter` of a vector file must be a string');

        $loader->getOperations('view');
    }

    #[TestWith(['view', 'The `adapters` of parity.json must be a map'])]
    #[TestWith([['view' => 'php']])]
    #[TestWith([['view' => [1]]])]
    #[TestWith([['php']])]
    public function testAMalformedAdaptersMapThrows(mixed $adapters, string $message = 'parity.json must map each component in `adapters` to a list of adapter names'): void
    {
        $loader = $this->createLoader($adapters);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        $loader->getDeclaredAdapters();
    }

    public function testFixturePathFindsAFileAndADirectory(): void
    {
        $this->createLoader([]);
        putenv(VectorLoaderFixture::PATH_VARIABLE . '=' . $this->path);

        self::assertStringEqualsFile(VectorLoaderFixture::fixturePath('view', 'php/home.phtml'), 'Home');
        self::assertDirectoryExists(VectorLoaderFixture::fixturePath('view', 'php'));
    }

    public function testAMissingFixtureDoesNotPassACaseThatExpectsAFailure(): void
    {
        $this->createLoader([]);
        putenv(VectorLoaderFixture::PATH_VARIABLE . '=' . $this->path);

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('No fixture exists at');

        self::assertVector(['fails' => true], static fn (mixed $input): string => VectorLoaderFixture::fixturePath('view', 'php/missing.phtml'));
    }

    /**
     * Create a loader over the test directory, with a manifest that declares the given adapters and components.
     *
     * @param mixed        $adapters   The adapters, keyed by the component
     * @param list<string> $components The components
     */
    private function createLoader(mixed $adapters, array $components = []): VectorLoaderFixture
    {
        file_put_contents($this->path . '/parity.json', json_encode(['components' => $components, 'adapters' => $adapters], JSON_THROW_ON_ERROR));

        return new VectorLoaderFixture($this->path, $this->path . '/parity.json');
    }

    /**
     * Write a vector file with one case.
     *
     * @param mixed $adapter The adapter, or null for a file with no `adapter` key
     */
    private function writeVector(string $name, mixed $adapter = null): void
    {
        $vector = ['operation' => "view.$name", 'cases' => [['id' => 'a-case', 'expect' => null]]];

        if ($adapter !== null) {
            $vector['adapter'] = $adapter;
        }

        file_put_contents($this->path . "/component/view/vectors/$name.json", json_encode($vector, JSON_THROW_ON_ERROR));
    }
}
