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
     * Handle the job, and return the result.
     * Outside debug mode, a throwable from before the `ThrowableCaught` stage becomes a default result, which that
     * stage can replace.
     */
    public function handle(JobContract $job): JobResult;

    /**
     * Run the `SettlingResult` stage over the result, and return the result that the entry settles with the processor.
     * An entry calls it for every result, including a result that comes from a throwable.
     */
    public function settle(JobContract $job, JobResult $result): JobResult;

    /**
     * Run the `ResultSettled` stage after the entry settles the result with the processor.
     * An entry calls it for every settled result, including a result that comes from a throwable.
     */
    public function terminate(JobContract $job, JobResult $result): void;

    /**
     * Handle a job and run `settle` to get what the entry settles.
     */
    public function run(JobContract $job): JobResult;
}
