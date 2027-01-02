# HTTP

The HTTP component matches an incoming request to a handler and runs middleware
around every phase of the dispatch. The request and response classes follow the
shape of PSR-7, but they do not implement the `Psr\Http\Message\*` interfaces.
The middleware pipeline is Valkyrja's own; the component does not use PSR-15
internally. The [PSR compatibility](#psr-compatibility) section lists the
bridges to code that expects the PSR interfaces.

The component has six parts:

- **`Http\Message`** — the request, response, URI, stream, header, and file
  classes.
- **`Http\Routing`** — the route attributes, the collector, the matcher, the URL
  generator, and the contracts and the handlers of the route stages.
- **`Http\Middleware`** — the contracts and the handlers of the other
  stages of the pipeline.
- **`Http\Server`** — the request handler, the entry point services, and the
  built-in middleware.
- **`Http\Struct`** — enum-based request validation and response shaping.
- **`Http\Client`** — an outbound HTTP client behind one contract.

## Configuration and entry point

The `HttpConfig` class holds the core configuration as constructor arguments,
and every argument has a default. Two features read extra config contracts
that an `HttpConfig` subclass implements: the cache directory for
[response caching](#response-caching) and the default
[HTTP client](#the-http-client). `App::run()` is the entry point:

```php
// public/index.php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\App;

App::run(new HttpConfig(
    namespace:   'App',
    dir:         __DIR__,
    environment: 'production',
    debugMode:   false,
    timezone:    'UTC',
    key:         'your-application-key',
));
```

The example spells out the arguments that an application commonly sets, and
some shown values equal the constructor defaults. Pass a named argument to set
a value, and omit the arguments you do not change. Convention: hold your
application's real values in the config object. Create one config file per
environment, or read the values from an env file in your own bootstrap. The
constructor defaults are generic placeholders.

Every constructor argument, with its default and what it does:

| Property                 | Default                                    | What it does                                                                                                                       |
| ------------------------ | ------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------- |
| `namespace`              | `'App'`                                    | The application's root namespace                                                                                                   |
| `dir`                    | `__DIR__`                                  | The application's root directory — set it explicitly                                                                               |
| `version`                | framework version                          | The application's version string                                                                                                   |
| `environment`            | `'production'`                             | The environment name                                                                                                               |
| `debugMode`              | `false`                                    | Enables the Whoops handler and fresh route collection (see [debug mode](#the-route-collection-and-debug-mode))                     |
| `timezone`               | `'UTC'`                                    | PHP's default timezone, set by `start()`                                                                                           |
| `key`                    | `''`                                       | The application secret — no default, so set it                                                                                     |
| `dataPath`               | `'App/Provider/Data'`                      | Names the location of generated data classes; the framework does not read this property                                            |
| `dataNamespace`          | `'App\\Provider\\Data'`                    | Names the namespace of generated data classes; the framework does not read this property                                           |
| `applicationName`        | `'valkyrja'`                               | The application's name                                                                                                             |
| `providers`              | `[new HttpApplicationComponentProvider()]` | The `ComponentProviderContract` instances to boot                                                                                  |
| `callbacks`              | `[]`                                       | Callables the application runs at boot, each `callable(ApplicationContract): void`                                                 |
| the `*Middleware` arrays | `[]`, except the stages with built-ins     | The global pipeline, one array per stage — the defaults are in [registering middleware globally](#registering-middleware-globally) |

Warning: the `providers` argument replaces the default list. When you pass
your own list, include `HttpApplicationComponentProvider` in it. The
[Http Application README](Application/README.md) covers the HTTP application and
its entry points. The
[Application README](../Application/README.md#configuration) covers the shared
properties in depth, and its
[Your Own Config Class](../Application/README.md#your-own-config-class)
section covers the custom config class. The built-in `HttpConfig` is one way
to start, not the only way. `App::run()` accepts any `HttpConfigContract`.

`App::run()` boots the application, builds a `ServerRequest` from the
superglobals with `RequestFactory::fromGlobals()`, resolves the
`RequestHandlerContract` from the container, and runs the request through it.

## Routing

### Route providers

A route provider implements `HttpRouteProviderContract`. It returns a list of
controller classes to reflect on, a list of pre-built route objects, or both:

```php
use Override;
use Valkyrja\Http\Routing\Provider\Contract\HttpRouteProviderContract;

class UserRouteProvider implements HttpRouteProviderContract
{
    #[Override]
    public function getControllerClasses(): array
    {
        return [UserController::class];
    }

    #[Override]
    public function getRoutes(): array
    {
        return [];
    }
}
```

The `AttributeRouteCollector` reflects on each controller class and collects the
routes that its `#[Route]` attributes declare. The `Processor` prepares each
pre-built route from `getRoutes()`. Choose by how the route is written:

- **`getControllerClasses()`** — the route lives as an attribute on the
  controller method. This is the common path for application controllers,
  because the route and the code it serves sit together.
- **`getRoutes()`** — the route is built in code as a data object. Use this
  when a route has no controller class, or when another system generates the
  routes.

A component provider returns the route providers from its `getHttpProviders()`
method. It implements Http's `ComponentProviderContract`, because the HTTP
application reads the method from no other provider:

```php
use Override;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Provider\Contract\ComponentProviderContract;

class AppComponentProvider implements ComponentProviderContract
{
    #[Override]
    public function getComponentProviders(ApplicationContract $app): array
    {
        return [];
    }

    #[Override]
    public function getContainerProviders(ApplicationContract $app): array
    {
        return [new UserServiceProvider()];
    }

    #[Override]
    public function getEventProviders(ApplicationContract $app): array
    {
        return [];
    }

    #[Override]
    public function getCliProviders(ApplicationContract $app): array
    {
        return [];
    }

    #[Override]
    public function getHttpProviders(ApplicationContract $app): array
    {
        return [new UserRouteProvider()];
    }

    #[Override]
    public function getQueueProviders(ApplicationContract $app): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGrpcProviders(ApplicationContract $app): array
    {
        return [];
    }
}
```

The `getContainerProviders()` method returns the service providers that bind
the controllers and the middleware in the container.
[Pre-built routes](#pre-built-routes-from-getroutes) defines
`UserServiceProvider`. The `providers` array of `HttpConfig` lists the
component provider:

```php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Provider\HttpApplicationComponentProvider;

$config = new HttpConfig(
    providers: [
        new HttpApplicationComponentProvider(),
        new AppComponentProvider(),
    ],
);
```

### Pre-built routes from getRoutes()

A static route is a `Route` data object. A dynamic route is a `DynamicRoute`
data object with `Parameter` data objects. Pass `regex: ''`. The `Processor`
builds the full match regex from the path and the parameters:

```php
use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Provider\Contract\HttpRouteProviderContract;

class UserRouteProvider implements HttpRouteProviderContract
{
    #[Override]
    public function getControllerClasses(): array
    {
        return [];
    }

    #[Override]
    public function getRoutes(): array
    {
        return [
            new Route(
                path: '/users',
                name: 'users.index',
                handler: [self::class, 'indexHandler'],
            ),
            new DynamicRoute(
                path: '/users/{id}',
                name: 'users.show',
                regex: '',
                parameters: [new Parameter(name: 'id', regex: Regex::ID)],
                handler: [self::class, 'showHandler'],
            ),
        ];
    }

    public static function indexHandler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        return $container->get(UserController::class)->index();
    }

    public static function showHandler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        /** @var DynamicRouteContract $route */
        $id = (int) $route->getParameter('id')->getValue();

        return $container->get(UserController::class)->show($id);
    }
}
```

The handlers resolve `UserController` with `ContainerContract::get()`, and
`get()` throws `ContainerInvalidReferenceException` for an id that no binding
resolves. A service provider binds the controller:

```php
use Override;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Provider\Contract\ServiceProviderContract;

class UserServiceProvider implements ServiceProviderContract
{
    #[Override]
    public function publishers(): array
    {
        return [
            UserController::class => [self::class, 'publishUserController'],
        ];
    }

    public static function publishUserController(ContainerContract $container): void
    {
        $container->setSingleton(
            UserController::class,
            new UserController()
        );
    }
}
```

Return the provider from `getContainerProviders()` in the
[component provider](#route-providers). The
[Container README](../Container/README.md#service-providers) covers the
service provider pattern in depth.

Both constructors take the same optional arguments as the `#[Route]`
attribute: `requestMethods`, the five per-route middleware arrays,
`requestStruct`, and `responseStruct`.

### Attribute routes

Declare a route with the `#[Route]` attribute on a controller method. The
attribute is repeatable, and the default request methods are `HEAD` and `GET`:

```php
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Handler;

class UserController
{
    #[Route(path: '/users', name: 'users.index')]
    #[Handler([UserRouteProvider::class, 'indexHandler'])]
    public function index(): ResponseContract
    {
        return new JsonResponse(['users' => []]);
    }

    #[Route(path: '/users', name: 'users.store', requestMethods: [RequestMethod::POST])]
    #[Handler([UserRouteProvider::class, 'storeHandler'])]
    public function store(): ResponseContract
    {
        return new JsonResponse([], StatusCode::CREATED);
    }
}
```

The attribute declares the route. It does not make the framework call the
routed method. The route's [handler](#route-handlers) makes that call. Each
route needs its own handler. The collector rejects an attributed route that
names none. Wire the handler with `#[Handler]`, as every routed method
in this README does. The named handlers follow the `indexHandler` and
`showHandler` pattern from
[pre-built routes](#pre-built-routes-from-getroutes). A handler reads the
matched values from the route and calls the routed method with them.

Stack the attribute to serve several paths from one method. Each attribute
declares its own route with its own name:

```php
#[Route(path: '/', name: 'home')]
#[Route(path: '/welcome', name: 'welcome')]
#[Handler([HomeRouteProvider::class, 'homeHandler'])]
public function home(): ResponseContract
{
    return new JsonResponse(['message' => 'Welcome']);
}
```

Every other attribute on the method applies to all routes that the method
declares. Give a route its own configuration through that route's own
arguments.

### Route handlers

Every route has a handler with the signature
`callable(ContainerContract $container, RouteContract $route): ResponseContract`.
An attribute takes the handler as a `[$class, $method]` pair, and PHP accepts
that pair as a `callable` only for a public static method, so a handler named
in an attribute is public and static. The handler resolves the controller with
`ContainerContract::get()` and calls it. `get()` returns the registered service, and it throws
`ContainerInvalidReferenceException` when nothing registered the id, so every
controller that a handler resolves needs a service registration.
[Pre-built routes](#pre-built-routes-from-getroutes) shows the provider that
binds `UserController`. Each route needs its own handler. The collector
throws `HttpRoutingNoRouteHandlerException` for an attributed route that
names none, and the message names the class and the method. Wire a handler
with `#[Handler([UserRouteProvider::class, 'showHandler'])]` on the
routed method, or pass the `handler` argument of `#[Route]` directly:

```php
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Handler;

#[Route(path: '/users', name: 'users.index')]
#[Handler([UserRouteProvider::class, 'indexHandler'])]
public function index(): ResponseContract
{
    return new JsonResponse(['users' => []]);
}
```

The matched path values live on the route's `Parameter` objects. The handler
reads a value from the route:

```php
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;

public static function showHandler(ContainerContract $container, RouteContract $route): ResponseContract
{
    /** @var DynamicRouteContract $route */
    $id = (int) $route->getParameter('id')->getValue();

    return $container->get(UserController::class)->show($id);
}
```

A generated data class can export an array-callable handler; it cannot export a
closure. Prefer array callables for routes that the data cache stores.

### Dynamic routes and parameters

A path with a `{param}` segment becomes a dynamic route. The
`Valkyrja\Http\Routing\Attribute\Parameter` attribute declares the regex and an
optional cast for each parameter. Place it on the method:

```php
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Constant\Regex;

#[Route(path: '/articles/{slug}', name: 'articles.show')]
#[Parameter(name: 'slug', regex: Regex::SLUG)]
#[Handler([ArticleRouteProvider::class, 'showHandler'])]
public function show(string $slug): ResponseContract
{
    return new JsonResponse(['slug' => $slug]);
}
```

Or place it on the PHP parameter itself. Both spots collect the same way:

```php
#[Route(path: '/articles/{slug}', name: 'articles.show')]
#[Handler([ArticleRouteProvider::class, 'showHandler'])]
public function show(
    #[Parameter(name: 'slug', regex: Regex::SLUG)]
    string $slug
): ResponseContract {
    return new JsonResponse(['slug' => $slug]);
}
```

`#[Parameter]` is not repeatable, so a method takes one method-level
`#[Parameter]` at most. For a path with several parameters, place one
attribute on each PHP parameter, or use `#[DynamicRoute]`. The path
`/{year}/{month}` is one example.

The `#[DynamicRoute]` attribute declares the parameters inline instead. Its
`parameters` argument is required and takes `Parameter` data objects:

```php
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Routing\Attribute\DynamicRoute;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Parameter;

#[DynamicRoute(
    path: '/users/{id}',
    name: 'users.delete',
    parameters: [new Parameter(name: 'id', regex: Regex::ID)],
    requestMethods: [RequestMethod::DELETE],
)]
#[Handler([UserRouteProvider::class, 'deleteHandler'])]
public function delete(int $id): ResponseContract
{
    return new JsonResponse(['id' => $id]);
}
```

#### Parameter casts

A matched value is a string. A cast converts it before the handler runs. Pass a
`Cast` with a `CastType` case:

```php
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Enum\CastType;

#[Route(path: '/users/{id}', name: 'users.show')]
#[Parameter(name: 'id', regex: Regex::ID, cast: new Cast(CastType::int))]
#[Handler([UserRouteProvider::class, 'showHandler'])]
public function show(int $id): ResponseContract
{
    return new JsonResponse(['id' => $id]);
}
```

With the cast above, `$route->getParameter('id')->getValue()` returns an `int`,
so the handler drops its own `(int)` conversion. `CastType` has cases for
`string`, `int`, `float`, `bool`, `array`, `object`, `json`, and more. A `Cast`
with `convert: false` returns the framework's type wrapper object instead of
the raw value.

`Matcher` asks the container for the type that `Cast::$type` names, so the
matcher takes the container. `HttpRoutingServiceProvider` passes it, and a
`Router` that builds its own matcher passes the container it holds.

Warning: register a cast type with `bind`. The matcher calls `getService()`,
which reads only a service binding, so an alias and an instance that
`setSingleton` holds each raise `ContainerInvalidReferenceException` out of
`match()`. `TypeServiceProvider` binds every type that `CastType` names, and
`HttpRoutingComponentProvider` returns the type component, so a `CastType` cast
needs no further registration. See
[the type component](../Type/README.md) for the binding rules of a cast type.

#### Optional parameters and defaults

Mark the segment with `?` and the parameter with `isOptional: true`. The
matcher uses `default` when the segment is absent:

```php
#[Route(path: '/articles/{page?}', name: 'articles.list')]
#[Parameter(name: 'page', regex: Regex::NUM, isOptional: true, default: '1')]
#[Handler([ArticleRouteProvider::class, 'listHandler'])]
public function list(): ResponseContract
{
    return new JsonResponse([]);
}
```

Two more `Parameter` arguments cover rarer shapes. `shouldCapture: false`
constrains the segment with the regex but stores no value. `value` holds the
matched value at runtime. The matcher sets `value`, so a route declaration
does not set it.

#### The Regex constants

The `Regex` constant class ships patterns for common shapes:

| Constant                                                             | Matches                                          |
| -------------------------------------------------------------------- | ------------------------------------------------ |
| `Regex::NUM`, `Regex::ID`                                            | digits                                           |
| `Regex::SLUG`                                                        | letters, digits, and dashes                      |
| `Regex::ALPHA`                                                       | letters                                          |
| `Regex::ALPHA_LOWERCASE`, `Regex::ALPHA_UPPERCASE`                   | one case of letters                              |
| `Regex::ALPHA_NUM`, `Regex::ALPHA_NUM_UNDERSCORE`                    | letters and digits, plus the underscore          |
| `Regex::UUID`, `Regex::UUID_V1`, `Regex::UUID_V3` … `Regex::UUID_V8` | a UUID, any or one version (no `UUID_V2` exists) |
| `Regex::ULID`                                                        | a ULID                                           |
| `Regex::VLID`, `Regex::VLID_V1` … `Regex::VLID_V4`                   | a VLID, any or one version                       |
| `Regex::ANY`                                                         | anything                                         |

The `RequestMethod` enum has one case per HTTP method, each backed by its
method name, plus `ANY`.

### Route modifiers

Companion attributes in `Valkyrja\Http\Routing\Attribute\Route` refine the
routes a method declares.

#### `#[Route\Path]` — prefix or suffix a path

On a class, it prepends a path to every route in the class. On a method, it
appends a path to that method's routes:

```php
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Path;
use Valkyrja\Http\Routing\Attribute\Route\Handler;

#[Path('/admin')]
class AdminController
{
    // The final path is /admin/dashboard.
    #[Route(path: '/dashboard', name: 'admin.dashboard')]
    #[Handler([AdminRouteProvider::class, 'dashboardHandler'])]
    public function dashboard(): ResponseContract
    {
        return new JsonResponse([]);
    }

    // The method-level Path appends: /admin/reports/export.
    #[Path('/export')]
    #[Route(path: '/reports', name: 'admin.reports.export')]
    #[Handler([AdminRouteProvider::class, 'exportHandler'])]
    public function export(): ResponseContract
    {
        return new JsonResponse([]);
    }
}
```

#### `#[Route\Name]` — prefix or suffix a name

On a class, it prefixes every route name in the class with `value.`. On a
method, it suffixes that method's route names with `.value`:

```php
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Name;
use Valkyrja\Http\Routing\Attribute\Route\Handler;

#[Name('admin')]
class AdminController
{
    // The final name is admin.dashboard.
    #[Route(path: '/dashboard', name: 'dashboard')]
    #[Handler([AdminRouteProvider::class, 'dashboardHandler'])]
    public function dashboard(): ResponseContract
    {
        return new JsonResponse([]);
    }
}
```

#### `#[Route\RequestMethod]` and the shorthands

The attribute adds request methods to a route, apart from the `#[Route]`
declaration. Shorthand subclasses in `Attribute\Route\RequestMethod` add one
method each. The subclasses are `Get`, `Head`, `Post`, `Put`, `Patch`,
`Delete`, `Options`, `Connect`, and `Trace`. `Any` adds all nine:

```php
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\RequestMethod as RequestMethodAttribute;
use Valkyrja\Http\Routing\Attribute\Route\RequestMethod\Patch;
use Valkyrja\Http\Routing\Attribute\Route\Handler;
use Valkyrja\Http\Routing\Constant\Regex;

// PATCH joins the default HEAD and GET.
#[Patch]
#[Route(path: '/users/{id}', name: 'users.update')]
#[Parameter(name: 'id', regex: Regex::ID)]
#[Handler([UserRouteProvider::class, 'updateHandler'])]
public function update(int $id): ResponseContract
{
    return new JsonResponse(['id' => $id]);
}

// The base attribute adds several methods at once.
#[RequestMethodAttribute(RequestMethod::PUT, RequestMethod::PATCH)]
#[Route(path: '/users/{id}', name: 'users.replace')]
#[Parameter(name: 'id', regex: Regex::ID)]
#[Handler([UserRouteProvider::class, 'replaceHandler'])]
public function replace(int $id): ResponseContract
{
    return new JsonResponse(['id' => $id]);
}
```

The attribute adds to the route's methods; it does not replace them. To serve
`POST` only, pass `requestMethods: [RequestMethod::POST]` on `#[Route]`
instead.

#### `#[Route\Middleware]` — attach middleware to a route

See [attaching middleware to one route](#attaching-middleware-to-one-route).

### The route collection and debug mode

`HttpRoutingServiceProvider::publishRouteCollection()` gates the collection on
the debug mode. When `debugMode` is `true`, the framework collects the routes
fresh on every request from the route providers. When `debugMode` is `false`,
the collection loads from the `HttpRoutingData` singleton. A generated data
class under `dataPath` provides that singleton in production; without one, the
default publisher builds the data from the route providers at boot.

The `http:list` CLI command prints every registered route.

### URL generation

The `UrlContract` service builds a URL from a route name. The `data` argument is
required; pass an empty array for a static route:

```php
use Valkyrja\Http\Routing\Url\Contract\UrlContract;

// $url is an injected UrlContract
$path = $url->getUrl('users.show', ['id' => 42]); // /users/42
$path = $url->getUrl('users.index', []);          // /users
```

## Requests

### The server request

`RequestFactory::fromGlobals()` builds the `ServerRequest` at the entry point.
The object is immutable. Every `with*` method returns a new instance. The
getters return typed param collections, not arrays:

| Getter               | Returns                             | Source                    |
| -------------------- | ----------------------------------- | ------------------------- |
| `getQueryParams()`   | `QueryParamCollectionContract`      | the raw query string      |
| `getParsedBody()`    | `ParsedBodyParamCollectionContract` | the raw body, or `$_POST` |
| `getCookieParams()`  | `CookieParamCollectionContract`     | the raw `Cookie` header   |
| `getServerParams()`  | `ServerParamCollectionContract`     | `$_SERVER`                |
| `getUploadedFiles()` | `UploadedFileCollectionContract`    | `$_FILES`                 |
| `getAttributes()`    | `AttributeParamCollectionContract`  | in-process                |

Each collection exposes `has()`, `get()`, `getValues()`, `getAll()`,
`getOnly()`, and `getAllExcept()`. A param collection's `get()` returns null
for a missing name. The uploaded file collection's `get()` throws instead (see
[Uploaded files](#uploaded-files)):

```php
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;

// $request is the current ServerRequestContract
$page   = $request->getQueryParams()->get('page');
$title  = $request->getParsedBody()->get('title');
$theme  = $request->getCookieParams()->get('theme');
$method = $request->getMethod();                      // a RequestMethod case
$path   = $request->getUri()->getPath();
$isAjax = $request->isXmlHttpRequest();               // X-Requested-With check
```

**The query, the parsed body and the cookies map each name to a list of
values.** A name is a literal string, so `filter[tag]` names one parameter, and
a name can repeat. `get()` returns the first value, and `getValues()` returns
every value in order. `getAll()` returns each name with its list, and
`withAdded()` appends to a list rather than replacing it:

```php
// ?id=42&id=43&filter[tag]=a
$first = $request->getQueryParams()->get('id');           // '42'
$ids   = $request->getQueryParams()->getValues('id');     // ['42', '43']
$tag   = $request->getQueryParams()->get('filter[tag]');  // 'a'
$all   = $request->getQueryParams()->getAll();            // ['id' => ['42', '43'], 'filter[tag]' => ['a']]
```

`RequestFactory::fromGlobals()` reads the raw sources, because PHP's
superglobals drop a repeated name and turn a `.` or a space in a name into
`_`. It parses the query string, and it parses the body when the content type
is `application/x-www-form-urlencoded`. It parses the `Cookie` header. PHP
gives no raw `multipart/form-data` body, so a multipart form comes from
`$_POST` and its files come from `$_FILES`. The factory flattens each nested
array into bracket names: a list takes an empty bracket, and a map takes each
key in a bracket.

```php
// $_FILES from <input type="file" name="docs[]" multiple>
$docs = $request->getUploadedFiles()->getValues('docs[]');
```

The server params, the attributes and the parsed JSON hold one value for each
name, and the parsed JSON keeps its tree. Their `get()` returns a nested
collection for an array value, and `withAdded()` replaces a name they hold
already. `has()` returns true for a name that holds null, so it tells a JSON
`null` from a missing name.

The request also carries the protocol version (`getProtocolVersion()`), the
headers (`getHeaders()`), and the body stream (`getBody()`).

A client can send a full uri as the request target. The host of that uri then
replaces the `Host` header, because a server must ignore the header there:

```php
// GET http://shop.example/cart
// Host: other.example
$host = $request->getHeaders()->getHeaderLine(HeaderName::HOST); // 'shop.example'
$host = $request->getUri()->getHost();                           // 'shop.example'
```

Warning: the server params keep what the server received. Read the host from the uri
or from the header, and not from `getServerParams()`.

### JSON requests

`JsonServerRequest` extends `ServerRequest` and parses a JSON body into its
own collection. `RequestFactory::jsonFromGlobals()` builds the
`JsonServerRequest`. `App::run()` always calls
`RequestFactory::fromGlobals()` instead, and no config option changes that
call. To serve JSON requests, extend `App` and override `getRequest()`:

```php
use Override;
use Valkyrja\Http\Application\Entry\App;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;

class JsonApp extends App
{
    #[Override]
    public static function getRequest(): ServerRequestContract
    {
        return RequestFactory::jsonFromGlobals();
    }
}
```

Call `JsonApp::run()` in the entry file in place of `App::run()`. A handler
then reads the parsed JSON from the request:

```php
use Valkyrja\Http\Message\Request\Contract\JsonServerRequestContract;

// $request is a JsonServerRequestContract
$title = $request->getParsedJson()->get('title');
```

`JsonServerRequest` parses a body with the media type `application/json`. To
parse another one, extend `JsonServerRequest`, override `isJson()`, and build
your class in `getRequest()`:

```php
return RequestFactory::fromGlobals(class: JsonPatchServerRequest::class);
```

Warning: the constructor throws `HttpRequestInvalidJsonBodyException` for a body that
is not valid JSON, for JSON that is not an object or an array, such as `null` or `5`,
and for JSON that nests more than 512 levels. An empty body gives an empty collection.
`App` and the worker entry classes answer with the status code 400 when they get the
exception while they build the request, and
[`getInvalidRequestResponse()`](Application/README.md) changes that response. Code that
builds the request outside an entry class catches the exception itself.

### Uploaded files

`getUploadedFiles()` maps each name to a list of `UploadedFileContract`
objects. `get()` returns the first file of a name, and `getValues()` returns
every file of the name. `get()` throws `UploadedFileInvalidKeyException` for a
name the request holds no file for, so check `has()` first when the file is
optional:

```php
use Valkyrja\Http\Message\File\Enum\UploadError;

$files = $request->getUploadedFiles();

if ($files->has('avatar') && $files->get('avatar')->getError() === UploadError::OK) {
    $file = $files->get('avatar');
    $name = $file->hasClientFilename() ? $file->getClientFilename() : 'upload';

    $file->moveTo('/var/uploads/' . $name);
}
```

`getStream()` reads the file as a stream instead of moving it, `getSize()`
returns the byte count, and `getClientMediaType()` returns the type the client
sent. `getError()` returns an `UploadError` case that mirrors PHP's upload
error codes.

### Headers

`getHeaders()` returns a `HeaderCollectionContract`. Read one header as a
`HeaderContract` with `get()`, or as a joined string with `getHeaderLine()`.
The `HeaderName` constant class names every standard header:

```php
use Valkyrja\Http\Message\Constant\HeaderName;

$auth = $request->getHeaders()->getHeaderLine(HeaderName::AUTHORIZATION);

if ($request->getHeaders()->has(HeaderName::ACCEPT)) {
    $accept = $request->getHeaders()->get(HeaderName::ACCEPT);
}
```

### The Uri

`Uri` is an immutable value object. Build one with named arguments; every
argument has a default:

```php
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Uri;

$uri = new Uri(
    scheme: Scheme::HTTPS,
    host: 'example.com',
    path: '/users',
    query: 'page=2',
);

$uri = UriFactory::fromString('https://example.com/users?page=2');
```

The getters cover every part: `getScheme()`, `getHost()`, `getPort()`,
`getPath()`, `getQuery()`, `getFragment()`, `getAuthority()`, and the combined
`getHostPort()` and `getSchemeHostPort()`. `isSecure()` reports an `https`
scheme. `UriFactory::toString()` renders the URI back to a string.

### Streams

A message body is a `StreamContract`. `Stream` wraps a PHP stream resource; the
default is an in-memory temp stream open for read and write:

```php
use Valkyrja\Http\Message\Stream\Stream;

$body = new Stream();
$body->write('{"status":"ok"}');
$body->rewind();

$contents = $body->getContents();
```

The constructor takes a `PhpWrapper` case or a stream path, a `Mode` case, and
a `ModeTranslation` case. The mode decides what a caller can do. `Mode::WRITE`,
`Mode::WRITE_END`, `Mode::CREATE_WRITE` and `Mode::WRITE_CREATE` only write, so
`read()` and `getContents()` throw `HttpStreamUnreadableStreamException`, and the
stream as a string is empty. Do not use such a stream as the body of a message.
Warning: `getContents()` reads from the current
position, and a write leaves the position at the end. Rewind a stream after a
write before you read it back. `Response::sendBody()` rewinds a seekable body
itself, before it sends the contents and after. It sends the rest of a body that
cannot seek, such as a pipe, from the current position.
The OpenSwoole entry, the RoadRunner entry, the Guzzle client, and
`PsrStreamFactory` also rewind a seekable body before they read it, and read the
rest of a body that cannot seek. Of these, only `PsrStreamFactory` rewinds the
body after.

### Building a request in a test

Every `ServerRequest` constructor argument has a default, so a test builds only
what it asserts on:

```php
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Uri\Uri;

$request = new ServerRequest(
    uri: new Uri(path: '/users'),
    method: RequestMethod::GET,
    query: QueryParamCollection::fromArray(['page' => '2']),
);
```

`RequestFactory::fromGlobals()` also accepts each source as an argument, so a
test can feed it explicit values instead of the real ones. The `stream:`
argument is the raw body. A urlencoded form always comes from that raw body,
so the factory ignores the `body:` array when the content type is
`application/x-www-form-urlencoded`.

## Responses

### The response classes

Every response type implements `ResponseContract`. `Response` takes a stream
body and a status code. `JsonResponse` takes a data array. `HtmlResponse`,
`TextResponse`, and `XmlResponse` take a string body and set their
`Content-Type` header. `EmptyResponse` is a 204 with a read-only body:

```php
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Response\EmptyResponse;
use Valkyrja\Http\Message\Response\HtmlResponse;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Response\XmlResponse;

$response = Response::create('raw body', StatusCode::OK);
$json     = new JsonResponse(['user' => 'melech']);
$html     = new HtmlResponse('<h1>Welcome</h1>');
$text     = new TextResponse('Welcome');
$xml      = new XmlResponse('<user>melech</user>');
$empty    = new EmptyResponse();
$created  = new JsonResponse(['id' => 42], StatusCode::CREATED);
```

`Response::create()` builds the body stream from a string, so most code uses it
over the stream-based constructor. `HtmlResponse::create()`,
`TextResponse::create()` and `XmlResponse::create()` take a string too, and set
their own content type. The `StatusCode` enum backs every status by
its integer code and answers `code()`, `asPhrase()`, `isRedirect()`,
`isClientError()`, `isServerError()`, and `isError()`. The classes follow RFC
9110: `isRedirect()` covers 3xx, `isClientError()` covers 4xx,
`isServerError()` covers 5xx, and `isError()` covers 4xx and 5xx together.

`JsonResponse` adds JSON-specific methods: `getBodyAsJson()` decodes the body
back to an array, `withJsonAsBody($data)` replaces it, and `withCallback()`
wraps the body for JSONP.

### Redirect responses

`RedirectResponse` takes a `UriContract`, not a string, and defaults to
status 302. A constructor status that is not a redirect status throws:

```php
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Response\RedirectResponse;
use Valkyrja\Http\Message\Uri\Uri;

$redirect  = new RedirectResponse(new Uri(path: '/dashboard'));
$redirect  = RedirectResponse::createFromUri(new Uri(path: '/dashboard'));
$permanent = new RedirectResponse(new Uri(path: '/dashboard'), StatusCode::MOVED_PERMANENTLY);
```

Two helpers rewrite the target from the current request. `back()` returns to
the `Referer` header, or to `/` when the referer is missing, invalid, or external.
`secure()` targets an `https` URI on the current host and port:

```php
$redirect = RedirectResponse::createFromUri()->back($request);
$redirect = RedirectResponse::createFromUri()->secure('/account', $request);
```

To redirect by route name, use `RoutingResponseFactoryContract`, in
`Http\Routing\Factory`:

```php
use Valkyrja\Http\Routing\Factory\Contract\RoutingResponseFactoryContract;

// $factory is an injected RoutingResponseFactoryContract
$redirect = $factory->createRouteRedirectResponse('users.show', ['id' => 42]);
```

### The response factory

`ResponseFactoryContract` builds responses behind one injectable contract, so a
service does not construct response classes itself. Every argument is
optional, except the `$callback` of `createJsonpResponse()`:

```php
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;

// $factory is an injected ResponseFactoryContract
$response = $factory->createResponse('raw body');
$text     = $factory->createTextResponse('Welcome');
$json     = $factory->createJsonResponse(['user' => 'melech']);
$jsonp    = $factory->createJsonpResponse('callback', ['user' => 'melech']);
$redirect = $factory->createRedirectResponse('/dashboard');
```

`createRedirectResponse()` accepts a URI string. The factory parses the string
into a `Uri`.

### Setting response headers

A response is immutable, and its header collection is too. Add headers by
building a new collection and a new response:

```php
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Header\Header;

// $response is a ResponseContract
$headers  = $response->getHeaders()->withAddedHeaders(
    new Header(HeaderName::CACHE_CONTROL, 'no-store'),
    new Header('X-Request-Id', 'a1b2c3'),
);
$response = $response->withHeaders($headers);
```

A `Header` takes the name and one or more values. Named header classes exist
for common cases. `ContentType`, `Location`, `Referer`, and `SetCookie` are
in `Http\Message\Header`.

### Setting cookies

A cookie is a `Set-Cookie` header. Build a `Cookie` value object and attach it
with `withCookie()`. The method adds the `SetCookie` header for you:

```php
use Valkyrja\Http\Message\Header\Value\Cookie;

// $response is a ResponseContract
$cookie   = new Cookie(name: 'theme', value: 'dark', expire: 1735689600);
$response = $response->withCookie($cookie);
```

`Cookie` defaults to `path: '/'`, `httpOnly: true`, and `SameSite::LAX`. Pass
`secure: true` for HTTPS-only cookies. To expire a cookie the client holds,
pass the same cookie to `withoutCookie()`. The method applies `delete: true`
and sends the deletion header.

Some code sets a cookie and has no access to the response. Such code adds the
cookie to the response cookie collection of the request:

```php
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;

// $container is the container of the request, and not the parent container of a worker
$cookies = $container->getSingleton(ResponseCookieCollectionContract::class);
$cookies->add(new Cookie(name: 'theme', value: 'dark'));
```

A cookie replaces an earlier one in the collection with the same name, domain and
path. The cookies go on the response after the `SendingResponse` stage, behind the
cookies that the response has. A client keeps the later one of two cookies with the
same name, domain and path, so the collected cookie wins.

`RequestHandler::handle()` sets a new, empty collection on the container for each
request. No service provider binds the collection, so code that runs before
`handle()` finds none. Code that calls `handle()` and not `run()` must add the
cookies to the response itself:

```php
use Valkyrja\Http\Server\Support\CollectedCookies;

$response = CollectedCookies::addTo($container, $response);
```

Warning: never send a cookie with `setcookie()` when the container holds a
collection. OpenSwoole and RoadRunner send only the response object, so the cookie
gets lost.

Warning: a cookie that a `ResponseSent` middleware adds reaches nobody, because the
collected cookies are on the response already.

## Structs

### Request structs

A struct is an enum. A request struct implements `RequestStructContract` and
declares one case per expected field plus the validation rules. The traits in
`Struct\Request\Trait` supply the data extraction: `QueryRequestStruct` reads
the query params, `ParsedBodyRequestStruct` the parsed body, and
`JsonRequestStruct` the parsed JSON body. A field holds one value, unless the
struct [declares a list](#a-field-that-holds-a-list):

```php
use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Request\Trait\ParsedBodyRequestStruct;
use Valkyrja\Validation\Rule\Is\NotEmpty;
use Valkyrja\Validation\Rule\Is\Required;

enum CreateUserRequestStruct implements RequestStructContract
{
    use ParsedBodyRequestStruct;

    case username;

    #[Override]
    public static function getValidationRules(ServerRequestContract $request): array
    {
        $username = $request->getParsedBody()->get(self::username->name);

        return [
            self::username->name => [
                new Required($username, 'The username is required'),
                new NotEmpty($username, 'The username must not be empty'),
            ],
        ];
    }
}
```

Attach a struct to a route with an enum case. The enum case is an instance of
the contract, never a `::class` string. Any case of the enum works, because
the middleware calls only static methods:

```php
#[Route(path: '/users', name: 'users.store', requestMethods: [RequestMethod::POST])]
#[Route\RequestStruct(CreateUserRequestStruct::username)]
#[Handler([UserRouteProvider::class, 'storeHandler'])]
public function store(): ResponseContract
{
    return new JsonResponse([], StatusCode::CREATED);
}
```

The `requestStruct` and `responseStruct` arguments of `#[Route]` accept the
same instances inline. `RequestStructMiddleware` (a `RouteMatched` middleware)
enforces the struct. It rejects a request that fails validation with a 400
response. It rejects a request that carries an undeclared field with a 413
response. It rejects a query or a form that repeats a field of one value with the
status code of `HttpStructRepeatedFieldException`, which is 400 by default.
Register the middleware globally or per route for structs to take effect.

Inside the handler, `getDataFromRequest()` returns only the declared fields:

```php
$data = CreateUserRequestStruct::getDataFromRequest($request);
```

#### A field that holds a list

Override `getListFields()` to name each field that holds a list. It returns an
empty list by default. A name that is not a valid PHP identifier, such as
`tags[]`, needs a string-backed enum, and the value of a case is then the name of
the field:

```php
enum SearchRequestStruct: string implements RequestStructContract
{
    use QueryRequestStruct;

    case term = 'term';
    case id   = 'id';
    case tags = 'tags[]';

    protected static function getListFields(): array
    {
        return [self::id->value, self::tags->value];
    }
}
```

```php
// ?term=a&id=42&id=43&tags[]=red
$data = SearchRequestStruct::getDataFromRequest($request);

// ['term' => 'a', 'id' => ['42', '43'], 'tags[]' => ['red']]
```

A list field gives a list for one value too. In a JSON request it takes the
elements of the array. The data leaves out a list field that the request does not
hold. The brackets of a name do not declare a list.

Warning: read a list field with `getValues()` in `getValidationRules()` too, and
give rules for each value. `get()` gives only the first value of a name in a query
or a form, so no rule would check the other values.

Warning: in a `multipart/form-data` form, name a list field with brackets, such as
`tags[]`. PHP reads that form itself, and it keeps only the last value of a repeated
name without brackets. The struct cannot refuse that name, because it gets one value.

**A struct refuses a query or a form that repeats any other field.** With
`?term=a&term=b`, `getDataFromRequest()` throws `HttpStructRepeatedFieldException`,
and the client gets a 400 response, also on a route without
`RequestStructMiddleware`. If a repeated name became a list by itself, the client
would choose the type that your code gets. To accept such a request, override
`validateOneValue()` in the struct. The field then takes the first value:

```php
protected static function validateOneValue(string|int $name, array $values): void
{
}
```

Do not add `#[Override]` to `getListFields()` or `validateOneValue()` in the enum.
Both methods come from the trait, and PHP stops with a fatal error for the
attribute there.

A struct that reads the parsed JSON makes no such check. Any field can hold an
array there, and the data then holds a `ParsedJsonParamCollection` for it. Check
the type of the value in `getValidationRules()`.

### Response structs

A response struct implements `ResponseStructContract` and maps internal keys to
response keys. Back the enum with strings: each case name is the internal key,
and each case value is the key the client sees:

```php
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;
use Valkyrja\Http\Struct\Response\Trait\ResponseStruct;

enum UserResponseStruct: string implements ResponseStructContract
{
    use ResponseStruct;

    case id       = 'userId';
    case username = 'userName';
}
```

`ResponseStructMiddleware` (a `RouteDispatched` middleware, in
`Server\Middleware\RouteMatched`) shapes the outgoing response. Register the
middleware globally or per route for the struct to take effect. The middleware
acts only on a `JsonResponseContract` response. It decodes the body, keys the
data by the case values, and re-encodes:

```php
#[Route(path: '/users/{id}', name: 'users.show')]
#[Parameter(name: 'id', regex: Regex::ID)]
#[Route\ResponseStruct(UserResponseStruct::id)]
#[Handler([UserRouteProvider::class, 'showHandler'])]
public function show(int $id): ResponseContract
{
    // The middleware reshapes this to {"userId": 1, "userName": "melech"}.
    return new JsonResponse(['id' => 1, 'username' => 'melech']);
}
```

A key absent from the data becomes `null` in the output, so the response shape
stays constant.

## The middleware pipeline

The pipeline runs in named stages. Each stage has its own contract, and one
class can implement several contracts. A middleware receives the stage handler
as its last argument; it calls the handler to continue, or it returns a
response to stop the pipeline early.

| Stage             | Runs                                     | Returns                                   |
| ----------------- | ---------------------------------------- | ----------------------------------------- |
| `RequestReceived` | before route matching                    | `ServerRequestContract\|ResponseContract` |
| `RouteMatched`    | after the match, before the dispatch     | `RouteContract\|ResponseContract`         |
| `RouteNotMatched` | when the router returns a 404 or a 405   | `ResponseContract`                        |
| `RouteDispatched` | after the route handler returns          | `ResponseContract`                        |
| `ThrowableCaught` | when a throwable is caught               | `ResponseContract`                        |
| `SendingResponse` | before the response is written to output | `ResponseContract`                        |
| `ResponseSent`    | after the client received the response   | `void`                                    |

### RequestReceived

`RequestReceivedMiddlewareContract` runs on every request before route
matching. Return a modified request to continue, or a response to short-circuit
the pipeline. Every later stage receives the modified request:

```php
use Override;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\HtmlResponse;
use Valkyrja\Http\Middleware\Contract\RequestReceivedMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;

class MaintenanceModeMiddleware implements RequestReceivedMiddlewareContract
{
    public function __construct(
        protected bool $underMaintenance = false,
    ) {
    }

    #[Override]
    public function requestReceived(
        ServerRequestContract $request,
        RequestReceivedHandlerContract $handler
    ): ServerRequestContract|ResponseContract {
        if ($this->underMaintenance) {
            return new HtmlResponse('<h1>Service unavailable</h1>', StatusCode::SERVICE_UNAVAILABLE);
        }

        return $handler->requestReceived($request);
    }
}
```

The framework ships two middleware for this stage and registers neither by
default: `CacheResponseMiddleware` replays cached responses (see
[response caching](#response-caching)), and `RedirectTrailingSlashMiddleware`
redirects `/users/` to `/users`. List one in the `requestReceivedMiddleware`
array to enable it:

```php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Server\Middleware\RequestReceived\RedirectTrailingSlashMiddleware;

$config = new HttpConfig(
    requestReceivedMiddleware: [RedirectTrailingSlashMiddleware::class],
);
```

The framework publishes both classes, so the config entry is all you add.

### RouteMatched

`RouteMatchedMiddlewareContract` runs after the router matched a route and
before the handler dispatches. Return a modified route to continue, or a
response to short-circuit:

```php
use Override;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\RedirectResponse;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Http\Routing\Middleware\Contract\RouteMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;

class AuthMiddleware implements RouteMatchedMiddlewareContract
{
    #[Override]
    public function routeMatched(
        ServerRequestContract $request,
        RouteContract $route,
        RouteMatchedHandlerContract $handler
    ): RouteContract|ResponseContract {
        if ($request->getHeaders()->getHeaderLine(HeaderName::AUTHORIZATION) === '') {
            return new RedirectResponse(new Uri(path: '/login'));
        }

        return $handler->routeMatched($request, $route);
    }
}
```

`RequestStructMiddleware` runs at this stage. See
[request structs](#request-structs).

### RouteNotMatched

`RouteNotMatchedMiddlewareContract` runs when no route matches. The router
passes a default 404 response. The router passes a 405 response when the path
matches a route under a different request method. The 405 response carries an
`Allow` header that lists each request method the path matches. Replace the
response to serve a custom error body, and keep the `Allow` header on a 405:

```php
use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\JsonResponse;
use Valkyrja\Http\Routing\Middleware\Contract\RouteNotMatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;

class JsonNotFoundMiddleware implements RouteNotMatchedMiddlewareContract
{
    #[Override]
    public function routeNotMatched(
        ServerRequestContract $request,
        ResponseContract $response,
        RouteNotMatchedHandlerContract $handler
    ): ResponseContract {
        $notFound = new JsonResponse(
            ['error' => 'Not found', 'path' => $request->getUri()->getPath()],
            $response->getStatusCode()
        );

        return $handler->routeNotMatched($request, $notFound);
    }
}
```

### RouteDispatched

`RouteDispatchedMiddlewareContract` runs after the route handler returned a
response. It receives the request, the response, and the matched route:

```php
use Override;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Routing\Middleware\Contract\RouteDispatchedMiddlewareContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;

class RouteNameHeaderMiddleware implements RouteDispatchedMiddlewareContract
{
    #[Override]
    public function routeDispatched(
        ServerRequestContract $request,
        ResponseContract $response,
        RouteContract $route,
        RouteDispatchedHandlerContract $handler
    ): ResponseContract {
        $headers  = $response->getHeaders()->withAddedHeaders(new Header('X-Route-Name', $route->getName()));
        $response = $response->withHeaders($headers);

        return $handler->routeDispatched($request, $response, $route);
    }
}
```

`ResponseStructMiddleware` runs at this stage. See
[response structs](#response-structs).

### ThrowableCaught

`ThrowableCaughtMiddlewareContract` runs when a throwable is caught during the
dispatch. It receives the error response the handler built and the throwable
itself. Report the throwable, or replace the response:

```php
use Override;
use Throwable;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\ThrowableCaughtMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Log\Logger\Contract\LoggerContract;

class ReportThrowableMiddleware implements ThrowableCaughtMiddlewareContract
{
    public function __construct(
        protected LoggerContract $logger,
    ) {
    }

    #[Override]
    public function throwableCaught(
        ServerRequestContract $request,
        ResponseContract $response,
        Throwable $throwable,
        ThrowableCaughtHandlerContract $handler
    ): ResponseContract {
        $this->logger->throwable($throwable, 'Http dispatch failed');

        return $handler->throwableCaught($request, $response, $throwable);
    }
}
```

The framework always registers two built-ins at this stage:
`LogThrowableCaughtMiddleware` logs the throwable, and
`ViewThrowableCaughtMiddleware` renders an error view.

A middleware of this stage can itself throw, for example when the error view
does not exist. The `RequestHandler` then sends the error response that it built
before the stage ran. It does not report the second throwable, so catch and
report a failure inside the middleware when you need a record of it.

### SendingResponse

`SendingResponseMiddlewareContract` runs after the response is final and before
it is written to the output. Every path that produces a response reaches this
stage, so it is the place for universal headers:

```php
use Override;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\SendingResponseMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;

class SecurityHeadersMiddleware implements SendingResponseMiddlewareContract
{
    #[Override]
    public function sendingResponse(
        ServerRequestContract $request,
        ResponseContract $response,
        SendingResponseHandlerContract $handler
    ): ResponseContract {
        $headers = $response->getHeaders()->withAddedHeaders(
            new Header('X-Frame-Options', 'DENY'),
            new Header('X-Content-Type-Options', 'nosniff'),
        );

        return $handler->sendingResponse($request, $response->withHeaders($headers));
    }
}
```

One path skips this stage. In debug mode the `RequestHandler` rethrows a
caught throwable before the `ThrowableCaught` stage runs. No response exists,
so the `SendingResponse` and `ResponseSent` stages never run on that path. See
[HttpResponseException](#httpresponseexception).

The framework ships `NoCacheResponseMiddleware` for this stage and does not
register the middleware by default. Attach the middleware to a route, as
[response caching](#response-caching) shows.

### ResponseSent

`ResponseSentMiddlewareContract` runs after the client received the response.
The middleware returns nothing, and the client sees no effect. This stage is
therefore the place for deferred work. The stage also runs when the
`SendingResponse` stage or the delivery throws, so the client may have received
nothing:

```php
use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Middleware\Contract\ResponseSentMiddlewareContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Log\Logger\Contract\LoggerContract;

class AuditLogMiddleware implements ResponseSentMiddlewareContract
{
    public function __construct(
        protected LoggerContract $logger,
    ) {
    }

    #[Override]
    public function responseSent(
        ServerRequestContract $request,
        ResponseContract $response,
        ResponseSentHandlerContract $handler
    ): void {
        $this->logger->info('Handled ' . $request->getUri()->getPath(), [
            'status' => $response->getStatusCode()->code(),
        ]);

        $handler->responseSent($request, $response);
    }
}
```

### Registering middleware globally

Every stage is configurable through a class-string array on `HttpConfig`. The
stage handlers resolve each class-string with `ContainerContract::get()`, and
`get()` throws `ContainerInvalidReferenceException` for an id that no binding
resolves. Every listed middleware therefore needs a container service
registration, with or without constructor dependencies. The framework
publishes its own built-ins. Bind your middleware in a service provider, as
[pre-built routes](#pre-built-routes-from-getroutes) shows for a controller:

```php
use Valkyrja\Http\Application\Data\HttpConfig;

$config = new HttpConfig(
    requestReceivedMiddleware: [MaintenanceModeMiddleware::class],
    routeMatchedMiddleware:    [AuthMiddleware::class],
    sendingResponseMiddleware: [SecurityHeadersMiddleware::class],
    responseSentMiddleware:    [AuditLogMiddleware::class],
);
```

Two stages carry built-in middleware, and the two behave differently. The
`routeNotMatchedMiddleware` array replaces its default,
`[ViewRouteNotMatchedMiddleware::class]`, so re-list that class when you keep
it. The framework registers the two `ThrowableCaught` built-ins itself,
regardless of the config: the `throwableCaughtMiddleware` array adds
middleware that runs before them. A re-listed built-in runs twice, so do not
re-list those two, and an empty array does not remove them.

Warning: the `throwableCaughtMiddleware` default lists those same two
classes, so a plain `new HttpConfig()` logs the throwable twice and renders
the error view twice. Pass `throwableCaughtMiddleware: []` to run each
built-in once:

| Stage             | `HttpConfig` property       | Per-route argument          | Built-in middleware                                                                 |
| ----------------- | --------------------------- | --------------------------- | ----------------------------------------------------------------------------------- |
| `RequestReceived` | `requestReceivedMiddleware` | —                           | —                                                                                   |
| `RouteMatched`    | `routeMatchedMiddleware`    | `routeMatchedMiddleware`    | —                                                                                   |
| `RouteNotMatched` | `routeNotMatchedMiddleware` | —                           | `ViewRouteNotMatchedMiddleware` — the array replaces it                             |
| `RouteDispatched` | `routeDispatchedMiddleware` | `routeDispatchedMiddleware` | —                                                                                   |
| `ThrowableCaught` | `throwableCaughtMiddleware` | `throwableCaughtMiddleware` | `LogThrowableCaughtMiddleware`, `ViewThrowableCaughtMiddleware` — always registered |
| `SendingResponse` | `sendingResponseMiddleware` | `sendingResponseMiddleware` | —                                                                                   |
| `ResponseSent`    | `responseSentMiddleware`    | `responseSentMiddleware`    | —                                                                                   |

### Attaching middleware to one route

Five stages are also configurable per route. The `#[Route\Middleware]`
attribute is the short form. The collector reads the contracts the class
implements, and the collector assigns the class to the matching pipeline
stages. The attribute is repeatable:

```php
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Middleware;
use Valkyrja\Http\Routing\Attribute\Route\Handler;

#[Route(path: '/admin', name: 'admin.dashboard')]
#[Middleware(AuthMiddleware::class)]
#[Middleware(AuditLogMiddleware::class)]
#[Handler([AdminRouteProvider::class, 'dashboardHandler'])]
public function dashboard(): ResponseContract
{
    return new JsonResponse([]);
}
```

The stage-named arguments of `#[Route]` do the same with the stage spelled
out:

```php
#[Route(
    path: '/admin',
    name: 'admin.dashboard',
    routeMatchedMiddleware: [AuthMiddleware::class],
    responseSentMiddleware: [AuditLogMiddleware::class],
)]
#[Handler([AdminRouteProvider::class, 'dashboardHandler'])]
public function dashboard(): ResponseContract
{
    return new JsonResponse([]);
}
```

The stage handlers resolve per-route middleware with `ContainerContract::get()`,
the same as global middleware. An unbound class throws when its stage runs.
Bind each listed class in a service provider, as
[Registering middleware globally](#registering-middleware-globally) describes.

`RequestReceived` and `RouteNotMatched` are global-only stages: the first runs
before a route exists, and the second runs when no route matched.

### Sharing route defaults across a group

The `#[Route\Middleware]` attribute declares `Attribute::TARGET_METHOD`, so a
class-level placement fails. The class-level grouping attributes are
`#[Route\Path]` and `#[Route\Name]`.

To share middleware, or any route default, across a group of routes, extend
the `Route` attribute with the defaults baked in. The collector matches
attributes by `instanceof`, so it collects a `Route` subclass like any other
route. The subclass names what the group is, which keeps every shared default
visible in one place:

```php
use Attribute;
use Valkyrja\Http\Routing\Attribute\Parameter;
use Valkyrja\Http\Routing\Attribute\Route;
use Valkyrja\Http\Routing\Attribute\Route\Handler;
use Valkyrja\Http\Routing\Constant\Regex;

#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class UserRoute extends Route
{
    public function __construct(string $path, string $name)
    {
        parent::__construct(
            path: '/users' . $path,
            name: 'users.' . $name,
            routeMatchedMiddleware: [AuthMiddleware::class],
        );
    }
}

class UserController
{
    #[UserRoute(path: '/{id}', name: 'show')]
    #[Parameter(name: 'id', regex: Regex::ID)]
    #[Handler([UserRouteProvider::class, 'showHandler'])]
    public function show(): ResponseContract
    {
        // ...
    }
}
```

Every `#[UserRoute]` route carries the `/users` path prefix, the `users.` name
prefix, and the auth middleware. The same pattern applies to the `Route` data
object for pre-built routes: extend it with your defaults and return the
subclass from `getRoutes()`.

## Response caching

`CacheResponseMiddleware` stores full responses on disk and replays them.
It implements two contracts, and both registrations are required: the
`RequestReceived` side reads the cache, and the `ResponseSent` side writes it.

List `CacheResponseMiddleware` after each `RequestReceived` middleware that changes
or refuses a request. The cache reads the request that the earlier middleware
returned, and a replay answers at once. No later middleware of the stage runs then,
and no stage of the route runs. A check there refuses nobody.

```php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

$config = new HttpConfig(
    requestReceivedMiddleware: [CacheResponseMiddleware::class],
    responseSentMiddleware:    [CacheResponseMiddleware::class],
);
```

The container publisher constructs the middleware. The publisher takes the
cache directory from `HttpServerConfigContract::$responseCacheFilePath`, and
`debug` from the application's debug mode. The framework's storage cache path
is the fallback for the cache directory. The publisher reads that contract
from the config object passed to `App::run()`, and the built-in `HttpConfig`
does not implement it. To set the cache directory, extend `HttpConfig` and
implement `HttpServerConfigContract`. One subclass can implement several such
contracts. The same class can also carry
[`HttpClientConfigContract`](#the-http-client) to select the client:

```php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Server\Data\Contract\HttpServerConfigContract;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

class AppHttpConfig extends HttpConfig implements HttpServerConfigContract
{
    /**
     * @param non-empty-string|null $responseCacheFilePath
     */
    public function __construct(
        public readonly string|null $responseCacheFilePath = '/app/storage/cache/response',
    ) {
        parent::__construct(
            namespace:                 'App',
            dir:                       '/app',
            key:                       'your-application-key',
            requestReceivedMiddleware: [CacheResponseMiddleware::class],
            responseSentMiddleware:    [CacheResponseMiddleware::class],
        );
    }
}
```

The subclass constructor replaces the parent's. Without the application's own
values, `dir`, `key`, and the rest fall back to the framework defaults. Carry
the values from [the entry point](#configuration-and-entry-point) in the
`parent::__construct()` call.

### What the cache stores

One entry answers every visitor, so a response that belongs to one visitor must stay
out of the cache. Three protected methods decide, and an application can override each
one:

| Method                  | Default                                                                                                                                                           |
| :---------------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `getCacheKey()`         | The method, the scheme, the host with its port, the path, and the query                                                                                           |
| `isCacheableRequest()`  | `GET` or `HEAD`, with no `Authorization` header and with no cookie                                                                                                |
| `isCacheableResponse()` | A status below 400 that is not 206 or 304, with no `Set-Cookie` header, no `Vary` header, and no `no-store`, `no-cache` or `private` directive in `Cache-Control` |

A visitor with any cookie, such as one for statistics, gets no cached page, because the
cookie can identify the visitor.

The middleware also stores no response when PHP itself sends a cookie for it, such as
one from `setcookie()` or from `session_start()`. `PhpSession` sends its cookie that
way, so the response object does not hold it.

The key holds no attribute, no request header and no body. A response that depends on
one goes to every visitor, such as a page in the language that a middleware put in an
attribute, or a `GET` route that answers from the body of the request.
Add the value to the key:

```php
use Override;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;

use function is_string;

class AppCacheResponseMiddleware extends CacheResponseMiddleware
{
    #[Override]
    protected function getCacheKey(ServerRequestContract $request): string
    {
        $locale = $request->getAttributes()->get('locale');

        return parent::getCacheKey($request) . "\n" . (is_string($locale) ? $locale : '');
    }

    #[Override]
    protected function isCacheableRequest(ServerRequestContract $request): bool
    {
        // A middleware of this route checks the visitor, and a replay skips it
        return $request->getUri()->getPath() !== '/account'
            && parent::isCacheableRequest($request);
    }
}
```

The container publisher covers only `CacheResponseMiddleware` itself. Bind the
subclass in a service provider, and list the subclass in both middleware arrays in
place of the parent.

The write side stores only the response to a request that the read side passed on.
The read side adds the key to the attributes of that request, as
`valkyrja.http.responseCacheKey`. The write side stores nothing when a later
middleware changed a part of the key, or when a `RequestReceived` middleware
answered the request.

### How an entry lives

- Each entry is one JSON file. A response with bytes that are not valid UTF-8, such
  as an image or a compressed page, is sent and not stored.
- An entry expires after 1800 seconds. Override `getTtl()` to change the time. The
  next read deletes an expired entry, an entry that it cannot read, and an entry that
  `isCacheableResponse()` refuses.
- The middleware stores no response while an entry exists. It writes a new entry to a
  temporary file in the same directory and renames it, so no request reads a part of an
  entry.
- A replayed response has an `Age` header with the seconds since the middleware stored
  it. A request with a `Range` or an `If-None-Match` header gets the whole response.
- In debug mode the middleware still writes the cache, but it never reads it.
- A cache hit returns before route matching, so only the `SendingResponse` and
  `ResponseSent` stages still run.
- The `ResponseSent` side always calls the next middleware, including when it stores no
  entry.

Warning: the defaults know a visitor only by a cookie and by the `Authorization` header.
Override `isCacheableRequest()` in an application that uses another sign, such as an
`X-Api-Key` header or the address of the client. Otherwise the response to one visitor
goes to every other one.

Warning: the directory can grow without a limit. The middleware deletes an expired entry
only when a request with the same key arrives, and any visitor can send a new query each
time. Delete the files that are older than the lifetime on a schedule. Where a route
reads no query, also refuse a request that has one in `isCacheableRequest()`.

### Keep a response out of every cache

To keep a response out of the browser's cache and out of this cache, add
`NoCacheResponseMiddleware` to that route. It sets the `Cache-Control`, `Pragma`, and
`Expires` headers, and its `Cache-Control` holds `no-store`:

```php
use Valkyrja\Http\Server\Middleware\SendingResponse\NoCacheResponseMiddleware;

#[Route(path: '/account', name: 'account.show', sendingResponseMiddleware: [NoCacheResponseMiddleware::class])]
#[Handler([AccountRouteProvider::class, 'accountHandler'])]
public function account(): ResponseContract
{
    return new JsonResponse(['account' => []]);
}
```

## HttpResponseException

Prefer to return a response with the wanted status code. To fail from deep
inside application code, throw an `HttpResponseException`:

```php
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;

throw new HttpResponseException(StatusCode::NOT_FOUND, 'Resource not found.');
```

The `RequestHandler` catches every throwable. In debug mode it rethrows the
throwable. Otherwise, for an `HttpResponseException` it uses the attached
response when one is set. Without one, it builds a generic body from the
exception's status code and a trace code. Any other throwable produces a
generic 500 response. The `ThrowableCaught` middleware then runs and can replace
the response, and the `SendingResponse` and `ResponseSent` stages still follow.

## The HTTP client

`Http\Client` sends outbound requests behind one contract:
`ClientContract::sendRequest()` takes a `RequestContract` and returns a
`ResponseContract`. The server side uses the same message classes:

```php
use Valkyrja\Http\Client\Manager\Contract\ClientContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Request\Request;
use Valkyrja\Http\Message\Uri\Enum\Scheme;
use Valkyrja\Http\Message\Uri\Uri;

// $client is an injected ClientContract
$response = $client->sendRequest(
    new Request(
        uri: new Uri(scheme: Scheme::HTTPS, host: 'api.example.com', path: '/status'),
        method: RequestMethod::GET,
    )
);

$ok   = ! $response->getStatusCode()->isError();
$body = $response->getBody()->getContents();
```

Three implementations ship: `GuzzleClient` sends over Guzzle, `LogClient`
writes each request to the log without sending, and `NullClient` does nothing.
The default is `GuzzleClient`.

`HttpClientConfigContract::$defaultClient` selects the client. The container
publisher reads that contract from the config object passed to `App::run()`,
and the built-in `HttpConfig` does not implement it. To select another client,
extend `HttpConfig` and implement `HttpClientConfigContract`:

```php
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\App;
use Valkyrja\Http\Client\Data\Contract\HttpClientConfigContract;
use Valkyrja\Http\Client\Manager\Contract\ClientContract;
use Valkyrja\Http\Client\Manager\LogClient;

class AppHttpConfig extends HttpConfig implements HttpClientConfigContract
{
    /**
     * @param class-string<ClientContract> $defaultClient
     */
    public function __construct(
        public readonly string $defaultClient = LogClient::class,
    ) {
        parent::__construct(
            namespace: 'App',
            dir:       '/app',
            key:       'your-application-key',
        );
    }
}

App::run(new AppHttpConfig());
```

As with the [response-caching config](#response-caching), pass the
application's own values to `parent::__construct()`. The subclass constructor
replaces the parent's constructor.

`LogClient` and `NullClient` stand in during development and in tests, so code
that depends on `ClientContract` runs without a network.

`HttpClientLogConfigContract::$httpClientLogLogger` selects the logger that
`LogClient` writes to. The default is `LoggerContract::class`, which resolves
to the application's default logger. The property name starts with the
component name, because the log adapter of each component has a logger
setting. One config class can then set a different logger for each component,
and it can implement both contracts:

| Contract                      | Property              | Default                 |
| :---------------------------- | :-------------------- | :---------------------- |
| `HttpClientConfigContract`    | `defaultClient`       | `GuzzleClient::class`   |
| `HttpClientLogConfigContract` | `httpClientLogLogger` | `LoggerContract::class` |

The service provider publishes each contract as its own binding. It binds the
application config when that config implements the contract, and the default
implementation when it does not.

## PSR compatibility

The pipeline works exclusively with Valkyrja's own contracts. Wrapper classes in
`Psr/` subdirectories adapt the objects for third-party code that depends on
`psr/http-message` or `psr/http-server-handler`. Each wrapper holds a Valkyrja
object and delegates every call to it.

| Wrapper class                            | Implements               | Wraps                   |
| :--------------------------------------- | :----------------------- | :---------------------- |
| `Http\Message\Stream\Psr\Stream`         | `StreamInterface`        | `StreamContract`        |
| `Http\Message\Uri\Psr\Uri`               | `UriInterface`           | `UriContract`           |
| `Http\Message\Request\Psr\Request`       | `RequestInterface`       | `RequestContract`       |
| `Http\Message\Request\Psr\ServerRequest` | `ServerRequestInterface` | `ServerRequestContract` |
| `Http\Message\Response\Psr\Response`     | `ResponseInterface`      | `ResponseContract`      |
| `Http\Message\File\Psr\UploadedFile`     | `UploadedFileInterface`  | `UploadedFileContract`  |

```php
use Valkyrja\Http\Message\Response\Psr\Response as PsrResponse;

// $psrResponse satisfies Psr\Http\Message\ResponseInterface.
$psrResponse = new PsrResponse($response);
```

Static factories convert in the other direction: `PsrStreamFactory`,
`PsrUriFactory`, and `PsrRequestFactory` each have a `fromPsr()` method, and
`PsrHeaderFactory` and `PsrUploadedFileFactory` convert both ways.

`PsrRequestFactory::fromPsr()` flattens the PSR query, parsed body, and cookies
into bracket names. Each value must be a scalar. A null or any other non-scalar
value throws PHP's `InvalidArgumentException`.

A PSR-15 middleware that decodes a JSON body can put a null in the parsed body.
Have the middleware decode the body to an array, because a nested object also
throws. Then replace each null before the request reaches `fromPsr()`:

```php
$parsedBody = $psrRequest->getParsedBody();

if (is_array($parsedBody)) {
    // A form value cannot be null, so write each null as an empty string.
    array_walk_recursive($parsedBody, static function (mixed &$value): void {
        $value ??= '';
    });

    $psrRequest = $psrRequest->withParsedBody($parsedBody);
}
```

`Http\Server\Psr\RequestHandler` bridges PSR-15. Its `handle()` method converts
the incoming PSR-7 request, runs it through the Valkyrja request handler, and
returns the response in a PSR-7 wrapper. Give the bridge the container of the
request handler. Without the container, the response loses each cookie of the
[response cookie collection](#setting-cookies):

```php
use Valkyrja\Http\Server\Psr\RequestHandler as PsrRequestHandler;

$psrHandler = new PsrRequestHandler($requestHandler, $container);
```

## Request lifecycle

```mermaid
flowchart TD
    A([App::run]) --> B[Bootstrap - build ServerRequest from globals]
    B --> C[RequestReceived middleware]
    C -->|"cache hit / short-circuit"| G[SendingResponse middleware]
    C -->|throwable| J[ThrowableCaught middleware]
    C --> D{"Router: route matched?"}
    D -->|"no match: 404 / wrong method: 405"| E[RouteNotMatched middleware]
    D -->|matched| F[RouteMatched middleware]
    E -->|throwable| J
    E --> G
    F -->|"short-circuit"| G
    F -->|throwable| J
    F --> H[Route handler callable]
    H -->|throwable| J
    H --> I[RouteDispatched middleware]
    I -->|throwable| J
    I --> G
    J --> G
    G --> K[Send the response, close the session, finish the request]
    K --> L[ResponseSent middleware]
    L --> M([Process ends])
```

The `throwable` edges show non-debug dispatch. In debug mode the
`RequestHandler` rethrows the caught throwable, so the `ThrowableCaught`,
`SendingResponse`, and `ResponseSent` stages never run on that path. See
[SendingResponse](#sendingresponse).
