<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Auth\Hasher\Contract;

use SensitiveParameter;

interface PasswordHasherContract
{
    /**
     * Hash a given password.
     *
     * @param non-empty-string $password The password to hash
     *
     * @return non-empty-string
     */
    public function hashPassword(#[SensitiveParameter] string $password): string;

    /**
     * Compare an plain text password with a given hashed password.
     *
     * @param string $password       The plain text password
     * @param string $hashedPassword The hashed password
     */
    public function confirmPassword(#[SensitiveParameter] string $password, string $hashedPassword): bool;
}
