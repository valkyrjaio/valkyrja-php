<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\FrankenPhp;

use Override;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function dirname;
use function fclose;
use function fgets;
use function file_get_contents;
use function file_put_contents;
use function http_get_last_response_headers;
use function implode;
use function is_file;
use function is_resource;
use function mkdir;
use function preg_match;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function rmdir;
use function stream_context_create;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;
use function var_export;

use const PHP_BINARY;

final class FrankenPhpAppErrorTest extends TestCase
{
    protected string $directory;

    protected string $url;

    /** @var resource */
    protected $server;

    /** @var array<int, resource> */
    protected array $pipes = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('valkyrja-frankenphp-', true);

        mkdir($this->directory);

        $root     = dirname(__DIR__, 7);
        $autoload = var_export("$root/vendor/autoload.php", true);
        $dir      = var_export($root, true);
        $entry    = FrankenPhpApp::class;
        $config   = HttpConfig::class;

        // FrankenPHP declares its worker function in the global namespace
        file_put_contents("$this->directory/index.php", <<<PHP
            <?php

            require $autoload;

            function frankenphp_handle_request(callable \$handler): bool
            {
                \$handler();

                return false;
            }

            final class FailingEntry extends $entry
            {
                public static function handle(\$app, \$data, \$request): void
                {
                    header('HTTP/1.1 200 OK');
                    header('Set-Cookie: user=one');

                    if (\$_SERVER['REQUEST_URI'] === '/locked') {
                        // Debug mode throws a notice in the same way
                        set_error_handler(static fn (int \$level, string \$message) => throw new ErrorException(\$message));
                        ob_start(null, 0, 0);
                    } else {
                        ob_start();
                    }

                    echo 'Half a page';

                    throw new RuntimeException('Failure');
                }
            }

            FailingEntry::run(new $config(dir: $dir));
            PHP);

        // The command line sends no status line, so the test needs a web server.
        // The system chooses a free port, and the server prints it
        $server = proc_open(
            [
                PHP_BINARY,
                '-d', 'xdebug.mode=off',
                '-d', 'log_errors=1',
                '-d', "error_log=$this->directory/error.log",
                '-S', '127.0.0.1:0',
                "$this->directory/index.php",
            ],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->pipes
        );

        self::assertIsResource($server);

        $this->server = $server;

        $line = (string) fgets($this->pipes[2]);

        self::assertSame(1, preg_match('#http://[\d.:]+#', $line, $matches), $line);

        $this->url = $matches[0] ?? '';
    }

    #[Override]
    protected function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);

            foreach ($this->pipes as $pipe) {
                fclose($pipe);
            }

            proc_close($this->server);
        }

        foreach (['index.php', 'error.log'] as $file) {
            if (is_file("$this->directory/$file")) {
                unlink("$this->directory/$file");
            }
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    public function testAnErrorReplacesTheResponseThatHadStarted(): void
    {
        [$body, $headers, $log] = $this->request('/');

        self::assertSame('', $body);
        self::assertStringStartsWith('HTTP/1.1 500 ', $headers);
        self::assertStringNotContainsString('Set-Cookie', $headers);
        self::assertStringContainsString('RuntimeException: Failure', $log);
    }

    public function testABufferThatCannotBeRemovedRaisesNoOtherError(): void
    {
        [, $headers, $log] = $this->request('/locked');

        self::assertStringStartsWith('HTTP/1.1 500 ', $headers);
        self::assertStringContainsString('RuntimeException: Failure', $log);
        self::assertStringNotContainsString('ErrorException', $log);
    }

    /**
     * Send a request, and get the body, the headers, and the error log.
     *
     * @return array{string, string, string}
     */
    private function request(string $path): array
    {
        $body = file_get_contents($this->url . $path, context: stream_context_create(['http' => ['ignore_errors' => true]]));

        return [
            (string) $body,
            implode("\n", http_get_last_response_headers() ?? []),
            (string) file_get_contents("$this->directory/error.log"),
        ];
    }
}
