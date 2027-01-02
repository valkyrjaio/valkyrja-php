<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Application\Entry\OpenSwoole;

use OpenSwoole\Http\Server;
use Override;
use RuntimeException;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnreadableContentsStreamFixture;

use function getmypid;

use const PHP_EOL;

/**
 * Serves the id of the worker on a free port, which it prints, and fails on two paths.
 */
final class FailingOpenSwooleAppFixture extends OpenSwooleApp
{
    #[Override]
    public static function getSwooleServer(): Server
    {
        $server = new Server('127.0.0.1', 0);
        $server->set(['worker_num' => 1]);

        return $server;
    }

    #[Override]
    public static function onStart(Server $server): void
    {
        echo $server->port, PHP_EOL;
    }

    #[Override]
    public static function handleSwooleRequest(ApplicationContract $app, ContainerData $data, ServerRequestContract $request): ResponseContract
    {
        return match ($request->getUri()->getPath()) {
            '/handle'  => throw new RuntimeException('Handle failure.'),
            '/deliver' => new Response(
                body: new UnreadableContentsStreamFixture(),
                headers: new HeaderCollection(new Header('Set-Cookie', 'user=one'), new Header('X-Page', 'one'))
            ),
            default    => new TextResponse((string) getmypid()),
        };
    }
}
