# Throwable

## Introduction

The Throwable component provides Valkyrja's exception hierarchy and error
handler. It defines a base exception contract that adds trace code generation to
PHP's native `Throwable` interface, and ships with a Whoops-based handler that
renders detailed error output for development.

## The Throwable Contract

`Valkyrja\Throwable\Contract\ValkyrjaThrowable` extends PHP's native `Throwable` and
adds one method:

```php
public function getTraceCode(): string;
```

A trace code is an MD5 hash of the exception class, the file and the line of the
throw, and each frame of the stack trace. The same error from the same code path
gets the same code each time, so you can count how often it happens, and search
the logs for it without a stack trace in front of the user.

The message and the arguments of the calls are not part of the code, because
they change from one request to the next:

```php
use Valkyrja\Throwable\Factory\ThrowableFactory;

foreach (['4821', '9137'] as $orderId) {
    try {
        $orders->cancel($orderId);
    } catch (Throwable $throwable) {
        // The same code for both orders
        $traceCode = ThrowableFactory::getTraceCode($throwable);
    }
}
```

## Exception Classes

The component provides two abstract base exceptions in
`Valkyrja\Throwable\Exception\Abstract\`:

- `ValkyrjaRuntimeException` — for errors that arise at runtime
- `ValkyrjaInvalidArgumentException` — for invalid arguments passed to methods

These classes serve as the base types from which every other component in the
framework derives its own exceptions, ensuring all framework exceptions carry a
trace code and conform to a consistent hierarchy.

## The Throwable Handler

`Valkyrja\Throwable\Handler\Contract\ThrowableHandlerContract` defines the
interface for registering a global error and exception handler:

```php
public function enable(int $errorReportingLevel = E_ALL, bool $displayErrors = false): void;
```

`enable()` registers the handler with PHP's error and exception handling system.
`ThrowableFactory::getTraceCode()` generates the trace code of any throwable.

### Whoops Integration

`WhoopsThrowableHandler` integrates with
the [Whoops](https://github.com/filp/whoops) library to produce human-readable
error output during development.

When enabled:

- **Browser requests** receive a full HTML stack trace page with
  syntax-highlighted source context, request data, and environment information.
- **AJAX requests** (detected via the `X-Requested-With` header) receive a
  structured JSON response containing the full trace.
- **Command line processes** print the error and its stack trace as plain text,
  and exit with a code other than 0.

RoadRunner and OpenSwoole workers are command line processes too, so the client
does not get the error page. Read the error in the server's log.

`FrankenPhpApp` catches an error of a request itself, so the client gets a 500 with
no body and no error page. Read the error in the error log of PHP.

Valkyrja installs `WhoopsThrowableHandler` automatically when `debugMode: true`
is set in your application configuration. In production, `debugMode` should
always be `false`. Whoops output may expose internals you do not want visible
to users.
