<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Queue\Application\Entry;

use Override;
use Valkyrja\Queue\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\Abstract\InternalApp;
use Valkyrja\Tests\Fixtures\Queue\Provider\QueueTestComponentProviderFixture;

/**
 * Runs each job in a debug queue application whose base path and timezone differ from the host's.
 */
final class ProcessStateInternalAppFixture extends InternalApp
{
    /** @var non-empty-string */
    public const string TIMEZONE = 'Asia/Tokyo';

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getConfig(): QueueConfigContract
    {
        return new QueueConfig(
            dir: __DIR__,
            debugMode: true,
            timezone: self::TIMEZONE,
            providers: [new QueueTestComponentProviderFixture()],
        );
    }
}
