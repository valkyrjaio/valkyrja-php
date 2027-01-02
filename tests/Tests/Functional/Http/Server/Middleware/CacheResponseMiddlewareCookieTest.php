<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Server\Middleware;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Crypt\Manager\SodiumCrypt;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Middleware\Handler\RequestReceivedHandler;
use Valkyrja\Http\Middleware\Handler\ResponseSentHandler;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;
use Valkyrja\Session\Data\SessionPhpConfig;
use Valkyrja\Session\Manager\Cookie\CookieSession;
use Valkyrja\Session\Manager\Cookie\EncryptedCookieSession;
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
 * Test the response cache over HTTP, because the command line keeps no cookie that PHP sends.
 */
final class CacheResponseMiddlewareCookieTest extends TestCase
{
    protected string $directory;

    protected string $url;

    /** @var resource */
    protected $server;

    /** @var array<int, resource> */
    protected array $pipes = [];

    /**
     * @return array<string, array{string, bool}>
     */
    public static function pageProvider(): array
    {
        return [
            'a page without a cookie'     => ['/', true],
            'a cookie session'            => ['/cookie-session', false],
            'an encrypted cookie session' => ['/encrypted-cookie-session', false],
            'a php session'               => ['/php-session', false],
            'a cookie of the application' => ['/setcookie', false],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sessionProvider(): array
    {
        return [
            'a cookie session'            => ['/cookie-session'],
            'an encrypted cookie session' => ['/encrypted-cookie-session'],
            'a php session'               => ['/php-session'],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/' . uniqid('valkyrja-cache-', true);

        mkdir("$this->directory/store", recursive: true);
        mkdir("$this->directory/cache");

        $autoload         = var_export(dirname(__DIR__, 6) . '/vendor/autoload.php', true);
        $cache            = var_export("$this->directory/cache", true);
        $factory          = RequestFactory::class;
        $middleware       = CacheResponseMiddleware::class;
        $received         = RequestReceivedHandler::class;
        $sent             = ResponseSentHandler::class;
        $contract         = ResponseContract::class;
        $response         = TextResponse::class;
        $cookieSession    = CookieSession::class;
        $encryptedSession = EncryptedCookieSession::class;
        $crypt            = SodiumCrypt::class;
        $container        = Container::class;
        $phpSession       = PhpSession::class;
        $phpConfig        = SessionPhpConfig::class;

        file_put_contents("$this->directory/index.php", <<<PHP
            <?php

            require $autoload;

            \$middleware = new $middleware($cache);
            \$request    = \$middleware->requestReceived($factory::fromGlobals(), new $received());

            if (\$request instanceof $contract) {
                \$request->send();

                return;
            }

            \$path    = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);
            \$token   = bin2hex(random_bytes(8));
            \$session = match (\$path) {
                '/cookie-session'           => new $cookieSession(new $container(), \$request, 'session'),
                '/encrypted-cookie-session' => new $encryptedSession(new $crypt(str_repeat('a', 64)), new $container(), \$request, 'session'),
                '/php-session'              => new $phpSession(new $phpConfig()),
                default                     => null,
            };

            if (isset(\$_GET['read'])) {
                \$token = \$session->get('token', 'no token');
            } else {
                \$session?->set('token', \$token);
            }

            if (\$path === '/setcookie') {
                setcookie('token', \$token);
            }

            \$response = new $response(\$token);
            \$response->send();

            // The cache must see a cookie that PHP sent already
            headers_sent() || throw new LogicException('The headers must be sent before the cache runs');

            \$middleware->responseSent(\$request, \$response, new $sent());
            PHP);

        // The system chooses a free port, and the server prints it
        $server = proc_open(
            [
                PHP_BINARY,
                '-d', 'xdebug.mode=off',
                '-d', "session.save_path=$this->directory/store",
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

        foreach ([...(array) glob("$this->directory/*/*"), "$this->directory/index.php"] as $file) {
            unlink((string) $file);
        }

        rmdir("$this->directory/store");
        rmdir("$this->directory/cache");
        rmdir($this->directory);

        parent::tearDown();
    }

    #[DataProvider('pageProvider')]
    public function testOnlyAPageWithoutACookieGoesToTheNextVisitor(string $path, bool $isShared): void
    {
        $first  = (string) file_get_contents($this->url . $path);
        $second = (string) file_get_contents($this->url . $path);

        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $first);
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $second);
        self::assertSame($isShared, $first === $second);
    }

    #[DataProvider('sessionProvider')]
    public function testThePageOfASignedInVisitorStaysOutOfTheCache(string $path): void
    {
        $token  = (string) file_get_contents($this->url . $path);
        $cookie = implode("\n", http_get_last_response_headers() ?? []);

        self::assertSame(1, preg_match('/^Set-Cookie: ([^;]+)/mi', $cookie, $matches), $cookie);

        $context = stream_context_create(['http' => ['header' => 'Cookie: ' . ($matches[1] ?? '')]]);

        // The page only reads the session, so PHP sends no cookie with it
        self::assertSame($token, file_get_contents("$this->url$path?read", context: $context));
        self::assertDoesNotMatchRegularExpression('/^Set-Cookie:/mi', implode("\n", http_get_last_response_headers() ?? []));

        self::assertSame('no token', file_get_contents("$this->url$path?read"));
        // The cache holds the page of a cookie session by now, and the signed-in visitor must not get it
        self::assertSame($token, file_get_contents("$this->url$path?read", context: $context));
    }
}
