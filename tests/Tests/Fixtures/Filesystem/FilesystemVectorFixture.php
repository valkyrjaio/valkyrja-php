<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Filesystem;

use Aws\S3\S3Client;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use RuntimeException;
use Valkyrja\Filesystem\Data\InMemoryFile;
use Valkyrja\Filesystem\Data\InMemoryMetadata;
use Valkyrja\Filesystem\Enum\Visibility;
use Valkyrja\Filesystem\Manager\Contract\FilesystemContract;
use Valkyrja\Filesystem\Manager\InMemoryFilesystem;
use Valkyrja\Filesystem\Manager\LocalFlysystemFilesystem;
use Valkyrja\Filesystem\Manager\S3FlysystemFilesystem;
use Valkyrja\Filesystem\Support\LocalVisibilityConverter;
use Valkyrja\Tests\Fixtures\Filesystem\Client\S3HandlerFixture;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

use function array_column;
use function array_filter;
use function array_map;
use function copy;
use function dirname;
use function explode;
use function file_get_contents;
use function fopen;
use function fwrite;
use function is_array;
use function is_dir;
use function is_file;
use function mkdir;
use function rewind;
use function rtrim;
use function sort;
use function strtolower;
use function sys_get_temp_dir;
use function time;
use function touch;
use function trim;
use function uniqid;

/**
 * Builds the filesystems of the Filesystem vectors, and runs the steps of a case on them.
 *
 * @phpstan-type Seed list<array{path: string, fixture: string, modified?: int}>
 * @phpstan-type Step array{call: string, args?: list<mixed>}
 */
final class FilesystemVectorFixture
{
    /**
     * Create an in-memory filesystem that holds one file for each seed entry.
     *
     * @param Seed $seed The seed
     */
    public static function inMemory(array $seed): InMemoryFilesystem
    {
        return new InMemoryFilesystem(...array_map(
            static fn (array $entry): InMemoryFile => new InMemoryFile(
                $entry['path'],
                self::contents(self::seedPath($entry)),
                timestamp: $entry['modified'] ?? 0
            ),
            $seed
        ));
    }

    /**
     * Create an in-memory filesystem from the files that a constructor case lists.
     *
     * @param list<array{path: string, contents: string, metadata?: array{mimetype: string, size: int, visibility: string}}> $files The files
     */
    public static function inMemoryFromFiles(array $files): InMemoryFilesystem
    {
        return new InMemoryFilesystem(...array_map(static function (array $file): InMemoryFile {
            $arguments = ['name' => $file['path'], 'contents' => self::contents($file['contents'])];

            if (isset($file['metadata'])) {
                $arguments['metadata'] = new InMemoryMetadata(...[
                    ...$file['metadata'],
                    'visibility' => self::visibilityNamed($file['metadata']['visibility']),
                ]);
            }

            return new InMemoryFile(...$arguments);
        }, $files));
    }

