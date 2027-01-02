# Valkyrja — Application Structure

This document describes the files of an application that the
[application skeleton](https://github.com/valkyrjaio/valkyrja-starter-app-php)
creates, how they relate to one another, and how to add routes and services. The
skeleton also contains example code, such as models and ORM entities, that an
application does not need.

[Getting Started](GETTING_STARTED.md) explains how to create the application and
run it.

---

## File Tree

Each protocol has a directory of its own under `app/src/App/`: `Http`, `Cli`,
`Grpc`, and `Queue`. The directories have a similar shape, so this tree shows
only `Http` in full:

```
your-project/
├── composer.json
└── app/
    ├── public/
    │   ├── index.php                         # HTTP entry point
    │   └── queue.php                         # Entry point for pushed queue jobs
    ├── bin/
    │   ├── cli                               # CLI entry point
    │   ├── grpc                              # gRPC entry point
    │   └── queue                             # Queue worker entry point
    ├── resources/views/                      # View templates
    ├── storage/                              # Logs, sessions, and cached files
    └── src/App/
        ├── Throwable/Handler/
        │   └── ThrowableHandler.php          # Error handling in debug mode
        ├── Http/
        │   ├── App.php                       # Entry class
        │   ├── Config.php                    # Configuration (gitignored)
        │   ├── Config.example.php            # Template of the configuration
        │   ├── Controller/                   # Controllers
        │   ├── Data/                         # Generated data classes (gitignored)
        │   └── Provider/
        │       ├── AppHttpComponentProvider.php    # Wires the providers together
        │       ├── AppHttpDataServiceProvider.php  # Registers the generated data
        │       ├── AppHttpRouteProvider.php        # Lists controllers, holds handlers
        │       └── AppHttpServiceProvider.php      # Registers application services
        ├── Cli/
        ├── Grpc/
        └── Queue/
```

`app/bin/` also holds an entry point for each worker runtime, such as
`roadrunner-worker.php`. Each one uses an entry class of its own, such as
`App\Http\RoadRunnerApp`.

The provider names carry the protocol, so `Cli` holds
`AppCliComponentProvider`, and `Queue` holds `AppQueueComponentProvider`. `Grpc`
and `Queue` have no service provider in a new project. Add one when you register
services of your own there.

---

## Entry Points

The document root of the web server must point to `app/public/`. The server
forwards each request that matches no file to `app/public/index.php`:

```php
<?php

declare(strict_types=1);

use App\Http\App;
use App\Http\Config;

require_once __DIR__ . '/../../vendor/autoload.php';

App::run(config: new Config());
```

`app/bin/cli` does the same with `App\Cli\App` and `App\Cli\Config`. They extend
`Valkyrja\Cli\Application\Entry\App` and
`Valkyrja\Cli\Application\Data\CliConfig`.

---

## Entry Class

`App\Http\App` extends the entry class of the framework,
`Valkyrja\Http\Application\Entry\App`. It replaces the throwable handler of the
framework with the one of the application:

```php
use App\Throwable\Handler\ThrowableHandler;
use Override;
use Valkyrja\Http\Application\Entry\App as HttpApp;
use Valkyrja\Throwable\Handler\Contract\ThrowableHandlerContract;

final class App extends HttpApp
{
    #[Override]
    public static function defaultExceptionHandler(): void
    {
        new ThrowableHandler()->enable(displayErrors: true);
    }

    #[Override]
    public static function getThrowableHandler(): ThrowableHandlerContract
    {
        return new ThrowableHandler();
    }
}
```

The framework calls both methods only when `debugMode` is `true`. The `enable()`
method of `App\Throwable\Handler\ThrowableHandler` is empty in a new project.
Write your own error handling there, or remove the method to use
[Whoops](https://github.com/filp/whoops).

---

## Configuration

Git ignores `Config.php`, so a value of one environment is not committed.
Composer copies `Config.example.php` to `Config.php` when `Config.php` does not
exist. Put a default that every environment needs in `Config.example.php`.

`Config` extends the config class of its protocol, such as
`Valkyrja\Http\Application\Data\HttpConfig`, and passes the values to its
constructor:

```php
use App\Http\Provider\AppHttpComponentProvider;
use Valkyrja\Http\Application\Data\HttpConfig;

final class Config extends HttpConfig
{
    public function __construct()
    {
        parent::__construct(
            dir: __DIR__ . '/../../..',
            debugMode: true,
            key: 'some_secret_app_key',
            dataPath: 'src/App/Http/Data',
            dataNamespace: 'App\\Http\\Data',
            providers: [
                new AppHttpComponentProvider(),
            ],
            callbacks: [
                [AppHttpComponentProvider::class, 'publish'],
            ],
        );
    }
}
```

- **`key`** — the secret key of the application. Replace the value of the example
  with a random one, such as the output of `bin2hex(random_bytes(32))`.
- **`providers`** — the component providers to load. An application lists its own
  component provider, and that provider names the components of the framework.
- **`callbacks`** — callables that the framework calls with the application
  before it loads the container data.
- **`dataPath`** and **`dataNamespace`** — where Sindri writes the generated data
  classes, and their namespace.

The [Application component](Application/README.md) describes every property.

---

## Providers

### Component Provider

`AppHttpComponentProvider` is the single place that connects the application to
the framework. Each method returns the providers of one concern:

| Method                    | What it returns                                                 |
| ------------------------- | --------------------------------------------------------------- |
| `getComponentProviders()` | The components of the framework that the application depends on |
| `getContainerProviders()` | The service providers                                           |
| `getEventProviders()`     | The listener providers                                          |
| `getHttpProviders()`      | The HTTP route providers                                        |
| `getCliProviders()`       | The CLI route providers                                         |
| `getGrpcProviders()`      | The gRPC route providers                                        |
| `getQueueProviders()`     | The queue route providers                                       |

The class implements the contract of its protocol,
`Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract`. A
component provider with routes of two protocols implements the contract of each
one. `AppCliComponentProvider` implements
`Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract`, and the
HTTP contract too, because it also returns an HTTP route provider.

Warning: the HTTP, CLI and gRPC applications ignore the routes of a component
provider that implements only the shared
`Valkyrja\Application\Provider\Contract\ComponentProviderContract`. No exception
reports this.

A method with nothing to add returns an empty array. In `AppHttpComponentProvider`,
three methods return providers:

```php
#[Override]
public function getComponentProviders(ApplicationContract $app): array
{
    return [
        new HttpApplicationComponentProvider(),
    ];
}

#[Override]
public function getContainerProviders(ApplicationContract $app): array
{
    return [
        new AppHttpDataServiceProvider(),
        new AppHttpServiceProvider(),
    ];
}

#[Override]
public function getHttpProviders(ApplicationContract $app): array
{
    return [
        new AppHttpRouteProvider(),
    ];
}
```

`HttpApplicationComponentProvider` loads the components that an HTTP application
needs. To use another component, add its component provider to
`getComponentProviders()`.

`AppCliComponentProvider` also returns `AppHttpRouteProvider` from
`getHttpProviders()`, so that commands can read the HTTP routes. List an HTTP route
provider that you add in both classes.

Each component provider of the application also holds the callback that
`callbacks` names. The callback chooses the container data. Debug mode collects
the data from the providers, and production uses the generated class:

```php
public static function publish(ApplicationContract $app): void
{
    $container = $app->getContainer();

    if ($app->getDebugMode()) {
        ContainerServiceProvider::publishData(container: $container);

        return;
    }

    AppHttpDataServiceProvider::publishContainerData(container: $container);
}
```

### Service Provider

`AppHttpServiceProvider` registers the services of the application, such as its
controllers. `publishers()` maps each service to the method that creates it:

```php
final class AppHttpServiceProvider implements ServiceProviderContract
{
    public static function publishHomeController(ContainerContract $container): void
    {
        $container->setSingleton(
            HomeController::class,
            new HomeController(
                $container->getSingleton(ServerRequestContract::class),
                $container->getSingleton(ResponseFactoryContract::class)
            )
        );
    }

    #[Override]
    public function publishers(): array
    {
        return [
            HomeController::class => [self::class, 'publishHomeController'],
        ];
    }
}
```

### Route Provider

`AppHttpRouteProvider` lists the controllers whose attributes declare routes. It
also holds the handlers of those routes. `getRoutes()` returns the routes that you
build without attributes:

```php
final class AppHttpRouteProvider implements HttpRouteProviderContract
{
    public static function textHandler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        return HomeController::text();
    }

    #[Override]
    public function getControllerClasses(): array
    {
        return [
            HomeController::class,
        ];
    }

    #[Override]
    public function getRoutes(): array
    {
        return [];
    }
}
```

### Data Service Provider

`AppHttpDataServiceProvider` registers the generated data classes. Each protocol
has container data, event data, and the routing data of that protocol. `Cli`
also has the HTTP routing data, because some commands read the HTTP routes.

---

## Generated Data

[Sindri](https://github.com/valkyrjaio/sindri-php) generates the classes in each
`Data/` directory from the providers:

```bash
# Generate the data of every protocol
composer sindri-generate

# Generate the data of one protocol
vendor/bin/sindri data:generate app/src/App/Http/Config.php
```

Git ignores the generated classes. Composer copies an `.example.php` class, which
holds no data, for each one that does not exist. Generate the classes for each
deployment, before you set `debugMode` to `false`.

With `debugMode: true`, the application does not use the generated classes, so
you do not generate them during development.

---

## Adding a Route

1. Create a controller that extends `App\Http\Controller\Abstract\Controller`.
   Declare the route with a `#[Route]` attribute, and name its handler with a
   `#[Handler]` attribute:

   ```php
   <?php

   declare(strict_types=1);

   namespace App\Http\Controller;

   use App\Http\Controller\Abstract\Controller;
   use App\Http\Provider\AppHttpRouteProvider;
   use Valkyrja\Http\Message\Response\Contract\TextResponseContract;
   use Valkyrja\Http\Message\Response\TextResponse;
   use Valkyrja\Http\Routing\Attribute\Route;
   use Valkyrja\Http\Routing\Attribute\Route\Handler;

   class GreetingController extends Controller
   {
       #[Route(path: '/greeting/hello', name: 'greeting.hello')]
       #[Handler([AppHttpRouteProvider::class, 'greetingHelloHandler'])]
       public function hello(): TextResponseContract
       {
           return new TextResponse('Hello!');
       }
   }
   ```

2. Add the handler to `AppHttpRouteProvider`. It gets the controller from the
   container and calls the method:

   ```php
   public static function greetingHelloHandler(ContainerContract $container, RouteContract $route): ResponseContract
   {
       return $container->getSingleton(GreetingController::class)->hello();
   }
   ```

3. Add `GreetingController::class` to `getControllerClasses()` in
   `AppHttpRouteProvider`.
4. Register the controller in `publishers()` in `AppHttpServiceProvider`, in the
   same way as `HomeController`.

With `debugMode: true`, the route works at once. With `debugMode: false`, generate
the data again first.

A command works in the same way, in `app/src/App/Cli/Command/`, with the
attributes of `Valkyrja\Cli\Routing\Attribute`, `AppCliRouteProvider`, and
`AppCliServiceProvider`.

---

## Bootstrap Flow

```
app/public/index.php
└── App::run(config: new Config())
    ├── AppHttpComponentProvider::publish() chooses the container data
    │   ├── debug mode → collected from the component providers
    │   └── production → App\Http\Data\AppContainerData
    └── the router matches the request → handler → controller → response
```

[Request Lifecycle](LIFECYCLE.md) describes each step.
