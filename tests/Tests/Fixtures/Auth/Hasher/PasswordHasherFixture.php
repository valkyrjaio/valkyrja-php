<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Auth\Hasher;

use Override;
use SensitiveParameter;
use Valkyrja\Auth\Hasher\Contract\PasswordHasherContract;

use function password_hash;
use function password_verify;

use const PASSWORD_BCRYPT;

/**
 * A hasher with the lowest bcrypt cost, for a test that hashes many times.
 */
final class PasswordHasherFixture implements PasswordHasherContract
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function hashPassword(#[SensitiveParameter] string $password): string
    {
        /** @var non-empty-string */
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function confirmPassword(#[SensitiveParameter] string $password, string $hashedPassword): bool
    {
        return password_verify($password, $hashedPassword);
    }
}
