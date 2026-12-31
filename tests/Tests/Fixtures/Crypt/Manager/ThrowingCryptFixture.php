<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Crypt\Manager;

use Override;
use SensitiveParameter;
use Valkyrja\Crypt\Manager\NullCrypt;
use Valkyrja\Crypt\Throwable\Exception\CryptEncryptionFailureException;

/**
 * A crypt that throws on each encrypt operation.
 */
final class ThrowingCryptFixture extends NullCrypt
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function encrypt(#[SensitiveParameter] string $message, #[SensitiveParameter] string|null $key = null): string
    {
        throw new CryptEncryptionFailureException('The crypt failed');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function encryptArray(#[SensitiveParameter] array $array, #[SensitiveParameter] string|null $key = null): string
    {
        throw new CryptEncryptionFailureException('The crypt failed');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function encryptObject(#[SensitiveParameter] object $object, #[SensitiveParameter] string|null $key = null): string
    {
        throw new CryptEncryptionFailureException('The crypt failed');
    }
}
