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

use Closure;
use ErrorException;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\RandomException;
use SodiumException;
use stdClass;
use Valkyrja\Crypt\Manager\Contract\CryptContract;
use Valkyrja\Crypt\Manager\SodiumCrypt;
use Valkyrja\Crypt\Throwable\Contract\CryptThrowable;
use Valkyrja\Crypt\Throwable\Exception\CryptDecodeFailureException;
use Valkyrja\Crypt\Throwable\Exception\CryptKeyToBytesException;
use Valkyrja\Crypt\Throwable\Exception\CryptMissingKeyException;
use Valkyrja\Crypt\Throwable\Exception\CryptSerializationFailureException;
use Valkyrja\Crypt\Throwable\Exception\CryptTamperedMessageException;
use Valkyrja\Crypt\Throwable\Exception\CryptTruncatedMessageException;
use Valkyrja\Tests\Fixtures\Crypt\Manager\ThrowingJsonSerializableFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_column;
use function array_search;
use function array_slice;
use function bin2hex;
use function ini_set;
use function print_r;
use function random_bytes;
use function restore_error_handler;
use function set_error_handler;
use function str_repeat;
use function substr;

use const SODIUM_CRYPTO_SECRETBOX_KEYBYTES;

final class SodiumCryptTest extends TestCase
{
    protected SodiumCrypt $crypt;

    /** @var non-empty-string */
    protected string $key;

    /**
     * @return array<string, array{class-string<CryptThrowable>, string, Closure(SodiumCrypt): mixed}>
     */
    public static function provideFailuresWithAPlainValue(): array
    {
        $key       = str_repeat('ab', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $encrypt   = static fn (string $message): string => (new SodiumCrypt($key))->encrypt($message);
        $missing   = CryptMissingKeyException::class;
        $serialize = CryptSerializationFailureException::class;

        return [
            'message without a key'             => [$missing, '', static fn (SodiumCrypt $crypt): string => $crypt->encrypt('plain-secret')],
            'array without a key'               => [$missing, '', static fn (SodiumCrypt $crypt): string => $crypt->encryptArray(['key' => 'plain-secret'])],
            'object without a key'              => [$missing, '', static fn (SodiumCrypt $crypt): string => $crypt->encryptObject((object) ['key' => 'plain-secret'])],
            'array with invalid UTF-8'          => [$serialize, $key, static fn (SodiumCrypt $crypt): string => $crypt->encryptArray(['key' => "plain-secret\xB1"])],
            'object with invalid UTF-8'         => [$serialize, $key, static fn (SodiumCrypt $crypt): string => $crypt->encryptObject((object) ['key' => "plain-secret\xB1"])],
            'array with a throwing value'       => [$serialize, $key, static fn (SodiumCrypt $crypt): string => $crypt->encryptArray(['key' => new ThrowingJsonSerializableFixture('plain-secret')])],
            'throwing object'                   => [$serialize, $key, static fn (SodiumCrypt $crypt): string => $crypt->encryptObject(new ThrowingJsonSerializableFixture('plain-secret'))],
            'decrypt array from text'           => [$serialize, $key, static fn (SodiumCrypt $crypt): array => $crypt->decryptArray($encrypt('plain-secret'))],
            'decrypt object from text'          => [$serialize, $key, static fn (SodiumCrypt $crypt): object => $crypt->decryptObject($encrypt('plain-secret'))],
            'decrypt array from a JSON string'  => [$serialize, $key, static fn (SodiumCrypt $crypt): array => $crypt->decryptArray($encrypt('"plain-secret"'))],
            'decrypt object from a JSON string' => [$serialize, $key, static fn (SodiumCrypt $crypt): object => $crypt->decryptObject($encrypt('"plain-secret"'))],
        ];
    }

    /**
     * @return array<string, array{string, Closure(SodiumCrypt): mixed}>
     */
    public static function provideSerializationFailures(): array
    {
        return [
            'text that JSON cannot hold'   => ['Malformed UTF-8 characters, possibly incorrectly encoded', static fn (SodiumCrypt $crypt): string => $crypt->encryptArray(['key' => "\xB1"])],
            'decrypt array from a string'  => ['The decrypted message holds another type', static fn (SodiumCrypt $crypt): array => $crypt->decryptArray($crypt->encrypt('"text"'))],
            'decrypt object from a string' => ['The decrypted message holds another type', static fn (SodiumCrypt $crypt): object => $crypt->decryptObject($crypt->encrypt('"text"'))],
        ];
    }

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
    public function testAMessageThatLostItsContentIsNotValid(): void
    {
        // One character of content, which is the last byte of the message and two hex characters
        $truncated = substr($this->crypt->encrypt('a'), 0, -2);

        self::assertFalse($this->crypt->isValidEncryptedMessage($truncated));

        $this->expectException(CryptTruncatedMessageException::class);

        $this->crypt->decrypt($truncated);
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

    /**
     * @param class-string<CryptThrowable> $expected
     * @param Closure(SodiumCrypt): mixed  $call
     */
    #[DataProvider('provideFailuresWithAPlainValue')]
    public function testThePlainValueStaysOutOfTheThrowable(string $expected, string $key, Closure $call): void
    {
        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');

        try {
            $call(new SodiumCrypt($key));

            self::fail('The call must throw');
        } catch (CryptThrowable $exception) {
            $trace = $exception->getTrace();
            // The frames past this test belong to PHPUnit
            $frames = array_slice($trace, 0, (int) array_search(__FUNCTION__, array_column($trace, 'function'), true));

            self::assertInstanceOf($expected, $exception);
            self::assertNull($exception->getPrevious());
            self::assertStringNotContainsString('plain-secret', $exception->getMessage());
            self::assertNotEmpty($frames);
            self::assertStringNotContainsString('plain-secret', print_r($frames, true));
        } finally {
            ini_set('zend.exception_ignore_args', (string) $ignoreArgs);
        }
    }

    /**
     * @param Closure(SodiumCrypt): mixed $call
     */
    #[DataProvider('provideSerializationFailures')]
    public function testASerializationFailureSaysWhatIsWrong(string $message, Closure $call): void
    {
        $this->expectException(CryptSerializationFailureException::class);
        $this->expectExceptionMessage($message);

        $call($this->crypt);
    }

    public function testTheTypeOfASerializerFailureIsNamed(): void
    {
        $this->expectException(CryptSerializationFailureException::class);
        $this->expectExceptionMessage('The value threw LogicException during serialization');

        new SodiumCrypt($this->key)->encryptObject(new ThrowingJsonSerializableFixture('value'));
    }
}
