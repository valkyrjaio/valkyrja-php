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

   // After: App is Valkyrja\Cli\Application\Entry\App
   App::bootstrapTimezone($config->timezone);

   $app = App::app($config);
   ```

2. Move an override of `bootstrapTimezone()` or `isValidTimezone()` from the
   application class to the entry class. Each one is now public and static, and
   each one takes the timezone id:

   ```php
   // Before: in a class that extends Valkyrja\Application\Kernel\Valkyrja
   protected function bootstrapTimezone(): void

   // After: in a class that extends Valkyrja\Cli\Application\Entry\App
   public static function bootstrapTimezone(string $timezone): void
   ```

Warning: an override that stays in the application class never runs. PHP reports it
only when the method has the `#[Override]` attribute.

#### `bootstrapServices()` binds the application and the config in steps of their own

This change affects an entry class that overrides `bootstrapServices()` and does
not call its parent. An override that calls its parent changes nothing.
`Valkyrja\Application\Entry\Abstract\App::bootstrapServices()` now calls
`bindConfig()` and `bindApplication()`. The entry classes of each protocol override
both to bind the contracts of that protocol.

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

#### A component provider registers the components it depends on

This change affects an application that replaces a binding of the framework with a
service provider of its own, and that registers it before one of the component
providers below. A component provider of your own can also name one of them.

These component providers now name the components they depend on, and each of those
registers first:

| Component provider              | Registers first                              |
| ------------------------------- | -------------------------------------------- |
| `ApiComponentProvider`          | the HTTP messages                            |
| `AuthComponentProvider`         | Session, then Orm                            |
| `CliRoutingComponentProvider`   | Type, the CLI interaction and middleware     |
| `CliServerComponentProvider`    | the CLI interaction, middleware and routing  |
| `GrpcRoutingComponentProvider`  | the gRPC middleware                          |
| `GrpcServerComponentProvider`   | the gRPC middleware and routing              |
| `HttpClientComponentProvider`   | the HTTP messages                            |
| `HttpRoutingComponentProvider`  | Type, the HTTP messages, the HTTP middleware |
| `HttpServerComponentProvider`   | the HTTP middleware and routing              |
| `QueueRoutingComponentProvider` | the Queue middleware                         |
| `QueueServerComponentProvider`  | the Queue middleware and routing             |
| `ViewComponentProvider`         | the HTTP messages                            |

The last registration of a binding wins, so the binding of the framework now replaces
yours without an error. List your component provider after every component provider
that names the component:

```php
// Before: AppComponentProvider replaces SessionContract
new HttpConfig(providers: [
    new HttpApplicationComponentProvider(),
    new SessionComponentProvider(),
    new AppComponentProvider(),
    new AuthComponentProvider(),
]);

// After
new HttpConfig(providers: [
    new HttpApplicationComponentProvider(),
    new AuthComponentProvider(),
    new AppComponentProvider(),
]);
```

A callback in the `callbacks` of the config runs before all component providers. Move a
service provider that a callback passes to `$container->register()` into your component
provider. A binding that a callback makes with `setSingleton()` or `bindSingleton()`
does not change.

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
`Valkyrja\Application\Entry\Abstract\App` directly extends the base of the HTTP
entry classes instead, and keeps its own `run()`:

```php
// Before
class AppHttp extends \Valkyrja\Application\Entry\Abstract\App

// After: or Valkyrja\Http\Application\Entry\Abstract\WorkerApp for a worker
class AppHttp extends \Valkyrja\Http\Application\Entry\Abstract\App
```

An application that starts through a CLI, queue or gRPC entry class, with a config
that implements `HttpConfigContract`, binds the contract in its entry class when it
resolves the contract:

```php
// Before: Valkyrja\Application\Entry\Abstract\App bound the contract.

// After
class AppCli extends \Valkyrja\Cli\Application\Entry\App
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

#### The response cache stores less, and its key holds more

This change affects an application that lists
`Valkyrja\Http\Server\Middleware\CacheResponseMiddleware`, and an application that
extends it. Two queries, two hosts, or two `POST` requests shared one entry, and the
response to one visitor went to every other one.

1. Delete every file in the directory of the response cache, because the key of an entry
   has changed.
2. Move each override of these methods, which no longer exist:

   | Version 26                                       | Version 27                                                                                    |
   | :----------------------------------------------- | :-------------------------------------------------------------------------------------------- |
   | `shouldNotCache()`                               | `isCacheableRequest()` or `isCacheableResponse()`, which return `true` for what may be stored |
   | `isValidCachedResponse()`                        | `isCacheableResponse()`, which also decides for a stored entry                                |
   | `getHashedPath()` and `getCachePathForRequest()` | `getCacheKey()`, which returns the text that the middleware hashes                            |

   ```php
   // Before
   protected function shouldNotCache(ServerRequestContract $request, ResponseContract $response): bool
   {
       return $request->getUri()->getPath() === '/account'
           || parent::shouldNotCache($request, $response);
   }

   // After
   protected function isCacheableRequest(ServerRequestContract $request): bool
   {
       return $request->getUri()->getPath() !== '/account'
           && parent::isCacheableRequest($request);
   }
   ```

3. Override `isCacheableRequest()` where every visitor has a cookie. The cache no longer
   stores the response to a request with a cookie or with an `Authorization` header, and
   it uses only `GET` and `HEAD`.
4. Override `isCacheableResponse()` and `getCacheKey()` where the responses have a `Vary`
   header. The cache no longer stores one.
5. Expect a 4xx, a 206, a 304, and a response with `no-store`, `no-cache` or `private` in
   `Cache-Control` from the handler each time.
6. List `CacheResponseMiddleware` also after each `RequestReceived` middleware that
   changes the host, the scheme or the query, such as one that reads the host from a
   proxy.

Warning: an override of a removed method never runs. PHP reports it only when the method
has the `#[Override]` attribute.

#### The request handler adds the cookies of the response cookie collection

This change affects an application that has its own request handler, or that
overrides `handle()` or `run()` of `RequestHandler`. It also affects an entry class
that calls `handle()` itself.

`handle()` sets a new response cookie collection on the container before the
`RequestReceived` stage. `run()` adds its cookies to the response after the
`SendingResponse` stage. Do the same in your own code:

```php
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Collection\ResponseCookieCollection;
use Valkyrja\Http\Server\Support\CollectedCookies;

// In handle(), before the first stage
$container->setSingleton(ResponseCookieCollectionContract::class, new ResponseCookieCollection());

// After the SendingResponse stage, and before the response is sent
$response = CollectedCookies::addTo($container, $response);
```

`run()` also calls `terminate()` now when the `SendingResponse` stage or the delivery
throws, and the throwable then leaves `run()`. A `ResponseSent` middleware therefore
runs for a response that the client did not get. Add the collected cookies to that
response too. Otherwise the response cache can store a page of one visitor.

#### The 413, 418, 422 and 510 status codes have their current names

