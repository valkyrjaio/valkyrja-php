<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Throwable\Handler;

use Override;
use Valkyrja\Throwable\Handler\Contract\ThrowableHandlerContract;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PlainTextHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;
use Whoops\Util\Misc;

use function class_exists;

use const E_ALL;

class WhoopsThrowableHandler implements ThrowableHandlerContract
{
    /**
     * Whether debug is enabled or not.
     *
     * @var bool
     */
    public static bool $enabled = false;

    /**
     * @inheritDoc
     */
    #[Override]
    public function enable(int $errorReportingLevel = E_ALL, bool $displayErrors = false): void
    {
        // If debug is already enabled
        if (static::$enabled || ! class_exists(Run::class)) {
            // Don't do things twice
            return;
        }

        // Debug is enabled
        static::$enabled = true;

        $run = new Run();

        // The error page renders nothing on the command line, and the process then
        // exits with 0, so the command line gets the plain text handler.
        $run->pushHandler(
            $this->isCommandLine()
                ? new PlainTextHandler()
                : new PrettyPageHandler()
        );

        // Now, we want a second handler that will run before the error page,
        // and immediately return an error message in JSON format, if something
        // goes awry.
        if (Misc::isAjaxRequest()) {
            $jsonHandler = new JsonResponseHandler();

            // You can also tell JsonResponseHandler to give you a full stack trace:
            $jsonHandler->addTraceToOutput(true);

            // You can also return a result compliant to the json:api spec
            // re: http://jsonapi.org/examples/#error-objects
            // tl;dr: error[] becomes errors[[]]
            $jsonHandler->setJsonApi(true);

            // And push it into the stack
            $run->pushHandler($jsonHandler);
        }

        // That's it! Register Whoops and throw a dummy exception:
        $run->register();
    }

    /**
     * Determine whether the process runs on the command line.
     */
    protected function isCommandLine(): bool
    {
        return Misc::isCommandLine();
    }
}
