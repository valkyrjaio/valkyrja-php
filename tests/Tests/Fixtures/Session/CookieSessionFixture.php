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
use Valkyrja\Session\Manager\Cookie\CookieSession;

/**
 * A cookie session that keeps each cookie value it sends, because the command line sends no header.
 */
final class CookieSessionFixture extends CookieSession
{
    /** @var string[] */
    public array $sentValues = [];

    /**
     * @inheritDoc
     */
    #[Override]
    protected function updateCookieSession(): void
    {
        $this->sentValues[] = $this->getDataAsCookieValue();

        parent::updateCookieSession();
    }
}