This change affects an application that uses one of these cases of
`Valkyrja\Http\Message\Enum\StatusCode` or `Valkyrja\Http\Message\Enum\StatusText`.
It also affects an application, a client or a test that compares the reason phrase.

| Code | Version 26               | Version 27              | Source of the current name |
| :--- | :----------------------- | :---------------------- | :------------------------- |
| 413  | `PAYLOAD_TOO_LARGE`      | `CONTENT_TOO_LARGE`     | RFC 9110, section 15.5.14  |
| 418  | `I_AM_A_TEAPOT`          | `IM_A_TEAPOT`           | RFC 2324, section 2.3.2    |
| 422  | `UNPROCESSABLE_ENTITY`   | `UNPROCESSABLE_CONTENT` | RFC 9110, section 15.5.21  |
| 510  | `NOT_EXTENDED_OBSOLETED` | `NOT_EXTENDED`          | RFC 2774, section 7        |

The reason phrases of 413, 418 and 422 change too:

| Code | Version 26             | Version 27              |
| :--- | :--------------------- | :---------------------- |
| 413  | `Payload Too Large`    | `Content Too Large`     |
| 418  | `I Am A Teapot`        | `I'm a teapot`          |
| 422  | `Unprocessable Entity` | `Unprocessable Content` |

The version 26 names of 413 and 422 come from RFC 7231, section 6.5.11, and from
RFC 4918, section 11.2. RFC 9110 gives these codes the current names. RFC 9110 lists 418
as unused, so its name is the phrase of RFC 2324. In the IANA registry, "OBSOLETED" is a
remark on 510 and not a part of its name. The numbers do not change.

1. Replace each name.
2. Replace a phrase that your code compares. Compare the number instead where you can.

```php
// Before
return new JsonResponse([], StatusCode::UNPROCESSABLE_ENTITY);

// After
return new JsonResponse([], StatusCode::UNPROCESSABLE_CONTENT);
```

#### `JsonServerRequest` throws one exception for a body that it cannot parse

This change affects an application that builds a `JsonServerRequest`, for example with
`RequestFactory::jsonFromGlobals()`. The constructor now throws
`Valkyrja\Http\Message\Request\Throwable\Exception\HttpRequestInvalidJsonBodyException`:

| Body                                                    | Version 26                                 |
| :------------------------------------------------------ | :----------------------------------------- |
| Not valid JSON                                          | Throws `JsonException`                     |
| `null`, a string, a boolean, or a number other than `0` | Throws `ArrayInvalidEncodedArrayException` |
| `0`                                                     | Gives an empty collection                  |
| JSON that nests more than 512 levels                    | Throws `JsonException`                     |

The entry classes of Http answer with the status code 400 when they get the new exception
while they build the request. They did not answer 400 for the two exceptions of version 26.

1. Remove a catch of these two exceptions in an entry class that only answers 400.
2. Replace every other catch of these two exceptions around code that builds the request:

   ```php
   // Before
   try {
       $request = RequestFactory::jsonFromGlobals();
   } catch (JsonException|ArrayInvalidEncodedArrayException $exception) {
       // Answer with the status code 400
   }

   // After
   try {
       $request = RequestFactory::jsonFromGlobals();
   } catch (HttpRequestInvalidJsonBodyException $exception) {
       // Answer with the status code 400
   }
   ```

#### A stream that is opened to write only does not read

This change affects code that opens a `Stream` with `Mode::WRITE`,
`Mode::WRITE_END`, `Mode::CREATE_WRITE` or `Mode::WRITE_CREATE`. A stream in
memory could still read in the first two modes. `read()` and `getContents()` now
throw `HttpStreamUnreadableStreamException`, and the stream as a string is empty.
Such a stream also serializes without its content.

Warning: a response with such a body sends its headers, and then throws. Open a
body with the default mode, which reads and writes:

```php
// Before
$body = new Stream(mode: Mode::WRITE);

// After
$body = new Stream();
```

#### A request struct refuses a repeated name, unless the field declares a list

This change affects an application with a struct that uses `QueryRequestStruct` or
`ParsedBodyRequestStruct`, if a client can repeat a name, such as `id=1&id=2`. The
struct gave the first value and dropped the others. `getDataFromRequest()` now throws
`HttpStructRepeatedFieldException`, and the client gets the status code 400.

1. Return the name of each field that holds a list from `getListFields()`. The data
   then holds a list for it, also for one value:

   ```php
   protected static function getListFields(): array
   {
       return [self::id->name];
   }
   ```

   A field such as `tags[]` needs a string-backed enum. Return the value of the case
   there, such as `self::tags->value`.

2. In `getValidationRules()`, read such a field with `getValues()`, and give rules for
   each value.
3. Override `validateOneValue()` in a struct that must accept a repeated name for a
   field of one value. The field then takes the first value.

In a `multipart/form-data` form, this change affects only a name with brackets, such as
`tags[]`. PHP keeps only the last value of any other repeated name there, before the
struct reads it.

#### The route stages of the middleware move to `Valkyrja\Http\Routing\Middleware`

This change affects an application that has middleware for `RouteMatched`,
`RouteNotMatched` or `RouteDispatched`, or that names a handler of one of these
stages. It also affects an application that overrides one of their publishers, and
every application with a generated cache.

1. Replace each name:

   | Version 26                                                                 | Version 27                                                                         |
   | :------------------------------------------------------------------------- | :--------------------------------------------------------------------------------- |
   | `Valkyrja\Http\Middleware\Contract\RouteMatchedMiddlewareContract`         | `Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract`         |
   | `Valkyrja\Http\Middleware\Handler\Contract\RouteMatchedHandlerContract`    | `Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract`    |
   | `Valkyrja\Http\Middleware\Handler\RouteMatchedHandler`                     | `Valkyrja\Http\Routing\Middleware\Handler\RouteMatchedHandler`                     |
   | `Valkyrja\Http\Middleware\Contract\RouteNotMatchedMiddlewareContract`      | `Valkyrja\Http\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract`      |
   | `Valkyrja\Http\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` | `Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` |
   | `Valkyrja\Http\Middleware\Handler\RouteNotMatchedHandler`                  | `Valkyrja\Http\Routing\Middleware\Handler\RouteNotMatchedHandler`                  |
   | `Valkyrja\Http\Middleware\Contract\RouteDispatchedMiddlewareContract`      | `Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract`      |
   | `Valkyrja\Http\Middleware\Handler\Contract\RouteDispatchedHandlerContract` | `Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract` |
   | `Valkyrja\Http\Middleware\Handler\RouteDispatchedHandler`                  | `Valkyrja\Http\Routing\Middleware\Handler\RouteDispatchedHandler`                  |

   ```php
   // Before
   use Valkyrja\Http\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Http\Middleware\Handler\Contract\RouteMatchedHandlerContract;

   // After
   use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
   ```

