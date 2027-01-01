<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

// Infection runs mutants in parallel, and TestCase::tearDown() empties the storage directory. Each
// process gets its own directory, so one mutant never deletes the files of another.
$thread = getenv('TEST_TOKEN');

if (is_string($thread) && $thread !== '') {
    $storage = getenv('MUTATION_STORAGE') . '/' . getmypid();

    // A mutant that timed out never reaches its shutdown function, and a process id can repeat.
    if (is_dir($storage)) {
        exec('rm -rf ' . escapeshellarg($storage));
    }

    foreach (['app', 'views'] as $directory) {
        mkdir("$storage/$directory", 0o777, true);
    }

    copy(dirname(__DIR__, 3) . '/tests/storage/.gitignore', "$storage/.gitignore");

    register_shutdown_function(static function () use ($storage): void {
        exec('rm -rf ' . escapeshellarg($storage));
    });

    // The path is relative to the tests directory.
    putenv('VALKYRJA_TEST_STORAGE_PATH=' . str_repeat('../', substr_count(dirname(__DIR__, 3) . '/tests', '/')) . ltrim($storage, '/'));
}

require __DIR__ . '/../phpunit/bootstrap.php';
