<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Server;

use Override;
use Throwable;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Server\Handler\RequestHandler;

/**
 * Records the response that it sends, and can skip handle() or fail to send.
 */
final class DeliveryRequestHandlerFixture extends RequestHandler
{
    /** A response that takes the place of what handle() does */
    public ResponseContract|null $handled = null;

    public ResponseContract|null $sent = null;

    public Throwable|null $failure = null;

    #[Override]
    public function handle(ServerRequestContract $request): ResponseContract
    {
        return $this->handled ?? parent::handle($request);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    public function send(ResponseContract $response): static
    {
        $this->sent = $response;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this;
    }
}