2. Move an override of `publishRouteMatchedHandler()`, `publishRouteNotMatchedHandler()`
   or `publishRouteDispatchedHandler()` from a subclass of `HttpMiddlewareServiceProvider`
   to a subclass of `HttpRoutingServiceProvider`. Move its entry in `publishers()` with it.

   Warning: an override without `#[Override]` that stays in the old subclass gives no
   error. The application uses the framework's own handler when
   `HttpRoutingServiceProvider` registers after that subclass.

3. Generate the cache again. The generated container data names the handler contracts
   and the provider that publishes them.

### Cli

#### The CLI application classes move to `Valkyrja\Cli\Application`

This change affects every application that runs commands.

1. Replace each name:

   | Version 26                                                      | Version 27                                                          |
   | :-------------------------------------------------------------- | :------------------------------------------------------------------ |
   | `Valkyrja\Application\Data\CliConfig`                           | `Valkyrja\Cli\Application\Data\CliConfig`                           |
   | `Valkyrja\Application\Data\Contract\CliConfigContract`          | `Valkyrja\Cli\Application\Data\Contract\CliConfigContract`          |
   | `Valkyrja\Application\Entry\Cli`                                | `Valkyrja\Cli\Application\Entry\App`                                |
   | `Valkyrja\Application\Provider\CliApplicationComponentProvider` | `Valkyrja\Cli\Application\Provider\CliApplicationComponentProvider` |

   ```php
   // Before
   use Valkyrja\Application\Data\CliConfig;
   use Valkyrja\Application\Entry\Cli;

   Cli::run(new CliConfig(dir: __DIR__ . '/..'));

   // After
   use Valkyrja\Cli\Application\Data\CliConfig;
   use Valkyrja\Cli\Application\Entry\App;

   App::run(new CliConfig(dir: __DIR__ . '/..'));
   ```

2. List `CliWithHttpApplicationComponentProvider` in the `providers` of the CLI config
   when a command resolves an HTTP service, such as `ResponseFactoryContract` or
   `UrlContract`. The default of `CliConfig` is now `CliApplicationComponentProvider`,
   which registers no HTTP component. The command throws
   `ContainerInvalidReferenceException` without one:

   ```php
   // Before
   new CliConfig();

   // After: Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider
   new CliConfig(providers: [
       new CliWithHttpApplicationComponentProvider(),
   ]);
   ```

#### A component provider with CLI commands implements Cli's `ComponentProviderContract`

This change affects each component provider that returns a route provider from
`getCliProviders()`. The CLI application reads that method only from a provider that
implements `Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract`,
which extends `Valkyrja\Application\Provider\Contract\ComponentProviderContract`.

Warning: a provider that keeps the shared contract causes no error. Its commands are
absent from `list`, and the CLI reports each one as not found.

Replace the import:

```php
// Before
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

class AppCliComponentProvider implements ComponentProviderContract

// After
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract;

class AppCliComponentProvider implements ComponentProviderContract
```

A provider with CLI commands and HTTP routes implements the contract of each
protocol:

```php
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract as CliComponentProviderContract;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract as HttpComponentProviderContract;

class AppComponentProvider implements CliComponentProviderContract, HttpComponentProviderContract
```

#### The CLI entry class builds Cli's own application

This change affects an application that overrides `getApplication()` of the CLI entry
class, or whose CLI entry class extends `Valkyrja\Application\Entry\Abstract\App`
directly.

1. Extend `Valkyrja\Cli\Application\Entry\App` in place of
   `Valkyrja\Application\Entry\Abstract\App`. Only the CLI entry class binds
   `CliConfigContract` and Cli's `ApplicationContract`. The CLI services resolve both,
   and throw `ContainerInvalidReferenceException` without them. The class now inherits
   `run(CliConfigContract $config): void`, so a `run()` of its own must accept every
   `CliConfigContract`:

   ```php
   // Before
   class AppCli extends \Valkyrja\Application\Entry\Abstract\App

   // After
   class AppCli extends \Valkyrja\Cli\Application\Entry\App
   ```

2. In an override of `getApplication()`, return Cli's contract, and extend or
   construct `Valkyrja\Cli\Application\Kernel\Valkyrja`:

   ```php
   // Before
   public static function getApplication(ContainerContract $container, ConfigContract $config): ApplicationContract
   {
       return new \Valkyrja\Application\Kernel\Valkyrja($container, $config);
   }

   // After
   public static function getApplication(ContainerContract $container, ConfigContract $config): \Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract
   {
       return new \Valkyrja\Cli\Application\Kernel\Valkyrja($container, $config);
   }
   ```

3. In an override of `bindApplication()` or `bindConfig()`, call the parent. The
   parent binds Cli's contracts.

#### `http:list` needs its component provider in the config

This change affects a CLI application that uses the `http:list` command. The default
`providers` of `CliConfig` no longer register it, and neither does
`HttpApplicationComponentProvider`.

Warning: the application gets no error at boot. The command is absent.

An application that keeps the default `providers` lists
`CliWithHttpApplicationComponentProvider`:

```php
// Before
new CliConfig();

// After: Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider
new CliConfig(providers: [
    new CliWithHttpApplicationComponentProvider(),
]);
```

An application that lists `HttpApplicationComponentProvider` adds
`Valkyrja\Http\Routing\Provider\HttpRoutingCliComponentProvider`:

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

#### The built-in commands are in the component provider of `Cli\Server`

This change affects an application that names `CliRoutingCliRouteProvider`, or that lists
`CliRoutingComponentProvider` and registers the CLI server services itself. An application
that lists `CliApplicationComponentProvider` or `CliServerComponentProvider` keeps the
commands.

Warning: an application without `CliServerComponentProvider` gets no error for this. The
commands `help`, `list`, `list:bash` and `version` are absent.

1. Replace the name of the route provider:

   ```php
   // Before
   use Valkyrja\Cli\Routing\Provider\CliRoutingCliRouteProvider;

   // After
   use Valkyrja\Cli\Server\Provider\CliServerCliRouteProvider;
   ```

2. List `CliServerComponentProvider` before the component provider that registers your
   server services. The last registration of a binding wins, so yours stay in place:

   ```php
   // Before: AppCliServerComponentProvider returns the service provider of the server
   new CliConfig(providers: [
       new CliInteractionComponentProvider(),
       new CliMiddlewareComponentProvider(),
       new CliRoutingComponentProvider(),
       new AppCliServerComponentProvider(),
   ]);

   // After
   new CliConfig(providers: [
       new CliServerComponentProvider(),
       new AppCliServerComponentProvider(),
   ]);
   ```

#### `version --short` has no short name

This change affects an application that calls `version -s` for the version number, and
that does one of these two things:

- It gives `--silent` another short name with `CliSilentInteractionConfigContract`.
- It leaves `CheckGlobalInteractionOptionsMiddleware` out of `inputReceivedMiddleware`.

