<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Session;

use Override;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Session\Manager\Cookie\CookieSession;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function dirname;
use function fclose;
use function fgets;
use function file_get_contents;
use function file_put_contents;
use function http_get_last_response_headers;
use function implode;
use function is_resource;
use function preg_match;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function stream_context_create;
use function sys_get_temp_dir;
use function trim;
use function uniqid;
use function unlink;
use function var_export;

use const PHP_BINARY;

/**
 * Test the cookie session over HTTP, because the command line sends no cookie.
 */
final class CookieSessionCookieTest extends TestCase
{
    protected string $script;

    protected string $url;

    /** @var resource */
    protected $server;

    /** @var array<int, resource> */
    protected array $pipes = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->script = sys_get_temp_dir() . '/' . uniqid('valkyrja-cookie-session-', true) . '.php';

        $autoload  = var_export(dirname(__DIR__, 4) . '/vendor/autoload.php', true);
        $session   = CookieSession::class;
        $container = Container::class;
        $factory   = RequestFactory::class;

        file_put_contents($this->script, <<<PHP
            <?php

            require $autoload;

            \$session = new $session(new $container(), $factory::fromGlobals());

            if (\$_SERVER['REQUEST_URI'] === '/visit') {
                \$session->set('user', 'one');
            }

            echo json_encode(\$session->all());
            PHP);

        // The system chooses a free port, and the server prints it
        $server = proc_open(
            [PHP_BINARY, '-d', 'xdebug.mode=off', '-S', '127.0.0.1:0', $this->script],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $this->pipes
        );

        self::assertIsResource($server);

        $this->server = $server;

        $this->url = $this->getServerUrl();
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

        unlink($this->script);

        parent::tearDown();
    }

    public function testTheCookieBringsTheValuesBackUntilTheBrowserCloses(): void
    {
        [, $headers] = $this->request('/visit');

        self::assertSame(1, preg_match('/^Set-Cookie: ([^;]+)(.*)$/mi', $headers, $matches));
        self::assertSame('; path=/; HttpOnly; SameSite=lax', trim($matches[2] ?? ''));
        // A cookie without an expiry lasts until the browser closes
        self::assertStringNotContainsStringIgnoringCase('expires', $matches[2] ?? '');
        self::assertSame('{"user":"one"}', $this->request('/', $matches[1] ?? '')[0]);
    }

    /**
     * Get the url that the server prints when it starts.
     */
    private function getServerUrl(): string
    {
        $output = '';

        // PHP can print a warning before the url
        while (($line = fgets($this->pipes[2])) !== false) {
            if (preg_match('#http://[\d.:]+#', $line, $matches) === 1) {
                return $matches[0];
            }

            $output .= $line;
        }

        self::fail("The server did not start: $output");
    }

    /**
     * Send a request, and get the body and the headers of the response.
     *
     * @return array{string, string}
     */
    private function request(string $path, string $cookie = ''): array
    {
        $header = $cookie === '' ? '' : "Cookie: $cookie";
        $body   = file_get_contents($this->url . $path, context: stream_context_create(['http' => ['header' => $header]]));

        return [(string) $body, implode("\n", http_get_last_response_headers() ?? [])];
    }
}
