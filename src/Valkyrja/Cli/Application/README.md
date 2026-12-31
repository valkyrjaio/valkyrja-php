# The Cli Application

`Valkyrja\Cli\Application` boots a CLI application. It builds on the Application
component, which holds what the application of every protocol shares. The
[Application README](../../Application/README.md) covers the base config
properties, the bootstrap sequence, and the provider hierarchy.

| Class                                         | Is                                                       |
| --------------------------------------------- | -------------------------------------------------------- |
| `Kernel\Contract\ApplicationContract`         | the CLI application contract                             |
| `Kernel\Valkyrja`                             | the CLI application                                      |
| `Provider\Contract\ComponentProviderContract` | the contract of a component provider with CLI commands   |
| `Provider\CliApplicationComponentProvider`    | the components that a CLI application needs              |
| `Data\Contract\CliConfigContract`             | the CLI application config                               |
| `Data\CliConfig`                              | the default implementation of the CLI application config |
| `Entry\App`                                   | the entry class                                          |

A CLI process runs one command and exits, so it never runs in worker mode. There
is no child application, no worker base, and no entry class per runtime.

This document covers each in turn:

- [Configuration](#configuration) — the default command and the six middleware
  lists
- [The Component Provider](#the-component-provider) — how a component declares CLI
  commands
- [The Application](#the-application) — the two contracts it answers
- [Entry Point](#entry-point) — the file that the shell runs

## Configuration

`CliConfigContract` extends the shared `ConfigContract`. It adds the default
command name, and one middleware list per CLI stage. Each list names the middleware
classes that run globally at that stage. `CliConfig` implements the contract. It
repeats the [base properties](../../Application/README.md#base-properties), changes
the `providers` default to `[CliApplicationComponentProvider]`, and gives each added
property a default:

| Property                    | Default                                                                                                                           |
| --------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `defaultCommandName`        | `'list'` — the command that runs when the input names none                                                                        |
| `inputReceivedMiddleware`   | `[CheckForHelpOptionsMiddleware::class, CheckForVersionOptionsMiddleware::class, CheckGlobalInteractionOptionsMiddleware::class]` |
| `routeMatchedMiddleware`    | `[]`                                                                                                                              |
| `routeNotMatchedMiddleware` | `[CheckCommandForTypoMiddleware::class]`                                                                                          |
| `routeDispatchedMiddleware` | `[]`                                                                                                                              |
| `throwableCaughtMiddleware` | `[LogThrowableCaughtMiddleware::class, OutputThrowableCaughtMiddleware::class]`                                                   |
| `processExitingMiddleware`  | `[]`                                                                                                                              |

Warning: a list that you pass replaces the default. List a built-in again to
keep it.

Extend `CliConfig` to keep its defaults, and name the component provider of your
application:

```php
namespace App\Cli;

use App\Cli\Middleware\MaintenanceModeMiddleware;
use App\Cli\Provider\AppCliComponentProvider;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Server\Middleware\InputReceived\CheckForHelpOptionsMiddleware;
use Valkyrja\Cli\Server\Middleware\InputReceived\CheckForVersionOptionsMiddleware;
use Valkyrja\Cli\Server\Middleware\InputReceived\CheckGlobalInteractionOptionsMiddleware;

final class Config extends CliConfig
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
                new AppCliComponentProvider(),
            ],
            inputReceivedMiddleware: [
                CheckForHelpOptionsMiddleware::class,
                CheckForVersionOptionsMiddleware::class,
                CheckGlobalInteractionOptionsMiddleware::class,
                MaintenanceModeMiddleware::class,
            ],
        );
    }
}
```

A class can also implement `CliConfigContract` with no built-in parent. It then
declares every property itself.

## The Component Provider

`CliApplicationComponentProvider` names `ApplicationComponentProvider` first, and
then the CLI and Log components.

A component provider that declares CLI commands implements
`Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract`, which
extends the shared contract. Name `CliApplicationComponentProvider` first:

```php
namespace App\Cli\Provider;

use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Cli\Application\Provider\Contract\ComponentProviderContract;

final class AppCliComponentProvider implements ComponentProviderContract
{
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return [new CliApplicationComponentProvider()];
    }

    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return [new AppCliServiceProvider()];
    }

    #[Override]
    public function getCliProviders(ApplicationContract $app): array
    {
        return [new AppCliRouteProvider()];
    }

    // getEventProviders(), getHttpProviders(), getQueueProviders() and
    // getGrpcProviders() each return [].
}
```

Warning: the CLI application reads `getCliProviders()` only from a component
provider that implements Cli's `ComponentProviderContract`. A provider that
implements only the shared contract registers its services, and no command of it
reaches the CLI application. No exception reports this.

`CliApplicationComponentProvider` registers no HTTP component. A CLI application that
uses the `http:list` command, or whose commands resolve HTTP services, lists
`Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider` in its place.
That provider names `CliApplicationComponentProvider` first. List the component
providers that declare your HTTP routes too, because `http:list` reads the routes of
the CLI application itself:

```php
use Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider;
use Valkyrja\Cli\Application\Data\CliConfig;

new CliConfig(providers: [
    new CliWithHttpApplicationComponentProvider(),
    new AppHttpRouteComponentProvider(),
]);
```

## The Application

`Kernel\Contract\ApplicationContract` extends the shared `ApplicationContract`.
Its `getCliProviders()` returns the CLI route providers that the component
providers declare.

The boot registers the application under the shared contract and under Cli's
contract, and both resolve to the same object:

```php
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract;

$app = $container->getSingleton(ApplicationContract::class);

$routeProviders = $app->getCliProviders();
```

The boot also registers the config under `CliConfigContract`. Two steps of the
entry class do this work, `bindApplication()` and `bindConfig()`. An override of
either one calls its parent.

## Entry Point

`App::run()` takes a `CliConfigContract`, bootstraps the application, and
dispatches the input from `$_SERVER['argv']` through the CLI input handler:

```php
#!/usr/bin/env php
<?php

// app/bin/cli
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Entry\App;

require __DIR__ . '/../../vendor/autoload.php';

App::run(new CliConfig(
    namespace:          'App',
    dir:                __DIR__ . '/..',
    environment:        'production',
    debugMode:          false,
    timezone:           'UTC',
    key:                'your-application-key',
    applicationName:    'myapp',
    defaultCommandName: 'list',
));
```

`App::getInput()` builds the input. Override it in a subclass to change how the
framework reads the input, as
[Customizing an Entry Class](../../Application/README.md#customizing-an-entry-class)
shows.
