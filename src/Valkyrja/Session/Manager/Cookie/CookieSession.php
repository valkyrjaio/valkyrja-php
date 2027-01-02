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

use JsonException;
use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Session\Manager\Abstract\Session;
use Valkyrja\Type\Array\Factory\ArrayFactory;

use function setcookie;

class CookieSession extends Session
{
    /**
     * @param non-empty-string|null $sessionId   The session id
     * @param non-empty-string|null $sessionName The session id
     */
    public function __construct(
        protected ContainerContract $container,
        protected ServerRequestContract $request,
        string|null $sessionId = null,
        string|null $sessionName = null
    ) {
        parent::__construct(
            sessionId: $sessionId ?? 'VALKYRJA_SESSION',
            sessionName: $sessionName
        );
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function start(): void
    {
        $id = $this->getId();

        if ($id === '') {
            return;
        }

        $cookieParams = $this->request->getCookieParams();

        if (! $cookieParams->has($id)) {
            return;
        }

        $dataString = (string) $cookieParams->get($id);

        if ($dataString === '') {
            return;
        }

        $this->setDataFromCookieValue($dataString);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function setGeneratedId(): void
    {
        // The id is the name of the cookie that holds the values, and it identifies no visitor
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function set(string $id, $value): void
    {
        parent::set($id, $value);

        $this->updateCookieSession();
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function remove(string $id): bool
    {
        $removed = parent::remove($id);

        if ($removed) {
            $this->updateCookieSession();
        }

        return $removed;
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function clear(): void
    {
        parent::clear();

        $this->updateCookieSession();
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException
     */
    #[Override]
    public function destroy(): void
    {
        parent::destroy();

        $this->updateCookieSession();
    }

    /**
     * @param non-empty-string $value The cookie value
     *
     * @throws JsonException
     */
    protected function setDataFromCookieValue(string $value): void
    {
        /** @psalm-suppress MixedPropertyTypeCoercion */
        $this->data = ArrayFactory::fromString($value);
    }

    /**
     * @throws JsonException
     */
    protected function getDataAsCookieValue(): string
    {
        return ArrayFactory::toString($this->data);
    }

    /**
     * Send the values of the session to the visitor in its cookie.
     *
     * @throws JsonException
     */
    protected function updateCookieSession(): void
    {
        $cookie = new Cookie(name: $this->getId(), value: $this->getDataAsCookieValue());

        // The request handler binds a new collection for each request, so look for it on each write
        if ($this->container->isSingleton(ResponseCookieCollectionContract::class)) {
            $this->container->getSingleton(ResponseCookieCollectionContract::class)->add($cookie);

            return;
        }

        $this->sendCookie($cookie);
    }

    /**
     * Send a cookie through PHP.
     */
    protected function sendCookie(CookieContract $cookie): void
    {
        setcookie($cookie->getName(), $cookie->getValue(), [
            'expires'  => $cookie->getExpire(),
            'path'     => $cookie->getPath(),
            'domain'   => $cookie->getDomain(),
            'secure'   => $cookie->isSecure(),
            'httponly' => $cookie->isHttpOnly(),
            'samesite' => $cookie->getSameSite()->value,
        ]);
    }
}
