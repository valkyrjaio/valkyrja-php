<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Crypt\Manager;

use ErrorException;
use JsonException;
use Random\RandomException;
use SodiumException;
use stdClass;
use Valkyrja\Crypt\Manager\Contract\CryptContract;
use Valkyrja\Crypt\Manager\SodiumCrypt;
use Valkyrja\Crypt\Throwable\Exception\CryptDecodeFailureException;
use Valkyrja\Crypt\Throwable\Exception\CryptKeyToBytesException;
use Valkyrja\Crypt\Throwable\Exception\CryptMissingKeyException;
use Valkyrja\Crypt\Throwable\Exception\CryptTamperedMessageException;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function bin2hex;
use function ini_set;
use function random_bytes;
use function restore_error_handler;
use function set_error_handler;

use const SODIUM_CRYPTO_SECRETBOX_KEYBYTES;

final class SodiumCryptTest extends TestCase
{
    protected SodiumCrypt $crypt;

    /** @var non-empty-string */
    protected string $key;

    /**
     * @throws RandomException
     */
    protected function setUp(): void
    {
        // Generate a valid 32-byte key in hex format (64 hex characters)
        $this->key   = bin2hex(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        $this->crypt = new SodiumCrypt($this->key);
    }

    public function testInstanceOfContract(): void
    {
        self::assertInstanceOf(CryptContract::class, $this->crypt);
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function testEncryptAndDecrypt(): void
    {
        $message   = 'Test message to encrypt';
        $encrypted = $this->crypt->encrypt($message);

        self::assertNotSame($message, $encrypted);
        self::assertNotEmpty($encrypted);

        $decrypted = $this->crypt->decrypt($encrypted);

        self::assertSame($message, $decrypted);
    }

    /**
     * @throws JsonException
     * @throws RandomException
     * @throws SodiumException
     */
    public function testEncryptArrayAndDecryptArray(): void
    {
        $array     = ['key' => 'value', 'nested' => ['a' => 1]];
        $encrypted = $this->crypt->encryptArray($array);

        self::assertNotEmpty($encrypted);

        $decrypted = $this->crypt->decryptArray($encrypted);

        self::assertSame($array, $decrypted);
    }

    /**
     * @throws JsonException
     * @throws RandomException
     * @throws SodiumException
     */
    public function testEncryptObjectAndDecryptObject(): void
    {
        $object       = new stdClass();
        $object->name = 'Test';
        $object->id   = 123;

        $encrypted = $this->crypt->encryptObject($object);

        self::assertNotEmpty($encrypted);

        $decrypted = $this->crypt->decryptObject($encrypted);

        self::assertInstanceOf(stdClass::class, $decrypted);
        self::assertSame('Test', $decrypted->name);
        self::assertSame(123, $decrypted->id);
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function testIsValidEncryptedMessageWithValidMessage(): void
    {
        $encrypted = $this->crypt->encrypt('test');

        self::assertTrue($this->crypt->isValidEncryptedMessage($encrypted));
    }

    public function testIsValidEncryptedMessageWithInvalidMessage(): void
    {
        self::assertFalse(@$this->crypt->isValidEncryptedMessage('invalid'));
        self::assertFalse(@$this->crypt->isValidEncryptedMessage(''));
    }

    /**
     * @throws SodiumException
     */
    public function testDecryptWithInvalidMessageThrowsException(): void
    {
        $this->expectException(CryptDecodeFailureException::class);

        @$this->crypt->decrypt('invalid-encrypted-message');
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function testEncryptWithCustomKey(): void
    {
        $customKey = bin2hex(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        $message   = 'Test with custom key';

        $encrypted = $this->crypt->encrypt($message, $customKey);

        self::assertNotEmpty($encrypted);

        $decrypted = $this->crypt->decrypt($encrypted, $customKey);

        self::assertSame($message, $decrypted);
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function testInvalidKeyStaysOutOfTheException(): void
    {
        // An application's error handler turns a warning into a throwable that carries the arguments of each call
        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');
        set_error_handler(
            static fn (int $code, string $message): never => throw new ErrorException($message, $code)
        );

        try {
            foreach (['abcdef123', 'not-hex-key!'] as $key) {
                try {
                    $this->crypt->encrypt('message', $key);

                    self::fail('An invalid key must throw');
                } catch (CryptKeyToBytesException $exception) {
                    self::assertStringNotContainsString($key, (string) $exception);
                }
            }
        } finally {
            restore_error_handler();
            ini_set('zend.exception_ignore_args', (string) $ignoreArgs);
        }
    }

    /**
     * @throws SodiumException
     */
    public function testInvalidPlainDecodedThrowsException(): void
    {
        $this->expectException(CryptTamperedMessageException::class);
        $this->expectExceptionMessage('The message was tampered with in transit');

        $crypt = new class('key') extends SodiumCrypt {
            protected function isValidDecodedType(string|false $decoded): bool
            {
                return true;
            }

            protected function isValidDecodedStrLen(string $decoded): bool
            {
                return true;
            }

            protected function sodiumCryptoSecretboxOpen(string $cipherText, string $nonce, string $key): string|false
            {
                return false;
            }

            protected function hex2bin(string $key): string|false
            {
                return 'keyasbytes';
            }
        };

        @$crypt->decrypt('encrypted');
    }

    /**
     * @throws SodiumException
     */
    public function testInvalidKeyThrowsException(): void
    {
        $key = 'test';
        $this->expectException(CryptKeyToBytesException::class);
        $this->expectExceptionMessage('The key could not be converted to bytes');

        $crypt = new class($key) extends SodiumCrypt {
            protected function sodiumCryptoSecretboxOpen(string $cipherText, string $nonce, string $key): string|false
            {
                return 'decrypted';
            }

            protected function hex2bin(string $key): string|false
            {
                return false;
            }
        };

        $crypt->decrypt('encrypted', $key);
    }

    /**
     * @throws SodiumException
     */
    public function testEncryptWithNoKeyThrows(): void
    {
        $this->expectException(CryptMissingKeyException::class);
        $this->expectExceptionMessage('No crypt key is set. Set the application key, or pass a key to the operation.');

        new SodiumCrypt('')->encrypt('message');
    }

    /**
     * @throws SodiumException
     */
    public function testDecryptWithNoKeyThrows(): void
    {
        $this->expectException(CryptMissingKeyException::class);

        new SodiumCrypt('')->decrypt('encrypted');
    }

    /**
     * @throws SodiumException
     */
    public function testAnEmptyKeyArgumentIsNoKey(): void
    {
        $this->expectException(CryptMissingKeyException::class);

        $this->crypt->encrypt('message', '');
    }

    /**
     * @throws RandomException
     * @throws SodiumException
     */
    public function testAKeyArgumentReplacesAMissingConfiguredKey(): void
    {
        $key   = bin2hex(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
        $crypt = new SodiumCrypt('');

        self::assertSame('message', $crypt->decrypt($crypt->encrypt('message', $key), $key));
    }
}
