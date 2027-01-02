# The Http Application

`Valkyrja\Http\Application` boots an HTTP application. It builds on the
Application component, which holds what the application of every protocol shares.
The [Application README](../../Application/README.md) covers the base config
properties, the bootstrap sequence, and the provider hierarchy.

| Class                                         | Is                                                        |
| --------------------------------------------- | --------------------------------------------------------- |
| `Kernel\Contract\ApplicationContract`         | the HTTP application contract                             |
| `Kernel\Valkyrja`                             | the HTTP application                                      |
| `Kernel\ChildApplication`                     | the HTTP application of one request                       |
| `Provider\Contract\ComponentProviderContract` | the contract of a component provider with HTTP routes     |
| `Provider\HttpApplicationComponentProvider`   | the components that an HTTP application needs             |
| `Data\Contract\HttpConfigContract`            | the HTTP application config                               |
| `Data\HttpConfig`                             | the default implementation of the HTTP application config |
| `Entry\App`                                   | the default entry class                                   |
| `Entry\Abstract\App`                          | the boot steps that every HTTP entry class shares         |
| `Entry\Abstract\WorkerApp`                    | the base that the persistent runtimes share               |
| `Entry\<Runtime>\<Runtime>App`                | the entry class of one persistent runtime                 |

This document covers each in turn:

