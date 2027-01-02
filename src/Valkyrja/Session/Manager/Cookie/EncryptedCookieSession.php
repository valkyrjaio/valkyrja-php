<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Session\Manager\Cookie;

use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Crypt\Manager\Contract\CryptContract;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;

class EncryptedCookieSession extends CookieSession
{
    /**
     * @param non-empty-string|null $sessionId   The session id
     * @param non-empty-string|null $sessionName The session id
     */
    public function __construct(
        protected CryptContract $crypt,
        protected ContainerContract $container,
        protected ServerRequestContract $request,
        string|null $sessionId = null,
        string|null $sessionName = null
    ) {
        parent::__construct(
            container: $container,
            request: $request,
            sessionId: $sessionId,
            sessionName: $sessionName
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function setDataFromCookieValue(string $value): void
    {
        /** @psalm-suppress MixedPropertyTypeCoercion */
        $this->data = $this->crypt->decryptArray($value);
    }

    #[Override]
    protected function getDataAsCookieValue(): string
    {
        return $this->crypt->encryptArray($this->data);
    }
}