    /**
     * Create a local filesystem over a new directory that holds a copy of each seed fixture.
     *
     * @param Seed $seed The seed
     */
    public static function local(string $root, array $seed): LocalFlysystemFilesystem
    {
        foreach ($seed as $entry) {
            $target = $root . '/' . $entry['path'];

            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), recursive: true);
            }

            copy(self::seedPath($entry), $target);

            if (isset($entry['modified'])) {
                touch($target, $entry['modified']);
            }
        }

        return new LocalFlysystemFilesystem(new Filesystem(new LocalFilesystemAdapter($root, new LocalVisibilityConverter())));
    }

    /**
     * Create an S3 filesystem over a bucket in memory that holds one object for each seed entry.
     *
     * @param array{seed?: Seed, pageSize?: int, copyFails?: string} $input The input of the case
     */
    public static function s3(array $input): S3FlysystemFilesystem
    {
        $bucket = new S3HandlerFixture(pageSize: $input['pageSize'] ?? 1000);

        foreach ($input['seed'] ?? [] as $entry) {
            $bucket->objects[$entry['path']]  = ['acl' => 'private', 'metadata' => []];
            $bucket->contents[$entry['path']] = self::contents(self::seedPath($entry));
            $bucket->modified[$entry['path']] = $entry['modified'] ?? 0;
        }

        if (isset($input['copyFails'])) {
            $bucket->uncopyable = [$input['copyFails']];
        }

        $adapter = new AwsS3V3Adapter(
            client: new S3Client([
                'credentials' => ['key' => 'key', 'secret' => 'secret'],
                'region'      => 'us-east-1',
                'version'     => 'latest',
                'handler'     => $bucket,
            ]),
            bucket: 'bucket'
        );

        return new S3FlysystemFilesystem(new Filesystem($adapter), $adapter);
    }

    /**
     * Create a new, empty directory for a local filesystem.
     */
    public static function createRoot(): string
    {
        $root = sys_get_temp_dir() . '/valkyrja-filesystem-' . uniqid('', true);

        mkdir($root);

        return $root;
    }

    /**
     * Run each step on the filesystem, and project its result.
     *
     * @param list<Step> $steps The steps
     * @param Seed       $seed  The seed of the filesystem
     *
     * @return list<mixed>
     */
    public static function run(FilesystemContract $filesystem, array $steps, array $seed = []): array
    {
        $start    = time();
        $modified = array_column($seed, 'modified')[0] ?? null;

        return array_map(static function (array $step) use ($filesystem, $start, $modified): mixed {
            $call   = $step['call'];
            $result = $filesystem->{$call}(...self::arguments($call, $step['args'] ?? []));

            return match ($call) {
                'listContents' => self::filePaths($result),
                'mimetype'     => strtolower(trim(explode(';', $result)[0])),
                'timestamp'    => self::timeName((int) $result, $start, $modified),
                'visibility'   => $result->name,
                default        => $result,
            };
        }, $steps);
    }

    /**
     * Run each step on a filesystem from a constructor case, whose time the vector states as it is.
     *
     * @param list<Step> $steps The steps
     *
     * @return list<mixed>
     */
    public static function runConstructed(FilesystemContract $filesystem, array $steps): array
    {
        return array_map(
            static fn (array $step): mixed => $step['call'] === 'timestamp'
                ? $filesystem->timestamp(...$step['args'])
                : self::run($filesystem, [$step])[0],
            $steps
        );
    }

    /**
     * Tell whether a time is the time of a step, or name it when the seed states a time.
     */
    private static function timeName(int $time, int $start, int|null $modified): bool|string
    {
        $isNew = $time >= $start - 1 && $time <= time();

        return match (true) {
            $modified === null  => $isNew,
            $time === $modified => 'KEPT',
            $isNew              => 'NEW',
            default             => 'OTHER',
        };
    }

    /**
     * Create the arguments of one step.
     *
     * @param list<mixed> $arguments The arguments of the vector
     *
     * @return list<mixed>
     */
    private static function arguments(string $call, array $arguments): array
    {
        if ($call === 'setVisibility') {
            $arguments[1] = self::visibilityNamed((string) $arguments[1]);
        }

        return array_map(
            static fn (mixed $argument): mixed => is_array($argument) ? self::stream((string) $argument['stream']) : $argument,
            $arguments
        );
    }

    /**
     * Open a readable stream over a fixture copy, or over a text when no file has that path.
     *
     * @return resource
     */
    private static function stream(string $source)
    {
        $stream = is_file($source) ? fopen($source, 'r') : fopen('php://memory', 'w+');

        if ($stream === false) {
            throw new RuntimeException('Cannot open the stream argument');
        }

        if (! is_file($source)) {
            fwrite($stream, $source);
            rewind($stream);
        }

        return $stream;
    }

    /**
     * Get the sorted paths of the entries that are files.
     *
     * @param array<string, mixed>[] $entries The entries of a listing
     *
     * @return list<string>
     */
    private static function filePaths(array $entries): array
    {
        $files = array_filter($entries, static fn (array $entry): bool => ($entry['type'] ?? 'file') === 'file');
        $paths = array_map(static fn (string $path): string => rtrim($path, '/'), array_column($files, 'path'));

        sort($paths);

        return $paths;
    }

    /**
     * Get the visibility case with a name.
     */
    private static function visibilityNamed(string $name): Visibility
    {
        return array_column(Visibility::cases(), null, 'name')[$name];
    }

    /**
     * Get the path of the fixture that a seed entry names.
     *
     * @param array{path: string, fixture: string} $entry The seed entry
     */
    private static function seedPath(array $entry): string
    {
        return VectorLoaderFixture::fixturePath('filesystem', $entry['fixture']);
    }

    /**
     * Get the contents of a file.
     */
    private static function contents(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Cannot read $path");
        }

        return $contents;
    }
}
