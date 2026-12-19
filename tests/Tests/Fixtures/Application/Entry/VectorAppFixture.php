<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Entry;

use Override;
use Valkyrja\Application\Entry\Abstract\App;
use Valkyrja\Throwable\Handler\Contract\ThrowableHandlerContract;

/**
 * An entry for the App vectors that records the default exception handler step and keeps the throwable handler it builds.
 */
final class VectorAppFixture extends App
{
    /**
     * Whether the default exception handler step ran.
     */
    public static bool $defaultExceptionHandlerCalled = false;

    /**
     * The throwable handler the last getThrowableHandler call built.
     */
    public static ThrowableHandlerContract|null $throwableHandler = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function defaultExceptionHandler(): void
    {
        self::$defaultExceptionHandlerCalled = true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getThrowableHandler(): ThrowableHandlerContract
    {
        return self::$throwableHandler = parent::getThrowableHandler();
    }
}
