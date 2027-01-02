# The Queue Application

`Valkyrja\Queue\Application` boots a queue application. It builds on the Application
component, which holds what the application of every protocol shares. The
[Application README](../../Application/README.md) covers the base config
properties, the bootstrap sequence, and the provider hierarchy.

| Class                                         | Is                                                         |
| --------------------------------------------- | ---------------------------------------------------------- |
| `Kernel\Contract\ApplicationContract`         | the queue application contract                             |
| `Kernel\Valkyrja`                             | the queue application                                      |
| `Kernel\ChildApplication`                     | the queue application of one job                           |
| `Provider\Contract\ComponentProviderContract` | the contract of a component provider with queue routes     |
| `Provider\QueueApplicationComponentProvider`  | the components that a queue application needs              |
| `Data\Contract\QueueConfigContract`           | the queue application config                               |
| `Data\QueueConfig`                            | the default implementation of the queue application config |
| `Entry\App`                                   | the entry class for one job                                |
| `Entry\PushApp`                               | the entry class for one job that a broker sends over HTTP  |
| `Entry\Abstract\App`                          | the boot steps that every queue entry class shares         |
| `Entry\Abstract\WorkerApp`                    | the base of an entry class that runs many jobs             |
| `Entry\Abstract\PullApp`                      | the base of an entry class that polls a processor          |
| `Entry\Abstract\InternalApp`                  | the base of an entry class for a client in this process    |
| `Entry\<Processor>\<Processor>App`            | one entry class for each processor that a worker polls     |

This document covers each in turn:

