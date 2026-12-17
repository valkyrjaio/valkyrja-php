<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Vector;

use RuntimeException;

use function array_key_exists;
use function array_map;
use function array_values;
use function basename;
use function copy;
use function count;
use function dirname;
use function escapeshellarg;
use function exec;
use function explode;
use function file_get_contents;
use function getenv;
use function glob;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_string;
use function json_decode;
use function mkdir;
use function realpath;
use function register_shutdown_function;
use function rmdir;
use function sort;
use function strlen;
use function substr;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const GLOB_ONLYDIR;
use const JSON_THROW_ON_ERROR;

final class VectorLoaderFixture
{
    /**
     * The environment variable that holds the path to the architecture checkout.
     */
    public const string PATH_VARIABLE = 'VALKYRJA_VECTORS_PATH';

    /**
     * @param string $architecturePath The absolute path to the architecture checkout
     * @param string $manifestPath     The absolute path to parity.json
     */
    public function __construct(
        private readonly string $architecturePath,
        private readonly string $manifestPath,
    ) {
    }

    /**
     * Create a loader from the environment and the manifest at the root of this repository.
     */
    public static function fromEnvironment(): self
    {
        $path = getenv(self::PATH_VARIABLE);

        if ($path === false || $path === '' || ! is_dir($path . '/component')) {
            throw new RuntimeException(
                'Set ' . self::PATH_VARIABLE . ' to the absolute path of an architecture checkout at the pinned revision'
            );
        }

        return new self($path, dirname(__DIR__, 4) . '/parity.json');
    }

    /**
     * Get the cases of one operation as data provider rows, keyed by the case id.
     *
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provide(string $operation): array
    {
        $loader    = self::fromEnvironment();
        $component = explode('.', $operation)[0];
        $file      = $loader->architecturePath . "/component/$component/vectors/" . substr($operation, strlen($component) + 1) . '.json';

        if (! is_file($file)) {
            throw new RuntimeException("No vectors exist for the operation `$operation`");
        }

        $vector  = $loader->readJson($file);
        $compare = (string) ($vector['compare'] ?? 'exact');
        $rows    = [];

        foreach (self::listOf($vector['cases'] ?? []) as $case) {
            /** @var array<string, mixed> $case */
            $case['compare']  = $compare;
            $case['declared'] = in_array($component, $loader->getDeclaredComponents(), true);

            if (array_key_exists('input', $case)) {
                $case['input'] = $loader->resolveFixtures($component, $case['input']);
            }

            $rows[(string) $case['id']] = ['case' => $case];
        }

        return $rows;
    }

    /**
     * Remove a fixture copy and its directory when the test process ends.
     */
    private static function removeOnShutdown(string $directory): void
    {
        register_shutdown_function(static function () use ($directory): void {
            array_map(unlink(...), glob($directory . '/*') ?: []);
            rmdir($directory);
        });
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function listOf(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * Get the architecture revision that the manifest pins.
     */
    public function getPinnedRevision(): string
    {
        $vectors = $this->readJson($this->manifestPath)['vectors'] ?? '';

        return is_string($vectors) ? $vectors : '';
    }

    /**
     * Get the revision of the architecture checkout, or null when the checkout is not a git checkout of its own.
     */
    public function getCheckoutRevision(): string|null
    {
        // A copy inside another repository would report that repository's revision, so the top level must be the checkout.
        $topLevel = $this->runGit('rev-parse --show-toplevel');

        if ($topLevel === null || realpath($topLevel[0] ?? '') !== realpath($this->architecturePath)) {
            return null;
        }

        return $this->runGit('rev-parse HEAD')[0] ?? null;
    }

    /**
     * Get the paths that differ from the checkout's revision.
     *
     * @return list<string>
     */
    public function getCheckoutChanges(): array
    {
        return $this->runGit('status --porcelain -- component') ?? [];
    }

    /**
     * Get the components that the manifest declares.
     *
     * @return list<string>
     */
    public function getDeclaredComponents(): array
    {
        return array_values(self::listOf($this->readJson($this->manifestPath)['components'] ?? []));
    }

    /**
     * Get the components that have vectors in the architecture checkout.
     *
     * @return list<string>
     */
    public function getKnownComponents(): array
    {
        $components = [];

        foreach (glob($this->architecturePath . '/component/*/vectors', GLOB_ONLYDIR) ?: [] as $directory) {
            $components[] = basename(dirname($directory));
        }

        sort($components);

        return $components;
    }

    /**
     * Get the operation ids of one component.
     *
     * @return list<string>
     */
    public function getOperations(string $component): array
    {
        $operations = [];

        foreach (glob($this->architecturePath . "/component/$component/vectors/*.json") ?: [] as $file) {
            $operations[] = (string) ($this->readJson($file)['operation'] ?? '');
        }

        sort($operations);

        return $operations;
    }

    /**
     * Run a git command in the architecture checkout, and get its output lines, or null when the command fails.
     *
     * @return list<string>|null
     */
    private function runGit(string $arguments): array|null
    {
        $output = [];
        $status = 0;

        exec('git -C ' . escapeshellarg($this->architecturePath) . ' ' . $arguments . ' 2>/dev/null', $output, $status);

        return $status === 0 ? array_values($output) : null;
    }

    /**
     * Replace each fixture reference in an input with the path of a fresh copy of the fixture.
     */
    private function resolveFixtures(string $component, mixed $input): mixed
    {
        if (! is_array($input)) {
            return $input;
        }

        if (isset($input['fixture']) && count($input) === 1) {
            $source = $this->architecturePath . "/component/$component/fixtures/" . (string) $input['fixture'];
            $target = sys_get_temp_dir() . '/valkyrja-vector-' . uniqid('', true);

            mkdir($target);
            self::removeOnShutdown($target);

            $target .= '/' . basename($source);

            if (! copy($source, $target)) {
                throw new RuntimeException("Cannot copy the fixture $source");
            }

            return $target;
        }

        foreach ($input as $key => $value) {
            $input[$key] = $this->resolveFixtures($component, $value);
        }

        return $input;
    }

    /**
     * Read a JSON file into an array.
     *
     * @return array<string, mixed>
     */
    private function readJson(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Cannot read $path");
        }

        /** @var array<string, mixed> $data */
        $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }
}
