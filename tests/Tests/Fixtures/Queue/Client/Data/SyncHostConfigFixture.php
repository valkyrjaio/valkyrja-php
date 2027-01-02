<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Queue\Client\Data;

use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Queue\Application\Entry\Abstract\InternalApp;
use Valkyrja\Queue\Client\Data\Contract\QueueClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueSyncClientConfigContract;
use Valkyrja\Queue\Client\Manager\Contract\ClientContract;
use Valkyrja\Queue\Client\Manager\SyncClient;
use Valkyrja\Queue\Client\Provider\QueueClientComponentProvider;
use Valkyrja\Tests\Fixtures\Queue\Application\Entry\InternalAppFixture;

/**
 * An HTTP application that pushes its jobs through the sync client.
 */
final class SyncHostConfigFixture extends HttpConfig implements QueueClientConfigContract, QueueSyncClientConfigContract
{
    /** @var class-string<ClientContract> */
    public string $defaultQueueClient = SyncClient::class;

    /** @var class-string<InternalApp> */
    public string $syncEntry = InternalAppFixture::class;

    public function __construct()
    {
        parent::__construct(
            applicationName: 'host',
            providers: [new QueueClientComponentProvider()],
        );
    }
}
