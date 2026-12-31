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

use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Valkyrja\Tests\Abstract\TestCase;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_diff;
use function array_values;
use function dirname;
use function file_get_contents;
use function implode;
use function in_array;
use function preg_match_all;
use function str_ends_with;

final class ParityTest extends TestCase
{
    /**
     * @return array<string, array{component: string}>
     */
    public static function provideKnownComponents(): array
    {
        $rows = [];

        foreach (VectorLoaderFixture::fromEnvironment()->getKnownComponents() as $component) {
            $rows[$component] = ['component' => $component];
        }

        return $rows;
    }

    /**
     * Get every operation id that a test passes to VectorLoaderFixture::provide().
     *
     * @return list<string>
     */
    private static function getConsumedOperations(): array
    {
        $operations = [];
        $files      = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2)));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), 'Test.php')) {
                continue;
            }

            preg_match_all("/VectorLoaderFixture::provide\\('([^']+)'\\)/", (string) file_get_contents($file->getPathname()), $matches);

            foreach ($matches[1] as $operation) {
                $operations[] = $operation;
            }
        }

        return $operations;
    }

    public function testTheCheckoutIsAtThePinnedRevision(): void
    {
        $loader   = VectorLoaderFixture::fromEnvironment();
        $revision = $loader->getCheckoutRevision();

        if ($revision === null) {
            self::markTestSkipped('The architecture checkout is not a git checkout, so its revision is unknown.');
        }

        self::assertSame(
            $loader->getPinnedRevision(),
            $revision,
            'The architecture checkout is not at the revision that parity.json pins, so the vectors may differ from CI.'
        );
        self::assertSame(
            [],
            $loader->getCheckoutChanges(),
            'The architecture checkout has local changes, so the vectors may differ from CI.'
        );
    }

    public function testManifestDeclaresOnlyKnownComponents(): void
    {
        $loader = VectorLoaderFixture::fromEnvironment();

        $unknown = array_values(array_diff($loader->getDeclaredComponents(), $loader->getKnownComponents()));

        self::assertSame([], $unknown, 'No vectors exist for: ' . implode(', ', $unknown));
    }

    public function testManifestDeclaresOnlyKnownAdapters(): void
    {
        $unknown = VectorLoaderFixture::fromEnvironment()->getUnknownAdapters();

        self::assertSame([], $unknown, 'No vectors exist for the adapters: ' . implode(', ', $unknown));
    }

    #[DataProvider('provideKnownComponents')]
    public function testEveryOperationHasAConsumer(string $component): void
    {
        $loader = VectorLoaderFixture::fromEnvironment();

        if (! in_array($component, $loader->getDeclaredComponents(), true)) {
            self::markTestSkipped("Gap: parity.json does not declare the component `$component`");
        }

        $missing = array_values(array_diff($loader->getOperations($component), self::getConsumedOperations()));

        self::assertSame([], $missing, 'No test consumes: ' . implode(', ', $missing));
    }
}
