# Session

## Introduction

The Session component manages user session data with support for PHP's native
session mechanism, cache-backed storage, cookie sessions, JWT sessions, token
sessions, and encrypted variants of each. CSRF token generation and validation
are built in.

## The Session Contract

`Valkyrja\Session\Contract\SessionContract` defines the full session API:

```php
// Lifecycle
public function start(): void;
public function isActive(): bool;
public function clear(): void;
public function destroy(): void;

// Identity
public function getId(): string;
public function setId(string $id): void;
public function setGeneratedId(): void;
public function generateId(): string;
public function getName(): string;
public function setName(string $name): void;

// Data access
public function has(string $id): bool;
public function get(string $id, mixed $default = null): mixed;
public function set(string $id, mixed $value): void;
public function remove(string $id): bool;
public function all(): array;

// CSRF
public function generateCsrfToken(string $id): string;
public function validateCsrfToken(string $id, string $token): void;  // throws on invalid
public function isCsrfTokenValid(string $id, string $token): bool;
```

### CSRF Tokens

`generateCsrfToken()` creates a 128-character hexadecimal token from 64
cryptographically random bytes and stores it in the session under the given ID.
`validateCsrfToken()` compares the stored token against the provided one using
`hash_equals()` for timing-safe comparison and throws `InvalidCsrfToken` on
mismatch. `isCsrfTokenValid()` returns a boolean instead of throwing.

## Implementations

Valkyrja ships with a wide range of session backends to cover both HTTP and CLI
contexts:

### HTTP Sessions

| Class                         | Description                                            |
| :---------------------------- | :----------------------------------------------------- |
| `PhpSession`                  | PHP native `$_SESSION` with configurable cookie params |
| `CookieSession`               | Session data stored in an HTTP cookie                  |
| `EncryptedCookieSession`      | Cookie session with encrypted payload                  |
| `HeaderJwtSession`            | Session stored as a JWT in the `Authorization` header  |
| `EncryptedHeaderJwtSession`   | JWT header session with encrypted payload              |
| `HeaderTokenSession`          | Session stored as a plain token in an HTTP header      |
| `EncryptedHeaderTokenSession` | Token header session with encrypted payload            |

### CLI Sessions

| Class                         | Description                                     |
| :---------------------------- | :---------------------------------------------- |
| `OptionJwtSession`            | Session stored as a JWT in a CLI option         |
| `EncryptedOptionJwtSession`   | JWT CLI session with encrypted payload          |
| `OptionTokenSession`          | Session stored as a plain token in a CLI option |
| `EncryptedOptionTokenSession` | Token CLI session with encrypted payload        |

### Other

| Class          | Description                                |
| :------------- | :----------------------------------------- |
| `CacheSession` | Session data backed by the Cache component |
| `LogSession`   | Logs all session operations                |
| `NullSession`  | No-op session for testing                  |

Warning: `PhpSession` does not work in OpenSwoole and RoadRunner, because a cookie
that PHP itself sends does not reach the visitor there. Use `EncryptedCookieSession`
in these runtimes, or use `CacheSession` and carry its id in the response.

