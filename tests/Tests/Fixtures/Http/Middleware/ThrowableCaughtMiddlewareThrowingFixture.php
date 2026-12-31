<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware;

use RuntimeException;
use Throwable;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Tests\Fixtures\Http\Middleware\Trait\MiddlewareCounterTrait;

/**
 * Throws from the ThrowableCaught stage, so a test can drive the handler's recovery guard.
 */
final class ThrowableCaughtMiddlewareThrowingFixture implements ThrowableCaughtMiddlewareContract
{
    use MiddlewareCounterTrait;

    /** @var non-empty-string */
    public const string MESSAGE = 'the recovery itself failed';

    /**
     * @throws Throwable
     */
    public function throwableCaught(ServerRequestContract $request, ResponseContract $response, Throwable $throwable, ThrowableCaughtHandlerContract $handler): ResponseContract
    {
        $this->updateCounter();

        throw new RuntimeException(self::MESSAGE);
    }
}
