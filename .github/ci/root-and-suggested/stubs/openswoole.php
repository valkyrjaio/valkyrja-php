<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

/*
 * The members of the OpenSwoole extension that the framework uses. Static analysis reads this file,
 * so it needs no extension. OpenSwooleStubTest compares each member with the extension.
 */

namespace OpenSwoole\Http;

class Server
{
    public function __construct(string $host, int $port = 0, int $mode = 1, int $sockType = 1)
    {
    }

    public function on(string $event, callable $callback): bool
    {
    }

    public function set(array $settings): bool
    {
    }

    public function start(): bool
    {
    }
}

class Request
{
    public $cookie;

    public $header;

    public $server;

    public $files;

    public $post;

    public function rawContent(): string|bool
    {
    }
}

class Response
{
    /** @var array<string, string>|null */
    public $header;

    /** @var array<array-key, string>|null */
    public $cookie;

    public function isWritable(): bool
    {
    }

    public function status(int $statusCode, string $reason = ''): bool
    {
    }

    public function header(string $key, string $value, bool $format = true): bool
    {
    }

    public function end(string|null $data = null): bool
    {
    }
}
