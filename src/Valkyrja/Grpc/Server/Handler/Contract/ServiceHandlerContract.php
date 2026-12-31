<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Grpc\Server\Handler\Contract;

use Valkyrja\Grpc\Message\Call\Contract\ServiceCallContract;
use Valkyrja\Grpc\Message\Response\Contract\ServiceResponseContract;

interface ServiceHandlerContract
{
    /**
     * Handle the call, and return the response.
     * Outside debug mode, a throwable becomes a default response, which `ThrowableCaught` can replace.
     *
     * @param ServiceCallContract $call The inbound call
     */
    public function handle(ServiceCallContract $call): ServiceResponseContract;

    /**
     * Run the `SendingResponse` stage over the response, and return the resulting response.
     * An adapter calls it for every call that `handle()` returns from, including a failed or canceled call.
     *
     * @param ServiceCallContract     $call     The inbound call
     * @param ServiceResponseContract $response The response that the stage receives
     */
    public function send(ServiceCallContract $call, ServiceResponseContract $response): ServiceResponseContract;

    /**
     * Run the `ResponseSent` stage after the adapter writes the response.
     * An adapter also calls it when the response reports a failure or a cancellation.
     *
     * @param ServiceCallContract     $call     The inbound call
     * @param ServiceResponseContract $response The response that was written
     */
    public function terminate(ServiceCallContract $call, ServiceResponseContract $response): void;

    /**
     * Run `handle()` then `send()`.
     *
     * The adapter writes the returned response to the wire, then calls `terminate()`.
     *
     * @param ServiceCallContract $call The inbound call
     */
    public function run(ServiceCallContract $call): ServiceResponseContract;
}
