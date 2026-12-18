<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Queue\Server\Handler\Contract;

use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;

interface JobHandlerContract
{
    /**
     * Handle a job and map any throwable to an outcome.
     */
    public function handle(JobContract $job): JobResult;

    /**
     * Settle the job's result, and return the result the entry settles with the processor.
     */
    public function settle(JobContract $job, JobResult $result): JobResult;

    /**
     * Terminate the job after the entry settles the result with the processor.
     */
    public function terminate(JobContract $job, JobResult $result): void;

    /**
     * Handle a job and run `settle` to get what the entry settles.
     */
    public function run(JobContract $job): JobResult;
}
