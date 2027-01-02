<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header\Value;

use Override;
use Valkyrja\Http\Message\Enum\SameSite;
use Valkyrja\Http\Message\Header\Value\Component\Component;
use Valkyrja\Http\Message\Header\Value\Component\Contract\ComponentContract;
use Valkyrja\Http\Message\Header\Value\Contract\CookieContract;
use Valkyrja\Support\Time\Time;

use function array_filter;
use function array_map;
use function gmdate;
use function implode;
use function rawurlencode;
use function urlencode;

class Cookie extends Value implements CookieContract
{
    /**
     * @param string $name   The cookie's name
     * @param string $value  [optional] The cookie's value
     * @param string $path   [optional] The path the cookie is available to
     * @param string $domain [optional] The domain the cookie is available to
     */
    public function __construct(
        protected string $name,
        protected string $value = '',
        protected int $expire = 0,
        protected string $path = '/',
        protected string $domain = '',
        protected bool $secure = false,
        protected bool $httpOnly = true,
        protected bool $raw = false,
        protected SameSite $sameSite = SameSite::LAX,
        protected bool $delete = false
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function __toString(): string
    {
        $value  = $this->value;
        $expire = $this->expire;
        $maxAge = $this->getMaxAge();

        if ($this->delete) {
            $expire = Time::get() - 31536001;
            $maxAge = 0;
            $value  = 'delete';
        }

        $arr = [
            // A component with no text drops the equals sign, and the browser then reads the name as the value
            urlencode($this->name) . '=' . rawurlencode($value),
        ];

        if ($expire !== 0) {
            $arr[] = new Component('expires', gmdate('D, d M Y H:i:s \G\M\T', $expire));
        }

        if ($maxAge > 0) {
            $arr[] = new Component('max-age', (string) $maxAge);
        }

        $arr[] = new Component('path', $this->path);
        $arr[] = $this->getDomainComponent();
        $arr[] = $this->getSecureComponent();
        $arr[] = $this->getHttpOnlyComponent();
        $arr[] = new Component('samesite', $this->sameSite->value);

        $arrToString = array_map(static fn (mixed $val): string => (string) $val, $arr);

        $arrFilteredEmptyStrings = array_filter($arrToString);

        return implode('; ', $arrFilteredEmptyStrings);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function delete(): static
    {
        $new = clone $this;

        $new->delete = true;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getMaxAge(): int
    {
        return $this->expire > 0
            ? $this->expire - Time::get()
            : 0;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withName(string $name): static
    {
        $new = clone $this;

        $new->name = $name;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withValue(string $value): static
    {
        $new = clone $this;

        $new->value = $value;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getExpire(): int
    {
        return $this->expire;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withExpire(int $expire): static
    {
        $new = clone $this;

        $new->expire = $expire;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withPath(string $path): static
    {
        $new = clone $this;

        $new->path = $path;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getDomain(): string
    {
        return $this->domain;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withDomain(string $domain): static
    {
        $new = clone $this;

        $new->domain = $domain;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isSecure(): bool
    {
        return $this->secure;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withSecure(bool $secure): static
    {
        $new = clone $this;

        $new->secure = $secure;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isHttpOnly(): bool
    {
        return $this->httpOnly;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withHttpOnly(bool $httpOnly = false): static
    {
        $new = clone $this;

        $new->httpOnly = $httpOnly;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isRaw(): bool
    {
        return $this->raw;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withRaw(bool $raw): static
    {
        $new = clone $this;

        $new->raw = $raw;

        return $new;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getSameSite(): SameSite
    {
        return $this->sameSite;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function withSameSite(SameSite $sameSite): static
    {
        $new = clone $this;

        $new->sameSite = $sameSite;

        return $new;
    }

    /**
     * Get the domain component.
     */
    protected function getDomainComponent(): ComponentContract|string
    {
        return $this->domain !== ''
            ? new Component('domain', $this->domain)
            : '';
    }

    /**
     * Get the secure component.
     */
    protected function getSecureComponent(): ComponentContract|string
    {
        return $this->secure
            ? new Component('secure')
            : '';
    }

    /**
     * Get the httpOnly component.
     */
    protected function getHttpOnlyComponent(): ComponentContract|string
    {
        return $this->httpOnly
            ? new Component('httponly')
            : '';
    }
}
