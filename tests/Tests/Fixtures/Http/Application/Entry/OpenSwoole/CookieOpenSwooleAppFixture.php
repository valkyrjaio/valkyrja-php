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
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;

use function json_encode;

use const JSON_THROW_ON_ERROR;
use const PHP_EOL;

/**
 * Serves the cookies of each request on a free port, which it prints.
 */
final class CookieOpenSwooleAppFixture extends OpenSwooleApp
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
        return new TextResponse(json_encode($request->getCookieParams()->getAll(), JSON_THROW_ON_ERROR));
    }
}