In every other application `-s` already meant `--silent`, and `version -s` prints nothing
in both versions.

Warning: `version -s` gives no error in an affected application. It prints the full
header instead of the version number.

Call the option by its name:

```bash
# Before
app/bin/cli version -s

# After
app/bin/cli version --short
```

#### The route stages of the middleware move to `Valkyrja\Cli\Routing\Middleware`

This change affects an application that has middleware for `RouteMatched`,
`RouteNotMatched` or `RouteDispatched`, or that names a handler of one of these
stages. It also affects an application that overrides one of their publishers, and
every application with a generated cache.

1. Replace each name:

   | Version 26                                                                | Version 27                                                                        |
   | :------------------------------------------------------------------------ | :-------------------------------------------------------------------------------- |
   | `Valkyrja\Cli\Middleware\Contract\RouteMatchedMiddlewareContract`         | `Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract`         |
   | `Valkyrja\Cli\Middleware\Handler\Contract\RouteMatchedHandlerContract`    | `Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract`    |
   | `Valkyrja\Cli\Middleware\Handler\RouteMatchedHandler`                     | `Valkyrja\Cli\Routing\Middleware\Handler\RouteMatchedHandler`                     |
   | `Valkyrja\Cli\Middleware\Contract\RouteNotMatchedMiddlewareContract`      | `Valkyrja\Cli\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract`      |
   | `Valkyrja\Cli\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` | `Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` |
   | `Valkyrja\Cli\Middleware\Handler\RouteNotMatchedHandler`                  | `Valkyrja\Cli\Routing\Middleware\Handler\RouteNotMatchedHandler`                  |
   | `Valkyrja\Cli\Middleware\Contract\RouteDispatchedMiddlewareContract`      | `Valkyrja\Cli\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract`      |
   | `Valkyrja\Cli\Middleware\Handler\Contract\RouteDispatchedHandlerContract` | `Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract` |
   | `Valkyrja\Cli\Middleware\Handler\RouteDispatchedHandler`                  | `Valkyrja\Cli\Routing\Middleware\Handler\RouteDispatchedHandler`                  |

   ```php
   // Before
   use Valkyrja\Cli\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Cli\Middleware\Handler\Contract\RouteMatchedHandlerContract;

   // After
   use Valkyrja\Cli\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
   ```

2. Move an override of `publishRouteMatchedHandler()`, `publishRouteNotMatchedHandler()`
   or `publishRouteDispatchedHandler()` from a subclass of `CliMiddlewareServiceProvider`
   to a subclass of `CliRoutingServiceProvider`. Move its entry in `publishers()` with it.

   Warning: an override without `#[Override]` that stays in the old subclass gives no
   error. The application uses the framework's own handler when
   `CliRoutingServiceProvider` registers after that subclass.

3. Generate the cache again. The generated container data names the handler contracts
   and the provider that publishes them.

#### Generate the data of the CLI application again

This change affects a CLI application that runs with generated data. Do it after every
other entry of this section. The generated data holds the services and the commands of
the component providers that the config listed when you generated it. With old data,
the services of a new provider are missing, and its commands are absent or fail.

### Grpc

#### The gRPC application classes move to `Valkyrja\Grpc\Application`

This change affects every application that serves gRPC. Replace each name:

| Version 26                                                       | Version 27                                                            |
| :--------------------------------------------------------------- | :-------------------------------------------------------------------- |
| `Valkyrja\Application\Data\Contract\GrpcConfigContract`          | `Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract`          |
| `Valkyrja\Application\Data\GrpcConfig`                           | `Valkyrja\Grpc\Application\Data\GrpcConfig`                           |
| `Valkyrja\Application\Entry\Abstract\WorkerGrpc`                 | `Valkyrja\Grpc\Application\Entry\Abstract\WorkerApp`                  |
| `Valkyrja\Application\Entry\Grpc`                                | `Valkyrja\Grpc\Application\Entry\App`                                 |
| `Valkyrja\Application\Provider\GrpcApplicationComponentProvider` | `Valkyrja\Grpc\Application\Provider\GrpcApplicationComponentProvider` |

```php
// Before
use Valkyrja\Application\Data\GrpcConfig;
use Valkyrja\Application\Entry\Abstract\WorkerGrpc;

class AppGrpcServer extends WorkerGrpc

// After
use Valkyrja\Grpc\Application\Data\GrpcConfig;
use Valkyrja\Grpc\Application\Entry\Abstract\WorkerApp;

class AppGrpcServer extends WorkerApp
```

#### A component provider with gRPC routes implements Grpc's `ComponentProviderContract`

This change affects each component provider that returns a route provider from
`getGrpcProviders()`. The gRPC application reads that method only from a provider
that implements
`Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract`, which
extends `Valkyrja\Application\Provider\Contract\ComponentProviderContract`.

Warning: a provider that keeps the shared contract causes no error. Its gRPC routes
are absent, and each call to one of them gets the status `UNIMPLEMENTED`.

Replace the import:

```php
// Before
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

class AppGrpcComponentProvider implements ComponentProviderContract

// After
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract;

class AppGrpcComponentProvider implements ComponentProviderContract
```

#### The gRPC entry classes build Grpc's own application

This change affects an application that names the application class, that overrides a
boot step of a gRPC entry class, or whose gRPC entry class extends
`Valkyrja\Application\Entry\Abstract\App` directly.

1. Extend `Valkyrja\Grpc\Application\Entry\Abstract\App` in place of
   `Valkyrja\Application\Entry\Abstract\App`. Only a gRPC entry class binds
   `GrpcConfigContract` and Grpc's `ApplicationContract`. The gRPC services resolve
   both, and throw `ContainerInvalidReferenceException` without them:

   ```php
   // Before
   class AppGrpc extends \Valkyrja\Application\Entry\Abstract\App

   // After
   class AppGrpc extends \Valkyrja\Grpc\Application\Entry\Abstract\App
   ```

2. Extend or construct `Valkyrja\Grpc\Application\Kernel\Valkyrja` in place of
   `Valkyrja\Application\Kernel\Valkyrja`, and
   `Valkyrja\Grpc\Application\Kernel\ChildApplication` in place of
   `Valkyrja\Application\Kernel\ChildApplication`.
3. Change the types of an override. `getApplication()` and `getChildApplication()`
   return `Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract`, and
   `bootstrapChildContainer()` takes it:

   ```php
   // Before
   public static function getApplication(ContainerContract $container, ConfigContract $config): ApplicationContract
   {
       return new \Valkyrja\Application\Kernel\Valkyrja($container, $config);
   }

   // After
   public static function getApplication(ContainerContract $container, ConfigContract $config): \Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract
   {
       return new \Valkyrja\Grpc\Application\Kernel\Valkyrja($container, $config);
   }
   ```

4. In an override of `bindApplication()`, `bindConfig()` or
   `bootstrapChildContainer()`, call the parent. The parent binds Grpc's contracts.

