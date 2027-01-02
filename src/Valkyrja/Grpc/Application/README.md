# The Grpc Application

`Valkyrja\Grpc\Application` boots a gRPC application. It builds on the Application
component, which holds what the application of every protocol shares. The
[Application README](../../Application/README.md) covers the base config
properties, the bootstrap sequence, and the provider hierarchy.

| Class                                         | Is                                                        |
| --------------------------------------------- | --------------------------------------------------------- |
| `Kernel\Contract\ApplicationContract`         | the gRPC application contract                             |
| `Kernel\Valkyrja`                             | the gRPC application                                      |
| `Kernel\ChildApplication`                     | the gRPC application of one call                          |
| `Provider\Contract\ComponentProviderContract` | the contract of a component provider with gRPC routes     |
| `Provider\GrpcApplicationComponentProvider`   | the components that a gRPC application needs              |
| `Data\Contract\GrpcConfigContract`            | the gRPC application config                               |
| `Data\GrpcConfig`                             | the default implementation of the gRPC application config |
| `Entry\App`                                   | the entry class for one call, and for tests               |
| `Entry\Abstract\App`                          | the boot steps that every gRPC entry class shares         |
| `Entry\Abstract\WorkerApp`                    | the base of an entry class that serves a gRPC server      |

This document covers each in turn:

- [Configuration](#configuration) — the message limit and the seven middleware lists
- [The Component Provider](#the-component-provider) — how a component declares gRPC
  routes
- [The Application](#the-application) — the two contracts it answers
- [Entry Points](#entry-points) — one call, and a server
- [Serving Many Calls From One Process](#serving-many-calls-from-one-process) — the
  child application of each call

## Configuration

`GrpcConfigContract` extends the shared `ConfigContract`. It adds the message limit,
and one list per gRPC stage. Each list names the middleware classes that run globally
at that stage. `GrpcConfig` implements the contract. It repeats the
[base properties](../../Application/README.md#base-properties), changes the
`providers` default to `[GrpcApplicationComponentProvider]`, and gives each other
property a default:

| Property                    | Default                                 |
| --------------------------- | --------------------------------------- |
| `maxInboundMessages`        | `1000`                                  |
| `callReceivedMiddleware`    | `[]`                                    |
| `routeMatchedMiddleware`    | `[]`                                    |
| `routeNotMatchedMiddleware` | `[]`                                    |
| `routeDispatchedMiddleware` | `[]`                                    |
| `throwableCaughtMiddleware` | `[LogThrowableCaughtMiddleware::class]` |
| `sendingResponseMiddleware` | `[]`                                    |
| `responseSentMiddleware`    | `[]`                                    |

`maxInboundMessages` is the most inbound messages that the adapter holds for one
call. Under the buffered model, the adapter rejects a call that exceeds it with `RESOURCE_EXHAUSTED`.
Under the streaming model, it is the size of the flow-control window, and the adapter
rejects no call.

Warning: `maxInboundMessages` bounds the inbound direction only. The framework
puts no bound on the outbound direction, so an adapter applies its own
backpressure when the transport cannot accept another message.

Warning: a list that you pass replaces the default. List
`LogThrowableCaughtMiddleware` again to keep the record of each failure.

Extend `GrpcConfig` to keep its defaults, and name the component provider of your
application:

```php
namespace App\Grpc;

use App\Grpc\Provider\AppGrpcComponentProvider;
use Valkyrja\Grpc\Application\Data\GrpcConfig;

final class Config extends GrpcConfig
{
    public function __construct()
    {
        parent::__construct(
            namespace:          'App',
            dir:                __DIR__ . '/../..',
            maxInboundMessages: 200,
            providers:          [new AppGrpcComponentProvider()],
        );
    }
}
```

## The Component Provider

`GrpcApplicationComponentProvider` names the components that every gRPC application
needs: the container, events, the gRPC middleware, routing and server components, and
the log. It has no view, because a gRPC call renders no template.

A component provider that declares gRPC routes implements
`Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract`, which
extends the shared contract. Name `GrpcApplicationComponentProvider` first:

```php
namespace App\Grpc\Provider;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Grpc\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Grpc\Application\Provider\GrpcApplicationComponentProvider;

final class AppGrpcComponentProvider implements ComponentProviderContract
{
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return [new GrpcApplicationComponentProvider()];
    }

    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return [new AppGrpcServiceProvider()];
    }

    #[Override]
    public function getGrpcProviders(ApplicationContract $app): array
    {
        return [new AppGrpcRouteProvider()];
    }

    // getEventProviders(), getCliProviders(), getHttpProviders() and
    // getQueueProviders() each return [].
}
```

Warning: the gRPC application reads `getGrpcProviders()` only from a component
provider that implements Grpc's `ComponentProviderContract`. A provider that
implements only the shared contract registers its services, and no route of it
reaches the gRPC application. No exception reports this.

## The Application

`Kernel\Contract\ApplicationContract` extends the shared `ApplicationContract`.
Its `getGrpcProviders()` returns the gRPC route providers that the component
providers declare.

The boot registers the application under the shared contract and under Grpc's
contract, and both resolve to the same object:

```php
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract;

$app = $container->getSingleton(ApplicationContract::class);

$routeProviders = $app->getGrpcProviders();
```

The boot also registers the config under `GrpcConfigContract`. Two steps of the
entry class do this work, `bindApplication()` and `bindConfig()`. An override of
either one calls its parent.

## Entry Points

`App::handle()` takes a `GrpcConfigContract` and one call. It bootstraps the
application, runs the call through every stage, and returns the response. Use it in
a test:

```php
use App\Grpc\Config;
use Valkyrja\Grpc\Application\Entry\App;
use Valkyrja\Grpc\Message\Call\ServiceCall;

$response = App::handle(new Config(), ServiceCall::unary('/example.Greeter/SayHello', $message));
```

`App::bootstrap()` only bootstraps the application and returns it.

An application that serves a gRPC server extends
`Valkyrja\Grpc\Application\Entry\Abstract\WorkerApp`. The framework ships no adapter
for a gRPC library, so the subclass adds the server
(see [The adapter](../README.md#the-adapter)).

## Serving Many Calls From One Process

`WorkerApp` bootstraps the application once, and it gives each call a child
application of its own. The
[Persistent Worker Lifecycle](../../Application/README.md#persistent-worker-lifecycle)
describes the isolation that every worker shares.

| Method                      | Does                                                                       |
| --------------------------- | -------------------------------------------------------------------------- |
| `bootstrap()`               | boots the parent application once, and resolves the services that it holds |
| `dispatch()`                | runs one buffered call, and gives the response to a writer                 |
| `dispatchStreaming()`       | runs one streaming call against an outbound stream                         |
| `getChildContainer()`       | builds the container of the call                                           |
| `getChildApplication()`     | builds the application of the call                                         |
| `bootstrapChildContainer()` | binds the child application under both contracts, and the child container  |
| `bootstrapParentServices()` | resolves the route collection in the parent, so that all calls share one   |

```php
// Once, before the server starts.
$app  = AppGrpcServer::bootstrap(new Config());
$data = $app->getContainer()->getData();

// For each call that the server receives.
AppGrpcServer::dispatch($app, $data, $call, static function (ServiceResponseContract $response): void {
    // Write the response to the wire.
});
```