`CookieSession` and `EncryptedCookieSession` send a cookie with `HttpOnly` and
`SameSite=Lax`, which lasts until the browser closes. They add it to the
[response cookie collection](../Http/README.md#setting-cookies), and without a
collection PHP sends it.

The active implementation is resolved from the container as `SessionContract`.
Configure the default through `SessionConfigContract`.

### Replace the Session Id

Replace the session id when a visitor signs in. `PhpSession` and `CacheSession`
move the values to the new id and remove the session under the previous id, so
an id that someone captured before the sign-in stops working:

```php
$session->setGeneratedId();
$session->set('user.id', $user->id);
```

`PhpSession` sends the visitor the new id in the session cookie. Replace the id
before the application sends the response headers, because `PhpSession` throws
`SessionIdFailureException` after that. `CacheSession` sends nothing, so the
application gives the visitor the new id, which `getId()` returns.

`CookieSession` and `EncryptedCookieSession` keep their id, because it is the name
of the cookie. Do not give them another id with `setId()`, because the next
request then does not find the values. The log, null, token, and JWT sessions
store nothing under their id, so a new id moves nothing.

`generateId()` returns a random id and changes nothing. Override it in your own
class to make the ids in another way. PHP itself makes the first id of a
`PhpSession`, and the id after `destroy()` when `session.use_strict_mode` is on,
so call `setGeneratedId()` after `start()` to replace them. Return an id that
nobody can predict, with at least 128 bits. A `CacheSession` can call it in the
constructor, so set what your method needs before you call the parent
constructor.

`setId()` takes an id of your own. When the store already holds a session with
values under that id, `PhpSession` and `CacheSession` open that session and do
not move the current values. `CacheSession` also opens a stored session without
values.

Warning: never pass an id from a request to the `setId()` of a `PhpSession`. PHP
reads the id of the visitor from the session cookie itself. With an id that
someone else chose, that person can open the session of the visitor. A
`CacheSession` takes the id of the visitor from your application, as the next
section shows, so replace that id when the visitor signs in.

### Carry the Id of a `CacheSession`

`CacheSession` uses the id that it gets, and it makes a random one when it gets
none. An empty string counts as none. It never sends the id, because a visitor,
a command, a queue job, and a gRPC call each carry an id a different way. The
application gives the id to the visitor, for example in a cookie or a header,
and passes in the id that the visitor sends back:

```php
$session = new CacheSession($cache, $request->getHeaders()->getHeaderLine('X-Session-Id'));
```

The session opens the entry of any id that it gets. A visitor who guesses the id
of another session opens that session, so use ids that nobody can guess for
commands and jobs too.

Use `setId()` for a session that the container created. It opens the session
that the cache holds under that id, and it drops the current values. Call it
before you store a value:

```php
$session->setId($visitorSessionId);
```

When the cache holds no session under the id, `setId()` moves the current values
to it. A new session gets no entry in the cache until it holds a value.

Warning: an entry stays in the cache until something removes it. With random ids,
each abandoned session leaves one, so set a lifetime. The cache then removes a
session that nobody used for that many seconds, here for one day:

```php
$session = new CacheSession($cache, $visitorSessionId, lifetime: 86400);
```

With a lifetime, each request that opens the session stores it again. A request
that opens it at the moment of a sign-out can therefore bring it back.

The service provider sets no lifetime. Bind `CacheSession` in a service provider
of your application to use one everywhere.

Warning: without the id of the visitor, each request gets a new session, and a
sign-in does not last.

### End the Session

`destroy()` ends the session when a visitor signs out. `PhpSession` and
`CacheSession` also remove the stored session, and `clear()` keeps it with no
values.

With `PhpSession` and `CacheSession`, a value that you store after `destroy()`
never goes under the ended id. `CacheSession` takes a new random id at once, so
send that id to the visitor. An application that uses one fixed id sets it again
with `setId()`.

`PhpSession` is not active after `destroy()`, and it does not store a value until
you call `start()`. It then gives the visitor a new id:

```php
$session->destroy();

if (! $session->isActive()) {
    $session->start();
}

$session->set('notice', 'You are signed out.');
```

To choose the id of a `PhpSession` yourself, call `setId()` after `start()`. PHP
replaces an id that it does not know when `session.use_strict_mode` is on.

Warning: do not call `start()` on an active session after `destroy()`. A cookie,
token, or JWT session then reads the values of the request again, with the user
who signed out.

## Configuration

The component reads five config contracts. Your application config class
implements only the contracts for the adapters that it uses. Each contract
prefixes its properties with the adapter name, so one class can implement
several of them at once.

### `SessionConfigContract`

Every session manager reads these settings.

| Property         | Default             | Description                               |
| :--------------- | :------------------ | :---------------------------------------- |
| `defaultSession` | `PhpSession::class` | Implementation bound to `SessionContract` |
| `sessionId`      | `null`              | The session id                            |
| `sessionName`    | `null`              | The session name                          |

`PhpSession` does not use `sessionId`. PHP gives each visitor an id of their own,
and one configured id would give every visitor the same session.

Warning: a fixed `sessionId` gives every visitor the same `CacheSession`. Leave
it `null` in an application that has visitors, and carry the id of each visitor.

Use one `PhpSession` for each request, as the container does. A second one closes
the session of the first and gives the visitor a new session.

### `SessionPhpConfigContract`

`PhpSession` reads these settings and gives them to
`session_set_cookie_params()`.

| Property            | Default          | Description                              |
| :------------------ | :--------------- | :--------------------------------------- |
| `phpCookiePath`     | `'/'`            | Cookie path                              |
| `phpCookieDomain`   | `null`           | Cookie domain                            |
| `phpCookieLifetime` | `0`              | Cookie lifetime in seconds (0 = session) |
| `phpCookieSecure`   | `false`          | HTTPS only                               |
| `phpCookieHttpOnly` | `false`          | HTTP only (not accessible to JS)         |
| `phpCookieSameSite` | `SameSite::NONE` | SameSite cookie policy                   |

### `SessionJwtConfigContract`

| Property        | Default | Description                       |
| :-------------- | :------ | :-------------------------------- |
| `jwtOptionName` | `null`  | CLI option name for JWT sessions  |
| `jwtHeaderName` | `null`  | HTTP header name for JWT sessions |

### `SessionTokenConfigContract`

| Property          | Default | Description                         |
| :---------------- | :------ | :---------------------------------- |
| `tokenOptionName` | `null`  | CLI option name for token sessions  |
| `tokenHeaderName` | `null`  | HTTP header name for token sessions |

### `SessionLogConfigContract`

| Property           | Default                 | Description                 |
| :----------------- | :---------------------- | :-------------------------- |
| `sessionLogLogger` | `LoggerContract::class` | Logger used by `LogSession` |

The property name starts with the component name, because the log adapter of
each component has a logger setting. One config class can then set a different
logger for each component.

## Service Registration

The Session service provider registers `SessionContract`, the five config
contracts, and all session implementation singletons.
