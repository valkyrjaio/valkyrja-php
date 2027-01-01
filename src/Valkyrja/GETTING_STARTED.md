# Getting Started

## Installation

The fastest way to start a new Valkyrja project is via Composer's
`create-project` command:

```bash
composer create-project valkyrja/application your-project
cd your-project
```

This clones the application skeleton and installs all dependencies. It also
copies the configuration example files into their working counterparts. These
config files are environment-specific and are excluded from version control by
default — whether you commit them is your choice. The power of Valkyrja's
configuration model lies in being able to maintain a distinct, typed config class
per environment and generate a data cache tailored to each one.

## Configuration

Valkyrja is configured through **typed PHP classes**, not `.env` files or flat
array files. Your application's configuration lives in PHP objects with typed
constructor parameters and sensible defaults.

Each protocol has its own config class. After installation, the config class for
HTTP is in `app/src/App/Http/Config.php`, and the config class for the CLI is in
`app/src/App/Cli/Config.php`. The first extends
`Valkyrja\Http\Application\Data\HttpConfig`, and the second extends
`Valkyrja\Cli\Application\Data\CliConfig`.

Because configuration is plain PHP, it can contain any logic you need. Reading
from environment variables, PHP ini values, deployment secrets, or computed
values is straightforward:

```php
use Valkyrja\Http\Application\Data\HttpConfig;

new HttpConfig(
    dir:         __DIR__,
    environment: $_ENV['APP_ENV'] ?? 'production',
    debugMode:   ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
    key:         $_ENV['APP_KEY'] ?? '',
);
```

If most of your configuration is shared across environments, a single config
class reading a handful of environment-specific values is sufficient. If
environments diverge significantly, maintain separate config classes and
generate a distinct data cache for each.

## The Data Cache

For production deployments, [Sindri](https://github.com/valkyrjaio/sindri-php)
can generate data cache classes that capture the fully resolved container and
routing state from your configuration. With this cache active, the framework
skips all provider registration, service binding, and route collection on every
request — the container is populated in a single step from the pre-generated
file.

Generate the cache for each deployment. Git ignores the generated classes, and
the skeleton does not start with `debugMode: false` until you generate them:

```bash
# Generate the data cache of every protocol
composer sindri-generate

# Generate the data cache of one protocol
vendor/bin/sindri data:generate app/src/App/Http/Config.php
```

Sindri is a development dependency of the application skeleton. Generate the
cache before you install the production dependencies.

Set `debugMode: true` in your config during development. The skeleton then loads
everything from the providers and reflects code changes immediately. A new
project starts with `debugMode: true`. For production, generate the cache and set
`debugMode` to `false`.

## Directory Structure

A standard Valkyrja application is contained within the `app/` directory:

```
app/
  bin/
    cli                  # CLI entry point
  public/
    index.php            # HTTP entry point
    queue.php            # HTTP entry point for pushed queue jobs
  src/
    App/
      Cli/               # CLI config, commands, and providers
        Data/            # Generated data cache classes (gitignored by default)
      Http/              # HTTP config, controllers, and providers
        Data/            # Generated data cache classes (gitignored by default)
```

The skeleton has a directory of the same shape for gRPC and for queues.

The framework itself lives in `vendor/valkyrja/valkyrja`. Your application
code — providers, controllers, commands, events — lives wherever you choose,
namespaced however you prefer. Valkyrja imposes no directory structure on your
own code.

## Running the Application

**For HTTP**, point your web server's document root at `app/public/`. Any web
server that can serve PHP works — Nginx, Apache, FrankenPHP, Caddy. The
`index.php` file handles all incoming requests via a single entry point.

**For CLI**, invoke commands directly:

```bash
# List all available commands (default when no command name is given)
php app/bin/cli

# Run a specific command
php app/bin/cli <command-name>

# Get help for a specific command
php app/bin/cli help --command=<command-name>
```

## Debug Mode

Set `debugMode: true` in your configuration during development. The application
skeleton then bypasses the data cache, so components always load fresh from
providers. The entry class also enables its throwable handler. Some components
read the value too. For example, Orka compiles each view template again.

The entry classes of the framework use [Whoops](https://github.com/filp/whoops),
which renders full stack traces in the browser. The skeleton uses its own
`App\Throwable\Handler\ThrowableHandler` instead. Its `enable()` method is empty,
so PHP reports an HTTP error until you add your own handling there. The CLI
prints its own report for an error in a command.

Never run `debugMode: true` in production. Beyond the performance difference,
the error output may expose internals you do not want visible to users.

## What Comes Next

With your application running, the concepts worth understanding in order are:

- **The Application** — how the bootstrap sequence works and how components are
  loaded
- **The Container** — how services are registered, resolved, and cached
- **HTTP Routing & Middleware** — how requests are matched to handlers and
  filtered through the pipeline
- **CLI Routing & Commands** — how commands are defined, parameterised, and
  dispatched
- **Event Dispatching** — how components communicate without direct coupling
