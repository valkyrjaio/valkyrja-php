<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Event\Attribute;

use Valkyrja\Event\Attribute\Listener;
use Valkyrja\Event\Attribute\Listener\Handler;
use Valkyrja\Tests\Fixtures\Event\EventFixture;

/**
 * A class that is a listener itself, with its handler.
 */
#[Listener(EventFixture::class, 'AttributedClassFixture')]
#[Handler([self::class, 'handle'])]
final class AttributedClassFixture
{
    public static function handle(): string
    {
        return 'Handled';
    }
}