Warning: an override of `bootstrapChildContainer()` that binds only the shared
contract causes no error. Grpc's contract then resolves to the parent application,
which all calls share.

#### The route stages of the middleware move to `Valkyrja\Grpc\Routing\Middleware`

This change affects an application that has middleware for `RouteMatched`,
`RouteNotMatched` or `RouteDispatched`, or that names a handler of one of these
stages. It also affects an application that overrides one of their publishers, and
every application with a generated cache.

1. Replace each name:

   | Version 26                                                                 | Version 27                                                                         |
   | :------------------------------------------------------------------------- | :--------------------------------------------------------------------------------- |
   | `Valkyrja\Grpc\Middleware\Contract\RouteMatchedMiddlewareContract`         | `Valkyrja\Grpc\Routing\Middleware\Contract\RouteMatchedMiddlewareContract`         |
   | `Valkyrja\Grpc\Middleware\Handler\Contract\RouteMatchedHandlerContract`    | `Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract`    |
   | `Valkyrja\Grpc\Middleware\Handler\RouteMatchedHandler`                     | `Valkyrja\Grpc\Routing\Middleware\Handler\RouteMatchedHandler`                     |
   | `Valkyrja\Grpc\Middleware\Contract\RouteNotMatchedMiddlewareContract`      | `Valkyrja\Grpc\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract`      |
   | `Valkyrja\Grpc\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` | `Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` |
   | `Valkyrja\Grpc\Middleware\Handler\RouteNotMatchedHandler`                  | `Valkyrja\Grpc\Routing\Middleware\Handler\RouteNotMatchedHandler`                  |
   | `Valkyrja\Grpc\Middleware\Contract\RouteDispatchedMiddlewareContract`      | `Valkyrja\Grpc\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract`      |
   | `Valkyrja\Grpc\Middleware\Handler\Contract\RouteDispatchedHandlerContract` | `Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract` |
   | `Valkyrja\Grpc\Middleware\Handler\RouteDispatchedHandler`                  | `Valkyrja\Grpc\Routing\Middleware\Handler\RouteDispatchedHandler`                  |

   ```php
   // Before
   use Valkyrja\Grpc\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Grpc\Middleware\Handler\Contract\RouteMatchedHandlerContract;

   // After
   use Valkyrja\Grpc\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Grpc\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
   ```

2. Move an override of `publishRouteMatchedHandler()`, `publishRouteNotMatchedHandler()`
   or `publishRouteDispatchedHandler()` from a subclass of `GrpcMiddlewareServiceProvider`
   to a subclass of `GrpcRoutingServiceProvider`. Move its entry in `publishers()` with it.

   Warning: an override without `#[Override]` that stays in the old subclass gives no
   error. The application uses the framework's own handler when
   `GrpcRoutingServiceProvider` registers after that subclass.

3. Generate the cache again. The generated container data names the handler contracts
   and the provider that publishes them.

#### `ServiceCallContract` holds no route

This change affects an application that calls `getRoute()`, `hasRoute()` or `withRoute()`
on a call, or that gives a route to the constructor of `ServiceCall`. It also affects an
application that has its own implementation of `ServiceCallContract` or its own service
handler, or that calls the router directly.

A handler and the middleware of the route stages receive the route as an argument, and
the container holds it.

1. Use the route argument in a handler, and in `RouteMatched` and `RouteDispatched`
   middleware.
2. In other code, take the route from the container:

   ```php
   // Before
   $route = $call->getRoute();

   // After
   $route = $container->has(RouteContract::class)
       ? $container->getSingleton(RouteContract::class)
       : null;
   ```

3. Remove the route argument from each `new ServiceCall(…)`. The `sink` argument moves
   one place forward.
4. Remove `getRoute()`, `hasRoute()` and `withRoute()` from your own implementation of
   `ServiceCallContract`. PHP does not load a class that has `#[Override]` on a method
   that the contract no longer declares.
5. To change the route, return another route from `RouteMatched` middleware.
6. Bind `ServiceCallContract` yourself before you call `dispatch()` or `dispatchRoute()` on
   the router directly. Only the service handler binds the call.

### Queue

#### The queue application classes move to `Valkyrja\Queue\Application`

This change affects every application that runs queue jobs. Replace each name:

| Version 26                                                        | Version 27                                                              |
| :---------------------------------------------------------------- | :---------------------------------------------------------------------- |
| `Valkyrja\Application\Data\Contract\QueueConfigContract`          | `Valkyrja\Queue\Application\Data\Contract\QueueConfigContract`          |
| `Valkyrja\Application\Data\QueueConfig`                           | `Valkyrja\Queue\Application\Data\QueueConfig`                           |
| `Valkyrja\Application\Entry\Abstract\InternalQueue`               | `Valkyrja\Queue\Application\Entry\Abstract\InternalApp`                 |
| `Valkyrja\Application\Entry\Abstract\PullQueue`                   | `Valkyrja\Queue\Application\Entry\Abstract\PullApp`                     |
| `Valkyrja\Application\Entry\Abstract\WorkerQueue`                 | `Valkyrja\Queue\Application\Entry\Abstract\WorkerApp`                   |
| `Valkyrja\Application\Entry\Amqp\AmqpQueue`                       | `Valkyrja\Queue\Application\Entry\Amqp\AmqpApp`                         |
| `Valkyrja\Application\Entry\Beanstalkd\BeanstalkdQueue`           | `Valkyrja\Queue\Application\Entry\Beanstalkd\BeanstalkdApp`             |
| `Valkyrja\Application\Entry\Database\DatabaseQueue`               | `Valkyrja\Queue\Application\Entry\Database\DatabaseApp`                 |
| `Valkyrja\Application\Entry\PubSub\PubSubQueue`                   | `Valkyrja\Queue\Application\Entry\PubSub\PubSubApp`                     |
| `Valkyrja\Application\Entry\PushQueue`                            | `Valkyrja\Queue\Application\Entry\PushApp`                              |
| `Valkyrja\Application\Entry\Queue`                                | `Valkyrja\Queue\Application\Entry\App`                                  |
| `Valkyrja\Application\Entry\Redis\RedisQueue`                     | `Valkyrja\Queue\Application\Entry\Redis\RedisApp`                       |
| `Valkyrja\Application\Entry\Sqs\SqsQueue`                         | `Valkyrja\Queue\Application\Entry\Sqs\SqsApp`                           |
| `Valkyrja\Application\Provider\QueueApplicationComponentProvider` | `Valkyrja\Queue\Application\Provider\QueueApplicationComponentProvider` |

```php
// Before
use Valkyrja\Application\Data\QueueConfig;
use Valkyrja\Application\Entry\Redis\RedisQueue;

RedisQueue::run(new QueueConfig(dir: __DIR__));

// After
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\Redis\RedisApp;

RedisApp::run(new QueueConfig(dir: __DIR__));
```

#### A component provider with queue routes implements Queue's `ComponentProviderContract`

