<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Session;

use Override;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Session\Manager\Cookie\CookieSession;

/**
 * A cookie session that keeps each value and each cookie that it sends, because the command line sends no header.
 */
final class CookieSessionFixture extends CookieSession
{
    /** @var string[] */
    public array $sentValues = [];

    /** @var CookieContract[] */
    public array $sentCookies = [];

    /**
     * @inheritDoc
     */
    #[Override]
    protected function updateCookieSession(): void
    {
        $this->sentValues[] = $this->getDataAsCookieValue();

        parent::updateCookieSession();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function sendCookie(CookieContract $cookie): void
    {
        $this->sentCookies[] = $cookie;

        parent::sendCookie($cookie);
    }
}
