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
use Valkyrja\Session\Data\SessionPhpConfig;
use Valkyrja\Session\Manager\PhpSession;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function dirname;
use function fclose;
use function fgets;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function http_get_last_response_headers;
use function implode;
use function is_resource;
use function mkdir;
use function preg_match;
use function preg_match_all;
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

/**
 * Test the session over HTTP, because the command line sends no cookie.
 */
final class PhpSessionCookieTest extends TestCase
{
    protected const string NEW_ID = 'new-session-id';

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

        $this->directory = sys_get_temp_dir() . '/' . uniqid('valkyrja-session-', true);

        mkdir("$this->directory/store", recursive: true);

        $autoload = var_export(dirname(__DIR__, 4) . '/vendor/autoload.php', true);
        $newId    = var_export(self::NEW_ID, true);
        $session  = PhpSession::class;
        $config   = SessionPhpConfig::class;

        file_put_contents("$this->directory/index.php", <<<PHP
            <?php

            require $autoload;

            \$session = new $session(new $config());

            match (\$_SERVER['REQUEST_URI']) {
                '/sign-in'  => \$session->setId($newId) ?? \$session->set('role', 'admin'),
                '/sign-out' => \$session->destroy(),
                '/restart'  => [\$session->destroy(), ini_set('session.use_strict_mode', '0'), \$session->start(), \$session->set('user', 'two')],
                '/visit'    => \$session->set('user', 'one'),
                default     => null,
            };

            echo json_encode(\$session->all());
            PHP);

        // The system chooses a free port, and the server prints it
        $server = proc_open(
            [
                PHP_BINARY,
                '-d', 'xdebug.mode=off',
                '-d', "session.save_path=$this->directory/store",
                '-d', 'session.use_strict_mode=1',
                '-S', '127.0.0.1:0',
                "$this->directory/index.php",
            ],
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

        foreach ([...(array) glob("$this->directory/store/*"), "$this->directory/index.php"] as $file) {
            unlink((string) $file);
        }

        rmdir("$this->directory/store");
        rmdir($this->directory);

        parent::tearDown();
    }

    public function testASignInGivesTheVisitorTheNewIdAndEndsThePreviousOne(): void
    {
        [, $ids]    = $this->request('/visit');
        $previousId = $ids[0] ?? '';

        self::assertSame(['{"user":"one","role":"admin"}', [self::NEW_ID]], $this->request('/sign-in', $previousId));
        self::assertSame('{"user":"one","role":"admin"}', $this->request('/', self::NEW_ID)[0]);
        self::assertSame('[]', $this->request('/', $previousId)[0]);
    }

    public function testASignOutEndsTheSessionThatTheVisitorHolds(): void
    {
        [, $ids] = $this->request('/visit');
        $id      = $ids[0] ?? '';

        self::assertSame('{"user":"one"}', $this->request('/', $id)[0]);
        self::assertSame('[]', $this->request('/sign-out', $id)[0]);
        self::assertSame('[]', $this->request('/', $id)[0]);
    }

    public function testASessionAfterASignOutGetsANewIdWithoutStrictMode(): void
    {
        [, $ids]    = $this->request('/visit');
        $previousId = $ids[0] ?? '';

        [$body, $newIds] = $this->request('/restart', $previousId);

        self::assertSame('{"user":"two"}', $body);
        self::assertCount(1, $newIds);
        self::assertNotSame($previousId, $newIds[0] ?? '');
        self::assertSame('{"user":"two"}', $this->request('/', $newIds[0] ?? '')[0]);
        self::assertSame('[]', $this->request('/', $previousId)[0]);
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
     * Send a request, and get the body and the session ids that the response gives the visitor.
     *
     * @return array{string, string[]}
     */
    private function request(string $path, string|null $sessionId = null): array
    {
        $header = $sessionId === null ? '' : "Cookie: PHPSESSID=$sessionId";
        $body   = file_get_contents($this->url . $path, context: stream_context_create(['http' => ['header' => $header]]));

        preg_match_all('/^Set-Cookie: PHPSESSID=([^;]+)/mi', implode("\n", http_get_last_response_headers() ?? []), $matches);

        return [(string) $body, $matches[1]];
    }
}
