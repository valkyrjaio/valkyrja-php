# Upgrade Guide

What to change in an application when it moves to the next major version. The
newest version comes first.

## From 26 to 27

### Before You Start

Upgrade the application to the latest version 26 release first. This guide starts
from that release.

### Application

#### Only `start()` sets the default timezone

This change affects code that calls `app()` on an entry class, or that constructs
an application, without `start()`. It also affects an application class of your own
that overrides `bootstrapTimezone()` or `isValidTimezone()`. Every other application
that calls `run()` changes nothing. `app()` and the constructor of the application no longer set PHP's
default timezone, and they no longer throw
`Valkyrja\Application\Throwable\Exception\ApplicationInvalidTimezoneIdException`.

1. Set the timezone in that code:

   ```php
   // Before
   $app = Cli::app($config);

   // After
   Cli::bootstrapTimezone($config->timezone);

   $app = Cli::app($config);
   ```

2. Move an override of `bootstrapTimezone()` or `isValidTimezone()` from the
   application class to the entry class. Each one is now public and static, and
   each one takes the timezone id:

   ```php
   // Before: in a class that extends Valkyrja\Application\Kernel\Valkyrja
   protected function bootstrapTimezone(): void

   // After: in a class that extends Valkyrja\Application\Entry\Cli
   public static function bootstrapTimezone(string $timezone): void
   ```

Warning: an override that stays in the application class never runs. PHP reports it
only when the method has the `#[Override]` attribute.

#### `bootstrapServices()` binds the application and the config in steps of their own

This change affects an entry class that overrides `bootstrapServices()` and does
not call its parent. An override that calls its parent changes nothing.
`Valkyrja\Application\Entry\Abstract\App::bootstrapServices()` now calls
`bindConfig()` and `bindApplication()`, and the HTTP entry classes override both
to bind Http's contracts.

Delete the override. Move a config binding of your own into `bindConfig()`, and an
application binding into `bindApplication()`. Call the parent in each one:

```php
// Before
public static function bootstrapServices(ApplicationContract $app, ContainerContract $container, ConfigContract $config): void
{
    $container->setSingleton(ConfigContract::class, $config);
    $container->setSingleton(AppConfigContract::class, $config);
    $container->setSingleton(ContainerContract::class, $container);
    $container->setSingleton(ApplicationContract::class, $app);

    $app->publishProviderCallbacks();

    static::loadContainerData($container);
}

// After
public static function bindConfig(ConfigContract $config, ContainerContract $container): void
{
    parent::bindConfig($config, $container);

    if ($config instanceof AppConfigContract) {
        $container->setSingleton(AppConfigContract::class, $config);
    }
}
```

### Http

#### The HTTP application classes move to `Valkyrja\Http\Application`

This change affects every application that serves HTTP. Replace each name:

| Version 26                                                       | Version 27                                                            |
| :--------------------------------------------------------------- | :-------------------------------------------------------------------- |
| `Valkyrja\Application\Data\Contract\HttpConfigContract`          | `Valkyrja\Http\Application\Data\Contract\HttpConfigContract`          |
| `Valkyrja\Application\Data\HttpConfig`                           | `Valkyrja\Http\Application\Data\HttpConfig`                           |
| `Valkyrja\Application\Entry\Abstract\WorkerHttp`                 | `Valkyrja\Http\Application\Entry\Abstract\WorkerApp`                  |
| `Valkyrja\Application\Entry\FrankenPhp\FrankenPhpHttp`           | `Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp`            |
| `Valkyrja\Application\Entry\Http`                                | `Valkyrja\Http\Application\Entry\App`                                 |
| `Valkyrja\Application\Entry\OpenSwoole\OpenSwooleHttp`           | `Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp`            |
| `Valkyrja\Application\Entry\RoadRunner\RoadRunnerHttp`           | `Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp`            |
| `Valkyrja\Application\Provider\HttpApplicationComponentProvider` | `Valkyrja\Http\Application\Provider\HttpApplicationComponentProvider` |

```php
// Before
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Entry\Http;

Http::run(new HttpConfig(dir: __DIR__ . '/..'));

// After
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\App;

App::run(new HttpConfig(dir: __DIR__ . '/..'));
```

#### A component provider with HTTP routes implements Http's `ComponentProviderContract`

