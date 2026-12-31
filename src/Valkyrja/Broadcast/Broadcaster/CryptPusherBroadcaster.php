<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Broadcast\Broadcaster;

use Override;
use Pusher\Pusher;
use Valkyrja\Broadcast\Data\Contract\MessageContract;
use Valkyrja\Crypt\Manager\Contract\CryptContract;

use function json_encode;

use const JSON_THROW_ON_ERROR;

class CryptPusherBroadcaster extends PusherBroadcaster
{
    public function __construct(
        Pusher $pusher,
        protected CryptContract $crypt
    ) {
        parent::__construct($pusher);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function getPayload(MessageContract $message): string
    {
        return json_encode($this->crypt->encrypt(parent::getPayload($message)), JSON_THROW_ON_ERROR);
    }
}
