<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\OpenSwoole;

use Override;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole\CookieOpenSwooleAppFixture;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole\FailingOpenSwooleAppFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function dirname;
use function fclose;
use function fgets;
use function file_get_contents;
use function http_get_last_response_headers;
use function implode;
use function is_resource;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function stream_context_create;
use function stream_get_contents;
use function var_export;

use const PHP_BINARY;

#[RequiresPhpExtension('openswoole')]
final class OpenSwooleServerTest extends TestCase
{
    /** @var resource|null */
    private mixed $server = null;

    /** @var array<int, resource> */
    private array $pipes = [];

    private string $url = '';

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

        parent::tearDown();
    }

    public function testTheRequestHoldsEachCookieThatTheClientSent(): void
    {
        $this->startServer(CookieOpenSwooleAppFixture::class);

        $context = stream_context_create(['http' => ['header' => 'Cookie: session=one; session=two; a.b=c']]);

        self::assertSame('{"session":["one","two"],"a.b":["c"]}', file_get_contents($this->url, context: $context));
    }

    public function testAnErrorGetsA500AndTheWorkerGoesOn(): void
    {
        $this->startServer(FailingOpenSwooleAppFixture::class);

        $worker = file_get_contents($this->url);

        foreach (['handle', 'deliver'] as $path) {
            $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);

            self::assertSame('', file_get_contents($this->url . $path, context: $context));

            $headers = implode("\n", http_get_last_response_headers() ?? []);

            self::assertStringStartsWith('HTTP/1.1 500 Internal Server Error', $headers);
            self::assertStringNotContainsString('Set-Cookie', $headers);
            self::assertStringNotContainsString('X-Page', $headers);

            // The same worker answers, so the error did not end it
            self::assertSame($worker, file_get_contents($this->url));
        }

        self::assertIsResource($this->server);

        // The end of the server ends the log too
        proc_terminate($this->server);

        $log = (string) stream_get_contents($this->pipes[2]);

        self::assertStringContainsString('RuntimeException: Handle failure.', $log);
        self::assertStringContainsString('RuntimeException: Read failure.', $log);
    }

    /**
     * Start a server, and keep its url.
     *
     * @param class-string<OpenSwooleApp> $entry The entry that runs the server
     */
    private function startServer(string $entry): void
    {
        $autoload = var_export(dirname(__DIR__, 7) . '/vendor/autoload.php', true);
        $config   = HttpConfig::class;

        $server = proc_open(
            [PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'display_errors=stderr', '-d', 'log_errors=1', '-d', 'error_log=', '-r', "require $autoload; $entry::run(new $config());"],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->pipes
        );

        self::assertIsResource($server);

        $this->server = $server;

        // The system chooses a free port, and the entry prints it
        $line = fgets($this->pipes[1]);

        if ($line === false) {
            self::fail('The server did not start: ' . stream_get_contents($this->pipes[2]));
        }

        $port = (int) $line;

        self::assertGreaterThan(0, $port);

        $this->url = "http://127.0.0.1:$port/";
    }
}