This change affects each component provider that returns a route provider from
`getQueueProviders()`. The queue application reads that method only from a provider
that implements
`Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract`, which
extends `Valkyrja\Application\Provider\Contract\ComponentProviderContract`.

Warning: a provider that keeps the shared contract causes no error. Its queue routes
are absent, and each job for one of them ends as `FAIL`.

Replace the import:

```php
// Before
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;

class AppQueueComponentProvider implements ComponentProviderContract

// After
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract;

class AppQueueComponentProvider implements ComponentProviderContract
```

A provider that extends `QueueApplicationComponentProvider` has no such import. Add the
contract to it:

```php
// Before
class AppQueueComponentProvider extends QueueApplicationComponentProvider

// After
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract;

class AppQueueComponentProvider extends QueueApplicationComponentProvider implements ComponentProviderContract
```

#### The queue entry classes build Queue's own application

This change affects an application that names the application class, that overrides a
boot step of a queue entry class, or whose queue entry class extends
`Valkyrja\Application\Entry\Abstract\App` directly.

1. Extend `Valkyrja\Queue\Application\Entry\Abstract\App` in place of
   `Valkyrja\Application\Entry\Abstract\App`. Only a queue entry class binds
   `QueueConfigContract` and Queue's `ApplicationContract`. The queue services resolve
   both, and throw `ContainerInvalidReferenceException` without them:

   ```php
   // Before
   class AppQueue extends \Valkyrja\Application\Entry\Abstract\App

   // After
   class AppQueue extends \Valkyrja\Queue\Application\Entry\Abstract\App
   ```

2. Extend or construct `Valkyrja\Queue\Application\Kernel\Valkyrja` in place of
   `Valkyrja\Application\Kernel\Valkyrja`, and
   `Valkyrja\Queue\Application\Kernel\ChildApplication` in place of
   `Valkyrja\Application\Kernel\ChildApplication`.
3. Change the types of an override. `getApplication()` and `getChildApplication()`
   return `Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract`, and
   `bootstrapChildContainer()` takes it:

   ```php
   // Before
   public static function getApplication(ContainerContract $container, ConfigContract $config): ApplicationContract
   {
       return new \Valkyrja\Application\Kernel\Valkyrja($container, $config);
   }

   // After
   public static function getApplication(ContainerContract $container, ConfigContract $config): \Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract
   {
       return new \Valkyrja\Queue\Application\Kernel\Valkyrja($container, $config);
   }
   ```

4. In an override of `bindApplication()`, `bindConfig()` or
   `bootstrapChildContainer()`, call the parent. The parent binds Queue's contracts.

Warning: an override of `bootstrapChildContainer()` that binds only the shared
contract causes no error. Queue's contract then resolves to the parent application,
which all jobs share.

#### The route stages of the middleware move to `Valkyrja\Queue\Routing\Middleware`

This change affects an application that has middleware for `RouteMatched`,
`RouteNotMatched` or `RouteDispatched`, or that names a handler of one of these
stages. It also affects an application that overrides one of their publishers, and
every application with a generated cache.

1. Replace each name:

   | Version 26                                                                  | Version 27                                                                          |
   | :-------------------------------------------------------------------------- | :---------------------------------------------------------------------------------- |
   | `Valkyrja\Queue\Middleware\Contract\RouteMatchedMiddlewareContract`         | `Valkyrja\Queue\Routing\Middleware\Contract\RouteMatchedMiddlewareContract`         |
   | `Valkyrja\Queue\Middleware\Handler\Contract\RouteMatchedHandlerContract`    | `Valkyrja\Queue\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract`    |
   | `Valkyrja\Queue\Middleware\Handler\RouteMatchedHandler`                     | `Valkyrja\Queue\Routing\Middleware\Handler\RouteMatchedHandler`                     |
   | `Valkyrja\Queue\Middleware\Contract\RouteNotMatchedMiddlewareContract`      | `Valkyrja\Queue\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract`      |
   | `Valkyrja\Queue\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` | `Valkyrja\Queue\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract` |
   | `Valkyrja\Queue\Middleware\Handler\RouteNotMatchedHandler`                  | `Valkyrja\Queue\Routing\Middleware\Handler\RouteNotMatchedHandler`                  |
   | `Valkyrja\Queue\Middleware\Contract\RouteDispatchedMiddlewareContract`      | `Valkyrja\Queue\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract`      |
   | `Valkyrja\Queue\Middleware\Handler\Contract\RouteDispatchedHandlerContract` | `Valkyrja\Queue\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract` |
   | `Valkyrja\Queue\Middleware\Handler\RouteDispatchedHandler`                  | `Valkyrja\Queue\Routing\Middleware\Handler\RouteDispatchedHandler`                  |

   ```php
   // Before
   use Valkyrja\Queue\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Queue\Middleware\Handler\Contract\RouteMatchedHandlerContract;

   // After
   use Valkyrja\Queue\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
   use Valkyrja\Queue\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
   ```

2. Move an override of `publishRouteMatchedHandler()`, `publishRouteNotMatchedHandler()`
   or `publishRouteDispatchedHandler()` from a subclass of `QueueMiddlewareServiceProvider`
   to a subclass of `QueueRoutingServiceProvider`. Move its entry in `publishers()` with it.

   Warning: an override without `#[Override]` that stays in the old subclass gives no
   error. The application uses the framework's own handler when
   `QueueRoutingServiceProvider` registers after that subclass.

3. Generate the cache again. The generated container data names the handler contracts
   and the provider that publishes them.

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

### Session

#### `SessionContract` declares `setGeneratedId()` and `generateId()`

This change affects an application that does one of these:

- It has its own implementation of `Valkyrja\Session\Manager\Contract\SessionContract`.
- It extends a session class of the framework, and its class already has a method
  with one of these names.
- It overrides the protected `sessionCreateId()` of `PhpSession`.

Every other application changes nothing.

`generateId()` returns a random id. `setGeneratedId()` moves the session to such an
id.

1. In your implementation of the contract, add both methods:

   ```php
   // Before: the class has neither method.

   // After
   class AppSession implements SessionContract
   {
       public function setGeneratedId(): void
       {
           $this->setId($this->generateId());
       }

       public function generateId(): string
       {
           return bin2hex(random_bytes(32));
       }
   }
   ```

   Leave the body of `setGeneratedId()` empty when the id does not identify a
   visitor, for example when it is the name of a cookie.

2. In your class that extends a session class of the framework, give each of the two
   methods the signature above, or another name.

3. In your class that overrides the protected `sessionCreateId()` of `PhpSession`,
   override `generateId()` instead.

#### The cookie sessions take the container

This change affects an application that constructs
`Valkyrja\Session\Manager\Cookie\CookieSession` or `EncryptedCookieSession` itself, or
that extends one of them. An application that gets the session from the container
changes nothing in its code.