- [Configuration](#configuration) — the seven middleware lists
- [The Component Provider](#the-component-provider) — how a component declares
  HTTP routes
- [The Application](#the-application) — the two contracts it answers
- [Entry Points](#entry-points) — PHP-FPM, and the persistent runtimes
- [Serving Many Requests From One Process](#serving-many-requests-from-one-process)
  — the child application of each request

## Configuration

`HttpConfigContract` extends the shared `ConfigContract`, and it adds one list
per HTTP stage. Each list names the middleware classes that run globally at that
stage. `HttpConfig` implements the contract. It repeats the
[base properties](../../Application/README.md#base-properties), changes the
`providers` default to `[HttpApplicationComponentProvider]`, and gives each list
a default:

| Property                    | Default                                                                       |
| --------------------------- | ----------------------------------------------------------------------------- |
| `requestReceivedMiddleware` | `[]`                                                                          |
| `routeMatchedMiddleware`    | `[]`                                                                          |
| `routeNotMatchedMiddleware` | `[ViewRouteNotMatchedMiddleware::class]`                                      |
| `routeDispatchedMiddleware` | `[]`                                                                          |
| `throwableCaughtMiddleware` | `[LogThrowableCaughtMiddleware::class, ViewThrowableCaughtMiddleware::class]` |
| `sendingResponseMiddleware` | `[]`                                                                          |
| `responseSentMiddleware`    | `[]`                                                                          |

Warning: a list that you pass replaces the default. List a built-in again to
keep it.

Extend `HttpConfig` to keep its defaults, and name the component provider of your
application:

```php
namespace App\Http;

use App\Http\Provider\AppHttpComponentProvider;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

final class Config extends HttpConfig
{
    /**
     * @param non-empty-string $dir The base path of the application
     * @param string           $key The application secret
     */
    public function __construct(string $dir, string $key)
    {
        parent::__construct(
            dir: $dir,
            key: $key,
            providers: [
                new AppHttpComponentProvider(),
            ],
            requestReceivedMiddleware: [
                CacheResponseMiddleware::class,
            ],
            responseSentMiddleware: [
                CacheResponseMiddleware::class,
            ],
        );
    }
}
```

A class can also implement `HttpConfigContract` with no built-in parent. It then
declares every property itself.

## The Component Provider

`HttpApplicationComponentProvider` names `ApplicationComponentProvider` first,
and then the HTTP, Log and View components. It registers no CLI command. A CLI
application that lists the HTTP routes with `http:list` uses
`Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider` (see
[The Component Provider](../../Cli/Application/README.md#the-component-provider) of
the CLI application).

A component provider that declares HTTP routes implements
`Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract`, which
extends the shared contract. Name `HttpApplicationComponentProvider` first:

```php
namespace App\Http\Provider;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Http\Application\Provider\HttpApplicationComponentProvider;

final class AppHttpComponentProvider implements ComponentProviderContract
{
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return [new HttpApplicationComponentProvider()];
    }

    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return [new AppHttpServiceProvider()];
    }

    #[Override]
    public function getHttpProviders(ApplicationContract $app): array
    {
        return [new AppHttpRouteProvider()];
    }

    // getEventProviders(), getCliProviders(), getQueueProviders() and
    // getGrpcProviders() each return [].
}
```

Warning: the HTTP application reads `getHttpProviders()` only from a component
provider that implements Http's `ComponentProviderContract`. A provider that
implements only the shared contract registers its services, and no route of it
reaches the HTTP application. No exception reports this.

## The Application

`Kernel\Contract\ApplicationContract` extends the shared `ApplicationContract`.
Its `getHttpProviders()` returns the HTTP route providers that the component
providers declare.

The boot registers the application under the shared contract and under Http's
contract, and both resolve to the same object:

```php
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract;

$app = $container->getSingleton(ApplicationContract::class);

$routeProviders = $app->getHttpProviders();
```

The boot also registers the config under `HttpConfigContract`. Two steps of the
entry class do this work, `bindApplication()` and `bindConfig()`. An override of
either one calls its parent.

## Entry Points

### PHP-FPM and CGI

`App::run()` takes an `HttpConfigContract`, bootstraps the application, and
dispatches the current request through the HTTP request handler:

```php
// app/public/index.php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\App;

require __DIR__ . '/../vendor/autoload.php';

App::run(new HttpConfig(
    namespace:   'App',
    dir:         __DIR__ . '/..',
    environment: 'production',
    debugMode:   false,
    timezone:    'UTC',
    key:         'your-application-key',
));
```

`App::getRequest()` builds the request from the PHP superglobals. Override it in
a subclass to change how the framework reads the request, as
[JSON requests](../README.md#json-requests) shows. The
[Application README](../../Application/README.md#customizing-an-entry-class)
lists the other steps.

`App` and the worker entry classes answer 400 to a request that is not valid,
such as a request with an invalid port. This covers each
`HttpInvalidArgumentException` that the entry gets while it builds the request,
and no other error. Override `getInvalidRequestResponse()` to send another
response:

```php
use Override;
use Valkyrja\Http\Application\Entry\App;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Throwable\Exception\Abstract\HttpInvalidArgumentException;

class AppHttp extends App
{
    #[Override]
    protected static function getInvalidRequestResponse(HttpInvalidArgumentException $exception): ResponseContract
    {
        return new TextResponse('The request is not valid.', StatusCode::BAD_REQUEST);
    }
}
```

### Persistent Workers

Each worker entry class extends
`Valkyrja\Http\Application\Entry\Abstract\WorkerApp` and adds its runtime's
request loop:

| Class                                                      | Runtime                                                          |
| ---------------------------------------------------------- | ---------------------------------------------------------------- |
| `Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp` | [FrankenPHP](https://frankenphp.dev/docs/worker/)                |
| `Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp` | [OpenSwoole](https://openswoole.com/)                            |
| `Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp` | [RoadRunner](https://docs.roadrunner.dev/docs/php-worker/worker) |

Each worker class exposes the same static `run()` method as `App`, and each
takes the concrete `HttpConfig` class. `run()` bootstraps once, then serves
every request from the same process (see
[Serving Many Requests From One Process](#serving-many-requests-from-one-process)
for the isolation model).

#### FrankenPHP

FrankenPHP runs the entry file as its worker script. Point the `worker`
directive of your Caddyfile at this file:

```php
// app/public/index.php — the FrankenPHP worker script
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;

require __DIR__ . '/../vendor/autoload.php';

FrankenPhpApp::run(new HttpConfig(
    dir: __DIR__ . '/..',
));
```

The loop reads `$_SERVER['MAX_REQUESTS']` through `getMaxRequests()`. The
worker exits after that many requests, and `0` (the default) means no limit.
The request closure catches every throwable, so one failed request does not
stop the worker. `handleThrowable()` discards the headers and the output of the
failed response, and answers with a 500 that has no body. When PHP
cannot remove or clean an output buffer, some output can stay, and the client
then gets that output with the 500. After the headers were sent,
`handleThrowable()` changes nothing in the response.
`logThrowable()` then writes the throwable to the error log of PHP. Override
`logThrowable()` to use a logger of your own.

The loop runs `gc_collect_cycles()` after each request, so garbage collection
does not trigger in the middle of a response.

#### OpenSwoole

OpenSwoole requires the `openswoole` extension and the `openswoole/core`
package. The entry file is a long-running server process:

```php
// app/bin/swoole
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;

require __DIR__ . '/../vendor/autoload.php';

OpenSwooleApp::run(new HttpConfig(
    dir: __DIR__ . '/..',
));
```

The default server listens on `127.0.0.1:9501`. Override `getSwooleServer()`
in a subclass to change the address:

```php
use OpenSwoole\Http\Server;
use Valkyrja\Http\Application\Entry\OpenSwoole\OpenSwooleApp;

class AppSwooleApp extends OpenSwooleApp
{
    public static function getSwooleServer(): Server
    {
        return new Server('0.0.0.0', 8080);
    }
}
```

`run()` turns off the `http_parse_cookie` setting of the server, also of a server from
an override. The framework reads the cookies from the raw `Cookie` header, and
OpenSwoole removes that header when it parses the cookies itself. Over HTTP/2,
OpenSwoole ignores the setting, so the class builds the header from the parsed
cookies there. Only one cookie of a repeated name then arrives.

Override `onStart()` to run code when the server starts. The class converts
each OpenSwoole request into a framework request, dispatches it through an
isolated child application, and writes the framework response back through the
OpenSwoole response.

The class catches every throwable of a request, so one failed request does not stop
the worker. `handleThrowable()` discards the headers of the failed response, and
answers with a 500 that has no body. After the response ended, it changes nothing.
`logThrowable()` then writes the throwable to the error log of PHP. Override
`logThrowable()` to use a logger of your own.

Warning: OpenSwoole does not tell whether a part of the body was sent. When an
override of `sendSwooleBody()` sends the body in parts with `write()`, call `close()`
on the OpenSwoole response after an error, and throw the error again. Without the
call, the client takes the part for the whole response.

#### RoadRunner

RoadRunner requires the `spiral/roadrunner-http` package. The entry file is
the PHP worker that the RoadRunner server starts:

```php
// app/worker.php — the RoadRunner worker script
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp;

require __DIR__ . '/vendor/autoload.php';

RoadRunnerApp::run(new HttpConfig(
    dir: __DIR__,
));
```

Point the `server.command` of your `.rr.yaml` at this file:

```yaml
server:
  command: 'php worker.php'
```

The loop waits on the RoadRunner relay for each request and exits when the
relay closes. The class converts each RoadRunner request into a framework
request, dispatches it through an isolated child application, and responds
through the worker relay.

By default, RoadRunner parses a urlencoded form itself and sends the result as
JSON in place of the raw body. The class then reads the form that RoadRunner
parsed, so the names and the values follow RoadRunner's parser. The request body
holds that JSON, not the bytes the client sent, so do not check a body signature
against it. Turn on `http.raw_body` to keep each literal name and every value of
a repeated name. RoadRunner then sends the raw form, and the class parses the
raw form itself:

```yaml
http:
  raw_body: true
```

## Serving Many Requests From One Process

In a persistent worker runtime, one PHP process handles many requests.
`WorkerApp` keeps the state of one request out of the next. It holds the
invariant that
[every persistent worker shares](../../Application/README.md#persistent-worker-lifecycle):
the parent application and its container are frozen after `bootstrap()` returns,
and every request gets its own `ChildContainer` and `ChildApplication`.

```mermaid
flowchart TD
    A(["Worker process starts"]) --> B["bootstrap(config)"]
    B --> C["Full bootstrap sequence, throwable handler,\nbootstrapParentServices()"]
    C --> D["container->getData()\ncapture the ContainerData snapshot once"]
    D --> E(["Parent frozen — the request loop begins"])
    E --> F["The runtime delivers a request"]
    F --> G["handle(app, data, request)"]
    G --> H["New ChildContainer(parent, data)\nNew ChildApplication(app, childContainer)"]
    H --> I["Dispatch the request"]
    I --> J["Discard the child"]
    J --> E
```

### Bootstrap (Once, at Worker Startup)

`bootstrap()` runs `start()` once, so it sets the base path and the default
timezone of the process once. It takes one `HttpConfigContract` and returns the
application:

```php
$app = static::bootstrap($config);

$container = $app->getContainer();
$data      = $container->getData(); // captured once, reused for each request
```

`getData()` returns a `ContainerData` value object that holds the parent
container's maps. PHP arrays are copy-on-write, so each child receives a
logical copy at no cost until the child writes to a map.

### Per-Request Handling

`handle($app, $data, $request)` serves one request, in four overridable steps:

1. `getChildContainer()` creates a `ChildContainer` from the parent and the
   `ContainerData` snapshot.
2. `getChildApplication()` wraps the parent application and the child
   container in a `ChildApplication`.
3. `bootstrapChildContainer()` registers the child application under the shared
   `ApplicationContract` and under Http's `ApplicationContract`, and the child
   container under `ContainerContract`. Request-scoped resolution therefore stays
   in the child, and neither contract resolves to the parent application.
4. `handleRequest()` resolves `RequestHandlerContract` from the child and runs
   the request.

The `ChildContainer` reads its own maps first and falls back to the parent
through `ContainerContract`. A singleton resolved in the child stays in the
child. The `ChildApplication` returns the child container from
`getContainer()` and delegates every other `ApplicationContract` method to the
parent, `getHttpProviders()` included.

`FrankenPhpApp` uses `handle()` directly, because the PHP SAPI emits the
response. `OpenSwooleApp` and `RoadRunnerApp` mirror the same pipeline but
return the framework response, because their runtimes emit it: each dispatches
through the child's request handler, applies the sending-response middleware,
adds the [collected cookies](../README.md#setting-cookies), sets the response as
the child's `ResponseContract` singleton, and terminates the handler before the
runtime writes the response out. The handler terminates also when the
sending-response middleware throws.

### Customizing the Parent

Override `bootstrapParentServices()` to resolve in the parent whatever every
request should share. An id resolved here lives in the frozen parent, and each
child reuses that one instance. Under `ChildContainer` a child delegates any
other id to the parent, and the parent answers it as it would for any caller.
`NativeChildContainer` reads the parent's maps and resolves in the child
instead. A parent-declared alias goes to the parent under both. The exception is
a singleton the parent never built, or a publisher it has not run. The child
resolves such a target when it holds that registration too. The base
implementation resolves the route collection, so an override calls
`parent::bootstrapParentServices($app)` first.

### A Complete Worker Subclass

One subclass combines both extension points. The subclass adds extra parent
services and a different child container:

```php
namespace App\Entry;

use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Http\Routing\Matcher\Contract\MatcherContract;

class AppWorkerApp extends FrankenPhpApp
{
    public static function bootstrapParentServices(ApplicationContract $app): void
    {
        parent::bootstrapParentServices($app);

        // Share the route matcher across requests instead of rebuilding it per child.
        $app->getContainer()->getSingleton(MatcherContract::class);
    }

    public static function getChildContainer(ApplicationContract $app, ContainerData $data): ContainerContract
    {
        $parent = $app->getContainer();

        assert($parent instanceof Container);

        return new NativeChildContainer($parent);
    }
}
```

The entry file then calls the subclass instead of the shipped class:

```php
// app/public/index.php — the FrankenPHP worker script
use App\Entry\AppWorkerApp;
use Valkyrja\Http\Application\Data\HttpConfig;

require __DIR__ . '/../vendor/autoload.php';

AppWorkerApp::run(new HttpConfig(
    dir: __DIR__ . '/..',
));
```
