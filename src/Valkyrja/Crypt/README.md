# Crypt

## Introduction

The Crypt component provides symmetric authenticated encryption and decryption
using PHP's libsodium extension. It supports encrypting plain strings, arrays,
and objects, and includes a null implementation for testing.

The default implementation uses `sodium_crypto_secretbox`, which provides
authenticated encryption with a MAC. `CryptSodiumConfigContract` supplies the
key as a hex string, and `SodiumCrypt` converts the key to raw bytes at run
time. `sodium_memzero` zeroes each key from memory after use.

## The CryptContract

`Valkyrja\Crypt\Manager\Contract\CryptContract` defines the full encryption API:

```php
// Validate
public function isValidEncryptedMessage(string $encrypted): bool;

// Strings
public function encrypt(#[SensitiveParameter] string $message, #[SensitiveParameter] string|null $key = null): string;
public function decrypt(string $encrypted, #[SensitiveParameter] string|null $key = null): string;

// Arrays
public function encryptArray(#[SensitiveParameter] array $array, #[SensitiveParameter] string|null $key = null): string;
public function decryptArray(string $encrypted, #[SensitiveParameter] string|null $key = null): array;

// Objects
public function encryptObject(#[SensitiveParameter] object $object, #[SensitiveParameter] string|null $key = null): string;
public function decryptObject(string $encrypted, #[SensitiveParameter] string|null $key = null): object;
```

PHP keeps a `#[SensitiveParameter]` argument out of a stack trace. When a `$key`
is `null`, `SodiumCrypt` uses the key from `CryptSodiumConfigContract`.

A failure that Crypt detects, such as a missing key or a truncated message,
throws a `Valkyrja\Crypt\Throwable\Contract\CryptThrowable`. A method can also
let through a throwable from PHP or from another component, so catching
`CryptThrowable` does not catch every failure.

`isValidEncryptedMessage()` returns `false` rather than throwing when the
message is invalid.

## Encryption Details

`SodiumCrypt` uses the following process:

1. A random nonce is generated using
   `random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)`.
2. The message is encrypted with
   `sodium_crypto_secretbox($message, $nonce, $key)`.
3. The nonce is prepended to the ciphertext and the result is hex-encoded with
   `bin2hex`.
4. `sodium_memzero()` is called on the plaintext message and key bytes
   immediately after use.

Decryption reverses the process: `sodium_hex2bin` decodes the ciphertext, the
nonce is extracted from the leading bytes, and `sodium_crypto_secretbox_open`
authenticates and decrypts.

Array and object variants serialize the value to JSON before encrypting and
deserialize after decrypting. Each of these cases throws
`CryptSerializationFailureException`:

- JSON cannot represent the value.
- A `JsonSerializable` in the value throws.
- The decrypted message does not hold the expected type.

The exception carries no previous throwable, because the trace of the original
failure holds the plain value. When a `JsonSerializable` throws, the message
names the type of the original throwable.

## Implementations

| Class         | Description                                              |
| :------------ | :------------------------------------------------------- |
| `SodiumCrypt` | Authenticated encryption via libsodium secretbox         |
| `NullCrypt`   | Returns a fixed value and ignores its input, for testing |

Warning: `NullCrypt` does not return the message that it was given. `encrypt()`
returns `'encrypted'`, and `decrypt()` returns `'decrypted'`. The array and
object methods return empty values, and `isValidEncryptedMessage()` always
returns `true`.

The active implementation is resolved from the container as `CryptContract`.
Configure the default through `CryptConfigContract`.

## Configuration

The component reads two config contracts. Your application config class
implements only the contracts for the adapters that it uses. Each adapter
contract prefixes its properties with the adapter name, so one class can
implement several of them at once.

### `CryptConfigContract`

| Property       | Default              | Description                             |
| :------------- | :------------------- | :-------------------------------------- |
| `defaultCrypt` | `SodiumCrypt::class` | Implementation bound to `CryptContract` |

### `CryptSodiumConfigContract`

| Property    | Default        | Description                 |
| :---------- | :------------- | :-------------------------- |
| `sodiumKey` | `Config::$key` | Key that `SodiumCrypt` uses |

The key must be a hex-encoded string of the raw key bytes that libsodium
expects. A key has no safe default value, so `CryptSodiumConfig` has none. When
the application config does not implement the contract, the service provider
gives `CryptSodiumConfig` the application key from `Config::$key`.

An operation that runs with no key throws `CryptMissingKeyException`. An empty
key and an unset key are both no key, so supply the key from the deployment's
own secret store. The adapter does not fall back to another value. A `$key`
argument to an operation replaces the configured key for that operation.

## Service Registration

The Crypt service provider registers the following singletons:

| Contract / Class            | Description                                    |
| :-------------------------- | :--------------------------------------------- |
| `CryptConfigContract`       | Component config                               |
| `CryptSodiumConfigContract` | Sodium adapter config                          |
| `CryptContract`             | Active implementation (default: `SodiumCrypt`) |
| `SodiumCrypt`               | libsodium secretbox implementation             |
| `NullCrypt`                 | Fixed-value implementation for testing         |
