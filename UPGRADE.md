# Upgrade Guide

What to change in an application when it moves to the next major version. The
newest version comes first.

## From 26 to 27

### Before You Start

Upgrade the application to the latest version 26 release first. This guide starts
from that release.

### Auth

#### `AuthenticatorContract`, `StoreContract`, and `AuthenticationAttemptContract` declare new methods

| Contract                        | New methods                                                      |
| :------------------------------ | :--------------------------------------------------------------- |
| `AuthenticatorContract`         | `generateOneTimeCode()`                                          |
| `StoreContract`                 | `storeOneTimeCode()`, `addCodeAttempt()`, `consumeOneTimeCode()` |
| `AuthenticationAttemptContract` | `getCode()`                                                      |

This change affects an application that has its own implementation of one of these
contracts. An application that uses only the classes of the framework adds
nothing for this entry.

Add the methods to each implementation. The examples are for an application that
does not use one-time codes. An application that uses them follows
[One-Time Codes](src/Valkyrja/Auth/README.md#one-time-codes), and extends
`Valkyrja\Auth\Authenticator\Abstract\Authenticator` and
`Valkyrja\Auth\Store\Abstract\Store`.

1. In your attempt, return an empty string from `getCode()`:

   ```php
   // Before: the class has no getCode().

   // After
   class AppAttempt implements AuthenticationAttemptContract
   {
       // getRetrieval() and getPassword() do not change.

       public function getCode(): string
       {
           return '';
       }
   }
   ```

2. In your authenticator, add `generateOneTimeCode()`, and reject an attempt that
   has a code. An authenticator that ignores the code accepts a wrong code with a
   correct password.

   ```php
   // Before: the class has no generateOneTimeCode(), and authenticate() reads only the password.

   // After
   class AppAuthenticator implements AuthenticatorContract
   {
       public function authenticate(AuthenticationAttemptContract $attempt): UserContract
       {
           if ($attempt->getCode() !== '') {
               throw new AuthInvalidAuthenticationException('The user does not support a one-time code');
           }

           // The check of the password does not change.
       }

       public function generateOneTimeCode(GenerateOneTimeCodeAttemptContract $attempt): string
       {
           throw new AuthUnsupportedOneTimeCodeUserException('The user does not support a one-time code');
       }
   }
   ```

3. In your store, add the three code operations:

   ```php
   // Before: the class has no code operations.

   // After
   class AppStore implements StoreContract
   {
       public function storeOneTimeCode(OneTimeCodeAttemptUserContract $user, string $hashedCode, int $expiration): void
       {
           throw new AuthUnsupportedOneTimeCodeUserException('The store does not support a one-time code');
       }

       public function addCodeAttempt(OneTimeCodeAttemptUserContract $user): bool
       {
           return false;
       }

       public function consumeOneTimeCode(OneTimeCodeAttemptUserContract $user): bool
       {
           return false;
       }
   }
   ```

#### `authenticate()` throws `AuthMissingPasswordOrCodeException` for an empty password

An attempt with an empty password and no one-time code threw
`AuthInvalidAuthenticationException`. It now throws
`AuthMissingPasswordOrCodeException`, which does not extend the previous
exception. The authenticator throws it before it reads the store.

This change affects an application that can pass an empty password to
`authenticate()`, and that catches `AuthInvalidAuthenticationException`.

Catch both exceptions, or check the password before the call:

```php
// Before
try {
    $user = $authenticator->authenticate($attempt);
} catch (AuthInvalidAuthenticationException) {
    // Show the login error.
}

// After
try {
    $user = $authenticator->authenticate($attempt);
} catch (AuthInvalidAuthenticationException|AuthMissingPasswordOrCodeException) {
    // Show the login error.
}
```

#### `InMemoryStore::retrieve()` returns a copy of the user

`InMemoryStore::retrieve()` returned the stored object. It now returns a new
entity that holds the storable values of the stored user.

This change affects an application that uses `InMemoryStore`, and that does one of
these:

- It changes a retrieved user and does not call `update()`.
- It expects a change made through one user object to show in another.
- It reads a field of `getUnStorableFields()` or `getRelationshipProperties()`
  from a retrieved user. The copy holds the default value of that field.

It also affects an application that has its own in-memory store.

1. Call `update()` after each change to a user:

   ```php
   // Before
   $user = $store->retrieve(new RetrievalById($id), User::class);
   $user->updateProperties([UserField::RESET_TOKEN => $token]);

   // After
   $user = $store->retrieve(new RetrievalById($id), User::class);
   $user->updateProperties([UserField::RESET_TOKEN => $token]);
   $store->update($user);
   ```

2. Read the user from the store again to see a change that other code made. The
   authenticator keeps the user that it read first, so `getAuthenticated()` and
   `getImpersonated()` can return an earlier copy.

   ```php
   // Before
   $user = $authenticator->getAuthenticated();

   // After
   $id   = $authenticator->getAuthenticatedUsers()->getCurrent();
   $user = $store->retrieve(new RetrievalById($id), User::class);
   ```

3. In your own in-memory store, return a new entity from `retrieve()`. In
   `update()`, write only the values of `asStorableChangedArray()`.

   Warning: do not return a `clone`. A `clone` keeps the original values of the
   stored entity, so it reports each value that the store wrote before as a change.
   An `update()` with that `clone` can restore a used one-time code.

   ```php
   // Before
   public function retrieve(RetrievalContract $retrieval, string $user): UserContract
   {
       return $this->findUser($retrieval, $user);
   }

   // After
   public function retrieve(RetrievalContract $retrieval, string $user): UserContract
   {
       $storedUser = $this->findUser($retrieval, $user);

       return $storedUser::fromArray($storedUser->asStorableArray());
   }
   ```

### Server Handlers

#### `ServiceHandlerContract` and `JobHandlerContract` have new method names

| Contract                 | Version 26         | Version 27    |
| :----------------------- | :----------------- | :------------ |
| `ServiceHandlerContract` | `sending()`        | `send()`      |
| `JobHandlerContract`     | `settlingResult()` | `settle()`    |
| `JobHandlerContract`     | `resultSettled()`  | `terminate()` |

This change affects an application that has its own implementation of one of these
contracts, that extends `ServiceHandler` or `JobHandler` and overrides one of these
methods, or that calls one of them. The middleware contracts and the stage handler
contracts keep the names `settlingResult()` and `resultSettled()`.

Rename each method and each call:

```php
// Before
$result = $handler->settlingResult($job, $handler->handle($job));
// The entry settles $result with the processor here.
$handler->resultSettled($job, $result);

// After
$result = $handler->settle($job, $handler->handle($job));
// The entry still settles $result with the processor here.
$handler->terminate($job, $result);
```

### Broadcast

#### A Pusher message holds the text and the data

`PusherBroadcaster` sent the text of a message that has no data. For a message with
data, it sent the data as JSON text, and the listener never received the message
text. It now sends one object for every message:

```json
{ "message": "A new order was placed.", "data": { "order_id": 42 } }
```

`data` is an object in every payload, and it is `{}` when the message has no data.

This change affects each listener of an application that uses `PusherBroadcaster` or
`CryptPusherBroadcaster`. Deploy the listeners together with the upgrade, because a
listener for one form cannot read the other.

Read the parts from the object, and remove the `JSON.parse()` call:

```js
// Before
channel.bind('order.placed', (text) => {
    const data = JSON.parse(text);

    showOrder(data.order_id);
});

// After
channel.bind('order.placed', (payload) => {
    showOrder(payload.data.order_id);
});
```

A listener for a message with no data reads the text from `message`:

```js
// Before
channel.bind('shop.closed', (text) => showNotice(text));

// After
channel.bind('shop.closed', (payload) => showNotice(payload.message));
```

A listener for `CryptPusherBroadcaster` still decrypts the text that it receives. The
decrypted text is now the JSON of the object above, so parse it for every message.

This change also affects a class that extends one of the two broadcasters. Override
`getPayload()`, which returns the JSON text to send, in place of `getMessageText()`
and `prepareMessage()`, which no longer exist.

Warning: PHP reports no error for an old override that has no `#[Override]`
attribute. The override never runs, and the message goes out without its change.

`send()` now throws a `JsonException` for a text that is not valid UTF-8, as it did
already for such data. Before, `PusherBroadcaster` threw a `PusherException` for such
a text, and `CryptPusherBroadcaster` sent it. Both ignored the text when the message
had data.

### Filesystem

#### `S3FlysystemFilesystem` needs permission to read

`write()`, `update()`, their stream forms, `rename()`, `copy()`, and the three
visibility setters now ask S3 for the path first. S3 refuses that request when the
credentials allow only a write, and the method then throws.

Allow the credentials to read the files and to list the bucket. S3 needs the second
permission to say that a file is missing. To write with no such permission, call
`put()` or `putStream()`, which do not ask.

`metadata()` now sends S3 one request for each value. The credentials must allow a
read of the file and of its access control list.

#### `write()` keeps an existing file, and `update()` does not create one

`FilesystemContract::write()` and `writeStream()` replaced a file that existed.
They now return `false` and keep the file. `update()` and `updateStream()` created
a file that did not exist. They now return `false` and create nothing.

This change affects an application that calls `write()` for a path that can hold a
file, or `update()` for a path that can hold none. It affects
`InMemoryFilesystem`, `LocalFlysystemFilesystem`, and `S3FlysystemFilesystem`.

Warning: `false` is the only sign that nothing was written, so a call that ignores
the result loses the new contents with no error.

Call `put()` or `putStream()` to write a file whether or not it exists:

```php
// Before
$filesystem->write('report.txt', $contents);

// After
$filesystem->put('report.txt', $contents);
```

This change also affects an application that has its own filesystem class:

- `put()`, `putStream()`, `update()`, and `updateStream()` no longer call `write()`
  or `writeStream()`. A class that extends a filesystem of the framework, and that
  overrides `write()` to see each write, overrides the other methods too.
- Your own `FilesystemContract` implementation follows the new rules for `write()`
  and `update()`.

#### `InMemoryFilesystem` throws for a question about a missing file

`metadata()`, `mimetype()`, `size()`, `timestamp()`, and `visibility()` returned a
default value, such as `0`, for a path that holds no file. They now throw
`FilesystemUnableToRetrieveMetadataException`.

This change affects an application, or its tests, that uses `InMemoryFilesystem`
and reads one of these for a path that can hold no file. The Flysystem
implementations threw already for each one except `metadata()`.

Check the path first:

```php
// Before
$size = $filesystem->size('report.txt');

// After
$size = $filesystem->exists('report.txt')
    ? $filesystem->size('report.txt')
    : 0;
```

#### `InMemoryFilesystem` moves the contents of a directory

`rename()` of a directory moved only the entry that `createDir()` made, and it left
the files at the old path. It now moves everything under the directory.

`rename()` also returns `false` in three more cases, for a file and for a directory:

- The new path is inside the old one, such as `a` to `a/b`.
- Files exist under the new path, such as `a.txt` to `x` when `x/b.txt` exists.
- The new path is empty or `/`.

This change affects an application, or its tests, that uses `InMemoryFilesystem` and
calls `rename()`. Remove the code that moves each file of a directory:

```php
// Before
$filesystem->rename('reports', 'archive');
$filesystem->rename('reports/may.txt', 'archive/may.txt');

// After
$filesystem->rename('reports', 'archive');
```

Warning: code that moves the files first now gets `false` for the directory, because
the new path holds files already. There is no other sign of it.

#### The Flysystem implementations report a missing file

`rename()`, `copy()`, `setVisibility()`, `setVisibilityPublic()`, and
`setVisibilityPrivate()` threw a Flysystem exception for a missing path. They now
return `false`, and on S3 `rename()` and the setters also return it for a
directory. `metadata()` returned an empty array for every path. It now returns the
`mimetype`, the `size`, and the `visibility`, and it throws a Flysystem exception
for a path that holds no file, or for a request that fails.

This change affects an application that uses `LocalFlysystemFilesystem` or
`S3FlysystemFilesystem`, and that calls one of these methods.

Warning: for the first five methods, a missing path stopped the caller with an
exception before. A caller that ignores the result now continues with no error.

Check the result, and keep the `catch` for the other failures, such as a disk
error:

```php
// Before
try {
    $filesystem->rename('report.txt', 'archive/report.txt');
} catch (UnableToMoveFile) {
    // Handle a missing file, or another failure.
}

// After
try {
    if (! $filesystem->rename('report.txt', 'archive/report.txt')) {
        // Handle a missing file.
    }
} catch (UnableToMoveFile) {
    // Handle another failure.
}
```