The session adds its cookie to the response cookie collection of the request, so the
cookie also reaches the visitor in OpenSwoole and RoadRunner. The cookie now has
`SameSite=Lax`.

Pass the container before the request:

```php
// Before
$session = new CookieSession($request);
$session = new EncryptedCookieSession($crypt, $request);

// After
$session = new CookieSession($container, $request);
$session = new EncryptedCookieSession($crypt, $container, $request);
```

Warning: because of `SameSite=Lax`, a browser leaves the cookie out when a page of
another site posts a form to the application or shows it in a frame.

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
credentials allow only a write. The method then returns `false`, and nothing changes.

Allow the credentials to read the files and to list the bucket. S3 needs the second
permission to say that a file is missing.

Each other method that changes a path asks first too: `put()`, `putStream()`,
`delete()`, `createDir()`, and `deleteDir()`. A write to a new path sends one request for
each directory above it.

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
return `false`, and on S3 the setters also return it for a directory. `metadata()`
returned an empty array for every path. It now returns the `mimetype`, the `size`,
and the `visibility`, and it throws a Flysystem exception for a path that holds no
file, or for a request that fails.

This change affects an application that uses `LocalFlysystemFilesystem` or
`S3FlysystemFilesystem`, and that calls one of these methods.

Warning: for the first five methods, a missing path stopped the caller with an
exception before. A caller that ignores the result now continues with no error.

Check the result in place of the `catch`:

```php
// Before
try {
    $filesystem->rename('report.txt', 'archive/report.txt');
} catch (UnableToMoveFile) {
    // Handle a missing file, or another failure.
}

// After
if (! $filesystem->rename('report.txt', 'archive/report.txt')) {
    // Handle a missing file, or another failure.
}
```

#### A change that the storage refuses returns `false`

`LocalFlysystemFilesystem` and `S3FlysystemFilesystem` threw a Flysystem exception when a
write, a move, a removal, or a visibility change failed. Each method that changes a path
now returns `false`, and it gives no reason.

This change affects an application that catches a Flysystem exception from one of these
methods. The `catch` never runs for such a failure, so check the result:

```php
// Before
try {
    $filesystem->put('report.txt', $contents);
} catch (UnableToWriteFile $exception) {
    // Handle the failure.
}

// After
if (! $filesystem->put('report.txt', $contents)) {
    // Handle the failure.
}
```

Warning: a call that ignores the result now continues after a full disk or a refused
request, with no error.

A path that leaves the root still throws, and so does a failed read or `exists()`.

When the path allows a write, a stream that is not open for reading throws
`FilesystemResourceReadException`, and a closed stream throws a `TypeError`. Neither one is
a Flysystem exception, so a `catch` of `FilesystemException` no longer covers them.

#### Each operation gives the result of its shell command

The filesystems gave different results for a path that is taken or missing. Each one now
gives the result of the matching shell command:

| Call                                                    | Before                                  | Now                          |
| :------------------------------------------------------ | :-------------------------------------- | :--------------------------- |
| `exists()` of a directory                               | `true`                                  | `false`                      |
| `delete()` of a missing path or a directory             | `true`, or an exception                 | `false`                      |
| `deleteDir()` of a missing path or a file               | `true`                                  | `false`                      |
| `deleteDir()` of the root                               | Removed everything                      | `false`, and nothing changes |
| A visibility change of the root, on local disk          | Changed the root folder                 | `false`, and nothing changes |
| `rename()` or `copy()` of a file onto itself            | `true` on the Flysystem implementations | `false`                      |
| `rename()` or `copy()` onto a file, in memory           | `false`                                 | Replaces the file            |
| `rename()` of a directory onto a file, on local disk    | An exception                            | `false`                      |
| `put()` or `write()` onto a directory                   | An exception, or a file                 | `false`                      |
| A write, a rename, a copy or `createDir()` under a file | An exception, or a file                 | `false`                      |
| `createDir()` of a file, in memory                      | Emptied the file                        | `false`                      |
| `createDir()` of the root                               | `true`                                  | `false`                      |
| `read()` of a directory, on local disk                  | An empty string                         | An exception                 |
| `timestamp()` of a directory, on local disk             | The time of the directory               | An exception                 |
| `read()`, `size()`, or another fact of the root         | An answer, or an exception              | An exception                 |
| `timestamp()` of a copy, in memory                      | The time of the original                | The time of the copy         |

This change affects an application that calls one of these methods for such a path.

Warning: a call that threw now returns `false`, so a caller that ignores the result
continues with no error. Check the result of each one.

`NullFilesystem` does not change. Three uses need a change of your code:

- **A check for a directory** — `exists()` no longer finds one. List its parent, and look
  for the entry whose `type` is `dir`.
- **A test that empties a filesystem** — `deleteDir('')` no longer does. Delete each entry
  of `listContents()`.
- **`listContents()` of `InMemoryFilesystem`** — it now lists every directory, also one
  that a write made, as the local filesystem does. Each entry has a `type`:

```php
// Before
$paths = array_column($filesystem->listContents('reports'), 'path');

// After
$files = array_filter(
    $filesystem->listContents('reports'),
    static fn (array $entry): bool => $entry['type'] === 'file'
);
$paths = array_column($files, 'path');
```

#### `InMemoryFilesystem` ignores a slash at the start of a path

`/report.txt` and `report.txt` were two files. They now name the same file, as in the other
filesystems, and `listContents()` gives the path without the slash.

This change affects an application, or its tests, that uses `InMemoryFilesystem` and
compares a path of `listContents()` with one that starts with a slash:

```php
// Before
$filesystem->put('/report.txt', $contents);
$found = array_column($filesystem->listContents(), 'path') === ['/report.txt'];

// After
$filesystem->put('/report.txt', $contents);
$found = array_column($filesystem->listContents(), 'path') === ['report.txt'];
```

#### `rename()` and `copy()` return `false` for a new path that is a directory

The results differed. `LocalFlysystemFilesystem` threw, or replaced an empty directory
with the renamed one. `S3FlysystemFilesystem` made a file with the path of the
directory, and so did `copy()` of `InMemoryFilesystem` for a directory that
`createDir()` did not make. Each filesystem now returns `false` and changes nothing.

This change affects an application that renames or copies to a path that can be a
directory. Give the full new path, with the name of the file:

```php
// Before
$filesystem->copy('report.txt', 'archive');

// After
$filesystem->copy('report.txt', 'archive/report.txt');
```

Warning: `false` is the only sign that nothing moved. On the local filesystem, a call
that ignores the result now continues with no error.

#### `InMemoryFilesystem` creates a private directory

`InMemoryFilesystem` made each new directory public. It now makes each one private, as the
local adapter does. An existing directory keeps its visibility.

This change affects an application that reads the visibility of a directory from
`InMemoryFilesystem`, which is most often a test. Set the visibility where the code needs a
public directory:

```php
// Before
$filesystem->createDir('avatars');

// After
$filesystem->createDir('avatars');
$filesystem->setVisibilityPublic('avatars');
```

#### `visibility()` reports a private directory on local disk

`visibility()` of `LocalFlysystemFilesystem` reported `PUBLIC` for each directory. It now
reports `PRIVATE` for a directory that only its owner can use. The local adapter makes each
new directory so.

The same holds for a file whose permissions another program set, such as `0400`. A `copy()`
of such a file now stays private.

This change affects an application that reads the visibility of a directory. When you
construct the `LocalFilesystemAdapter` yourself, pass it the converter that the service
provider passes:

```php
// Before
new LocalFilesystemAdapter('/storage/app');

// After
new LocalFilesystemAdapter('/storage/app', new LocalVisibilityConverter());
```

#### `S3FlysystemFilesystem` renames a directory

`rename()` of a directory threw a Flysystem exception on S3. It now moves every object
under the directory. It sends several requests for each object.

Warning: the rename is not atomic. It can lose data when another process writes to
either directory at the same time. The Filesystem `README.md` states how to prevent
that, and what a failed rename leaves behind.

The credentials must allow a list of the bucket, and a read, a write, and a delete of
the objects. They must also allow a read and a write of the access control list and of
the tags of each object.

The constructor of `S3FlysystemFilesystem` takes the Flysystem adapter as its second
argument. This change affects an application that constructs the class, or a class that
extends it. The service provider of the framework passes the adapter already:

```php
// Before
new S3FlysystemFilesystem(new Filesystem($adapter));

// After
new S3FlysystemFilesystem(new Filesystem($adapter), $adapter);
```

### Type

#### A UUID or a VLID that no version generates is not valid

This change affects an application that stores or accepts one of these values:

- The nil UUID, `00000000-0000-0000-0000-000000000000`, and the max UUID,
  `ffffffff-ffff-ffff-ffff-ffffffffffff`.
- A UUID with a version digit outside `1` to `8`.
- A UUID with a fourth group that does not start with `8`, `9`, `a` or `b`, in either
  case. RFC 9562 sets this variant.
- A VLID with a length that does not belong to its version. Version 1 has 26 characters,
  version 2 has 30, version 3 has 22, and version 4 has 18.

The `Uuid` and `Vlid` types, their version types and their factories reject such a value. The
constructor of a type and `validate()` throw, and `isValid()` returns `false`. `UuidFactory::v3()`
and `UuidFactory::v5()` throw for such a namespace. A route parameter with a pattern of
`Valkyrja\Http\Routing\Constant\Regex` no longer matches the value, and the request gets
a 404 when no other route matches the path.

1. Where the nil UUID stands for "none", use `null`. Make the property and the column
   nullable, and change the stored values:

   ```sql
   UPDATE orders SET parent_id = NULL WHERE parent_id = '00000000-0000-0000-0000-000000000000';
   ```

   ```php
   // Before
   $order->parent_id = new Uuid('00000000-0000-0000-0000-000000000000');

   // After
   $order->parent_id = null;
   ```

   Change each query that compares the column with the nil UUID too. A comparison with
   `=` never matches `null`, and it reports no error. The `README.md` of the Orm
   component shows how to write `IS NULL`.

2. Where another stored id is not valid, replace the id, or read the property as a
   string without the `Uuid` or `Vlid` type.
3. Where a route must match one of these values, give the parameter a pattern of your own.
   Remove a `Uuid` or `Vlid` cast from that parameter, because the type rejects the value:

   ```php
   // Before
   new Parameter(name: 'id', regex: Regex::UUID);

   // After
   new Parameter(name: 'id', regex: '[0-9A-Fa-f]{8}(?:-[0-9A-Fa-f]{4}){3}-[0-9A-Fa-f]{12}');
   ```

### Orm

#### `DatedMetadata` and `SoftDeleteMetadata` have new names for their settings

This change affects an application that names one of these arguments, or that reads one
of these properties. The default names of the columns do not change.

| Class                | Name in version 26  | Name in version 27 |
| -------------------- | ------------------- | ------------------ |
| `DatedMetadata`      | `dateCreatedField`  | `createdAtField`   |
| `DatedMetadata`      | `dateModifiedField` | `updatedAtField`   |
| `SoftDeleteMetadata` | `dateDeletedField`  | `deletedAtField`   |

Replace each name:

```php
// Before
new DatedMetadata(dateCreatedField: 'date_created', dateModifiedField: 'date_modified');
new SoftDeleteMetadata(dateDeletedField: 'date_deleted');

// After
new DatedMetadata(createdAtField: 'date_created', updatedAtField: 'date_modified');
new SoftDeleteMetadata(deletedAtField: 'date_deleted');
```

#### `Repository` has new names for two methods

This change affects an application with a class that extends
`Valkyrja\Orm\Repository\Repository` and that overrides or calls one of these methods.
Rename each one:

| Name in version 26    | Name in version 27 |
| --------------------- | ------------------ |
| `stampDateModified()` | `stampUpdatedAt()` |
| `stampDateDeleted()`  | `stampDeletedAt()` |

```php
// Before
protected function stampDateModified(EntityContract $entity): void

// After
protected function stampUpdatedAt(EntityContract $entity): void
```

Warning: PHP reports no error for an old override that has no `#[Override]` attribute.
The override never runs.

### Validation

#### The `Email` rule moves to the rules for text

This change affects an application that uses the `Email` rule. Replace the name:

| Version 26                          | Version 27                              |
| :---------------------------------- | :-------------------------------------- |
| `Valkyrja\Validation\Rule\Is\Email` | `Valkyrja\Validation\Rule\String\Email` |

```php
// Before
use Valkyrja\Validation\Rule\Is\Email;

// After
use Valkyrja\Validation\Rule\String\Email;
```

#### `validateRules()` of the validator is now `isValid()`

This change affects an application that calls `validateRules()` on a validator, or
that has its own implementation of `ValidatorContract`. It also affects a class that
extends `Validator` and overrides the method.

Rename each call and each method:

```php
// Before
if (! $validator->validateRules()) {
    return $validator->getErrorMessages();
}

// After
if (! $validator->isValid()) {
    return $validator->getErrorMessages();
}
```

Warning: an override with the old name never runs. PHP reports it only when the
method has the `#[Override]` attribute.

#### Every `isValid()` call of the validator starts with no failures

This change affects an application that calls `isValid()` more than one time on one
validator, and expects the last answer or the messages to cover every call.

Read the answer and the messages after each call:

```php
// Before
$validator->setRules($accountRules);
$validator->validateRules();
$validator->setRules($addressRules);

$isValid = $validator->validateRules();

// After
$validator->setRules($accountRules);

$isValid = $validator->isValid();

$validator->setRules($addressRules);

$isValid = $validator->isValid() && $isValid;
```

Warning: nothing reports a missed step. The last call returns `true` for valid rules,
although an earlier call failed.