This change affects each component provider that returns a route provider from
`getHttpProviders()`. The HTTP application reads that method only from a provider
that implements
`Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract`, which
extends `Valkyrja\Application\Provider\Contract\ComponentProviderContract`.

Warning: a provider that keeps the shared contract causes no error. Its HTTP
routes are absent, and each request to one of them gets a 404 response.

Replace the import:

```php
// Before
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

class AppComponentProvider implements ComponentProviderContract

// After
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract;

class AppComponentProvider implements ComponentProviderContract
```

#### The HTTP entry classes build Http's own application

This change affects an application that names the application class, or that
overrides a boot step of an HTTP entry class.

| Class or method                             | Version 27                                                              |
| :------------------------------------------ | :---------------------------------------------------------------------- |
| `getApplication()` of `App` and `WorkerApp` | returns `Valkyrja\Http\Application\Kernel\Contract\ApplicationContract` |
| `getChildApplication()` of `WorkerApp`      | returns `Valkyrja\Http\Application\Kernel\Contract\ApplicationContract` |
| `bootstrapChildContainer()` of `WorkerApp`  | takes `Valkyrja\Http\Application\Kernel\Contract\ApplicationContract`   |

1. In an HTTP entry class, extend or construct
   `Valkyrja\Http\Application\Kernel\Valkyrja` in place of
   `Valkyrja\Application\Kernel\Valkyrja`, and
   `Valkyrja\Http\Application\Kernel\ChildApplication` in place of
   `Valkyrja\Application\Kernel\ChildApplication`.
2. Change the types of an override to the types in the table:

   ```php
   // Before
   public static function getApplication(ContainerContract $container, ConfigContract $config): ApplicationContract
   {
       return new \Valkyrja\Application\Kernel\Valkyrja($container, $config);
   }

   // After
   public static function getApplication(ContainerContract $container, ConfigContract $config): \Valkyrja\Http\Application\Kernel\Contract\ApplicationContract
   {
       return new \Valkyrja\Http\Application\Kernel\Valkyrja($container, $config);
   }
   ```

3. In an override of `bootstrapChildContainer()`, bind the child under both
   contracts:

   ```php
   // Before
   $container->setSingleton(ApplicationContract::class, $app);

   // After
   $container->setSingleton(ApplicationContract::class, $app);
   $container->setSingleton(\Valkyrja\Http\Application\Kernel\Contract\ApplicationContract::class, $app);
   ```

Warning: an override that binds only the shared contract causes no error. Http's
contract then resolves to the parent application, which all requests share.

#### Only an HTTP entry class binds `HttpConfigContract`

This change affects two applications. The HTTP middleware handlers resolve the
contract, so an application that runs them without the binding throws
`ContainerInvalidReferenceException`.

An application whose HTTP entry class extends
`Valkyrja\Application\Entry\Abstract\App` directly extends an entry class of Http
instead. Delete your own `run()`, or type its argument as `HttpConfigContract`:

```php
// Before
class AppHttp extends \Valkyrja\Application\Entry\Abstract\App

// After: or Valkyrja\Http\Application\Entry\Abstract\WorkerApp for a worker
class AppHttp extends \Valkyrja\Http\Application\Entry\App
```

An application that starts through a CLI, queue or gRPC entry class, with a config
that implements `HttpConfigContract`, binds the contract in its entry class when it
resolves the contract:

```php
// Before: Valkyrja\Application\Entry\Abstract\App bound the contract.

// After
class AppCli extends Cli
{
    #[Override]
    public static function bindConfig(ConfigContract $config, ContainerContract $container): void
    {
        parent::bindConfig($config, $container);

        if ($config instanceof HttpConfigContract) {
            $container->setSingleton(HttpConfigContract::class, $config);
        }
    }
}
```

#### `HttpApplicationComponentProvider` no longer registers `http:list`

This change affects a CLI application that lists
`HttpApplicationComponentProvider` to get the `http:list` command. An
application that lists
`Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider`, the
default of `CliConfig`, changes nothing.

Add the provider of the command:

```php
// Before
new CliConfig(providers: [
    new CliApplicationComponentProvider(),
    new HttpApplicationComponentProvider(),
]);

// After
new CliConfig(providers: [
    new CliApplicationComponentProvider(),
    new HttpApplicationComponentProvider(),
    new HttpRoutingCliComponentProvider(),
]);
```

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