- [Configuration](#configuration) — the seven middleware lists
- [The Component Provider](#the-component-provider) — how a component declares queue
  routes
- [The Application](#the-application) — the two contracts it answers
- [Entry Points](#entry-points) — one job, a pushed job, a worker, and a client in
  this process
- [Serving Many Jobs From One Process](#serving-many-jobs-from-one-process) — the
  worker base class

## Configuration

`QueueConfigContract` extends the shared `ConfigContract`. It adds one list per queue
stage. Each list names the middleware classes that run globally at that stage.
`QueueConfig` implements the contract. It repeats the
[base properties](../../Application/README.md#base-properties), changes the
`providers` default to `[QueueApplicationComponentProvider]`, and gives each other
property a default:

| Property                    | Default                                                                              |
| --------------------------- | ------------------------------------------------------------------------------------ |
| `jobReceivedMiddleware`     | `[]`                                                                                 |
| `routeMatchedMiddleware`    | `[]`                                                                                 |
| `routeNotMatchedMiddleware` | `[]`                                                                                 |
| `routeDispatchedMiddleware` | `[]`                                                                                 |
| `throwableCaughtMiddleware` | `[LogThrowableCaughtMiddleware::class, RetryPolicyThrowableCaughtMiddleware::class]` |
| `settlingResultMiddleware`  | `[]`                                                                                 |
| `resultSettledMiddleware`   | `[]`                                                                                 |

Warning: a list that you pass replaces the default. List
`RetryPolicyThrowableCaughtMiddleware` again, or the retry policy stops running.

The config names no processor. A [client config](../README.md#client-configuration)
holds the connection of each one.

Extend `QueueConfig` to keep its defaults, and name the component provider of your
application:

```php
namespace App\Queue;

use App\Queue\Middleware\RequireTenantAttributeMiddleware;
use App\Queue\Provider\AppQueueComponentProvider;
use Valkyrja\Queue\Application\Data\QueueConfig;

final class Config extends QueueConfig
{
    public function __construct()
    {
        parent::__construct(
            namespace:             'App',
            dir:                   __DIR__ . '/../..',
            providers:             [new AppQueueComponentProvider()],
            jobReceivedMiddleware: [RequireTenantAttributeMiddleware::class],
        );
    }
}
```

## The Component Provider

`QueueApplicationComponentProvider` names the components that every queue application
needs: the container, events, the queue message, client, middleware, routing and
server components, and the log. It has no view, because a job renders no template.

A component provider that declares queue routes implements
`Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract`, which
extends the shared contract. Name `QueueApplicationComponentProvider` first:

```php
namespace App\Queue\Provider;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Queue\Application\Provider\QueueApplicationComponentProvider;

final class AppQueueComponentProvider implements ComponentProviderContract
{
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return [new QueueApplicationComponentProvider()];
    }

    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return [new AppQueueServiceProvider()];
    }

    #[Override]
    public function getQueueProviders(ApplicationContract $app): array
    {
        return [new AppQueueRouteProvider()];
    }

    // getEventProviders(), getCliProviders(), getHttpProviders() and
    // getGrpcProviders() each return [].
}
```

Warning: the queue application reads `getQueueProviders()` only from a component
provider that implements Queue's `ComponentProviderContract`. A provider that
implements only the shared contract registers its services, and no route of it
reaches the queue application. No exception reports this.

## The Application

`Kernel\Contract\ApplicationContract` extends the shared `ApplicationContract`.
Its `getQueueProviders()` returns the queue route providers that the component
providers declare.

The boot registers the application under the shared contract and under Queue's
contract, and both resolve to the same object:

```php
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract;

$app = $container->getSingleton(ApplicationContract::class);

$routeProviders = $app->getQueueProviders();
```

The boot also registers the config under `QueueConfigContract`. Two steps of the
entry class do this work, `bindApplication()` and `bindConfig()`. An override of
either one calls its parent.

## Entry Points

A job reaches an application in several ways, and each way has an entry class. The
[Queue README](../README.md#entry-points) lists the entry class of each processor,
and how each one settles a job.

### One Job

`App::run()` bootstraps the application, runs one job, and returns. It settles
nothing with a processor. Use it for a job that you run once, and in a test. A host
that runs many jobs pays for a full boot on each one, so use a worker there.

### A Worker

`PullApp` is the loop that takes one job at a time from a processor. It extends
`WorkerApp`. The class is abstract, because each processor has its own way to
connect, to receive, and to settle. An entry class such as
`Valkyrja\Queue\Application\Entry\Redis\RedisApp` implements `connect()`,
`receive()`, `disconnect()` and `settle()`, and inherits the loop.

The config of a redis worker extends `QueueConfig` for `QueueConfigContract`,
and it implements `QueueRedisClientConfigContract` to name the server and this
worker's own slot:

```php
// app/src/Queue/WorkerConfig.php
namespace App\Queue;

use App\Queue\Provider\AppQueueComponentProvider;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Client\Data\Contract\QueueRedisClientConfigContract;

final class WorkerConfig extends QueueConfig implements QueueRedisClientConfigContract
{
    /**
     * @param non-empty-string $dir                        The base path of the application
     * @param non-empty-string $queueRedisClientWorkerName The name of this worker's slot
     * @param non-empty-string $queueRedisClientHost       The host to connect to
     * @param non-empty-string $queueRedisClientQueue      The list key jobs are pushed onto
     */
    public function __construct(
        string $dir,
        public string $queueRedisClientWorkerName = 'default',
        public string $queueRedisClientHost = '127.0.0.1',
        public int $queueRedisClientPort = 6379,
        public string $queueRedisClientPrefix = '',
        public string $queueRedisClientQueue = 'queues:default',
    ) {
        parent::__construct(
            dir:       $dir,
            providers: [new AppQueueComponentProvider()],
        );
    }
}
```

```php
// app/bin/queue
use App\Queue\WorkerConfig;
use Valkyrja\Queue\Application\Entry\Redis\RedisApp;

require __DIR__ . '/../vendor/autoload.php';

// The slot name is what keeps one worker's in-flight list to itself
RedisApp::run(new WorkerConfig(
    dir: __DIR__ . '/..',
    queueRedisClientWorkerName: (string) ($_SERVER['WORKER_NAME'] ?? 'worker.1'),
));
```

Warning: every process started from that script needs its own
`queueRedisClientWorkerName` — a pod ordinal, a supervisor slot number. A plain
`QueueConfig` implements no Redis config contract, so the framework falls back
to one default name, and a fleet sharing a name hands one worker's running job
back to the queue when another restarts. [Client Configuration](../README.md#client-configuration)
has the shape of the config and the full rule.

### A Job That a Broker Pushes

`PushApp` answers a broker that delivers a job over HTTP. It maps the request onto a
job, runs it, and returns the outcome as the response status. It is the one class of
Queue that uses Http.

### A Client in This Process

`InternalApp` runs each job that a client holds in this process. A `SyncClient` or a
`DeferredClient` pushes the job, and a test feeds the jobs of an `InMemoryClient`.
The class is abstract. Extend it, and return the queue config from `getConfig()`:

```php
namespace App\Queue;

use Override;
use Valkyrja\Queue\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Queue\Application\Entry\Abstract\InternalApp;

final class AppInternalQueue extends InternalApp
{
    #[Override]
    public static function getConfig(): QueueConfigContract
    {
        return new Config();
    }
}
```

The client boots the queue application on the first job, and it runs every later job
in a fresh child container. The entry restores the base path and the timezone of the
host after each step, and it leaves the exception handler of the host in place.

## Serving Many Jobs From One Process

`WorkerApp` bootstraps the application once, and it gives each job a child
application of its own. The
[Persistent Worker Lifecycle](../../Application/README.md#persistent-worker-lifecycle)
describes the isolation that every worker shares.

| Method                      | Does                                                                       |
| --------------------------- | -------------------------------------------------------------------------- |
| `bootstrap()`               | boots the parent application once, and resolves the services that it holds |
| `handle()`                  | runs one job in a child container of its own                               |
| `handleJob()`               | runs the job through the stages, and settles the outcome                   |
| `settle()`                  | gives the outcome to the processor                                         |
| `getChildContainer()`       | builds the container of the job                                            |
| `getChildApplication()`     | builds the application of the job                                          |
| `bootstrapChildContainer()` | binds the child application under both contracts, and the child container  |
| `bootstrapParentServices()` | resolves the route collection in the parent, so that all jobs share one    |
