<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Routing\Vector;

use ReflectionClass;
use RuntimeException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Routing\Collection\RouteCollection;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Contract\DynamicRouteContract;
use Valkyrja\Http\Routing\Data\Contract\ParameterContract;
use Valkyrja\Http\Routing\Data\Contract\RouteContract;
use Valkyrja\Http\Routing\Data\DynamicRoute;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Routing\Processor\Processor;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Http\Struct\Response\Contract\ResponseStructContract;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\FirstMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Routing\Middleware\SecondMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Struct\QueryRequestStructEnum;
use Valkyrja\Tests\Fixtures\Http\Struct\ResponseStructEnum;
use Valkyrja\Type\Contract\TypeContract;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Enum\CastType;
use Valkyrja\Type\Provider\TypeServiceProvider;

use function array_flip;
use function array_map;
use function array_search;
use function array_values;
use function constant;
use function is_array;
use function is_string;

/**
 * Builds the routes that an http routing vector describes as neutral data, and projects routing results back to it.
 */
final class RouteVectorFixture
{
    /**
     * The PHP class for each neutral middleware id.
     *
     * @var array<string, class-string>
     */
    private const array MIDDLEWARE = [
        'FirstMiddlewareFixture'  => FirstMiddlewareFixture::class,
        'SecondMiddlewareFixture' => SecondMiddlewareFixture::class,
    ];

    /**
     * Narrow a vector value to a map.
     *
     * @return array<string, mixed>
     */
    public static function map(mixed $value): array
    {
        if (! is_array($value)) {
            throw new RuntimeException('The vector value is not a map');
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * Narrow a vector value to a list of maps.
     *
     * @return list<array<string, mixed>>
     */
    public static function maps(mixed $value): array
    {
        if (! is_array($value)) {
            throw new RuntimeException('The vector value is not a list');
        }

        return array_values(array_map(self::map(...), $value));
    }

    /**
     * Get the response that every vector route handler returns.
     */
    public static function handler(ContainerContract $container, RouteContract $route): ResponseContract
    {
        return new Response();
    }

    /**
     * Build a route from a neutral route spec; a spec with parameters or a regex builds a dynamic route.
     *
     * @param array<string, mixed> $spec The route spec
     */
    public static function route(array $spec): RouteContract
    {
        $arguments = [
            'path'                      => (string) $spec['path'],
            'name'                      => (string) $spec['name'],
            'handler'                   => [self::class, 'handler'],
            'routeMatchedMiddleware'    => self::middlewareClasses($spec['routeMatchedMiddleware'] ?? []),
            'routeDispatchedMiddleware' => self::middlewareClasses($spec['routeDispatchedMiddleware'] ?? []),
            'throwableCaughtMiddleware' => self::middlewareClasses($spec['throwableCaughtMiddleware'] ?? []),
            'sendingResponseMiddleware' => self::middlewareClasses($spec['sendingResponseMiddleware'] ?? []),
            'responseSentMiddleware'    => self::middlewareClasses($spec['responseSentMiddleware'] ?? []),
            'requestStruct'             => isset($spec['requestStruct']) ? self::requestStruct((string) $spec['requestStruct']) : null,
            'responseStruct'            => isset($spec['responseStruct']) ? self::responseStruct((string) $spec['responseStruct']) : null,
        ];

        if (isset($spec['methods'])) {
            $arguments['requestMethods'] = self::methods($spec['methods']);
        }

        if (isset($spec['parameters']) || isset($spec['regex'])) {
            /** @var list<array<string, mixed>> $parameters */
            $parameters = $spec['parameters'] ?? [];

            return new DynamicRoute(...[
                ...$arguments,
                'regex'      => (string) ($spec['regex'] ?? ''),
                'parameters' => self::parameters($parameters),
            ]);
        }

        return new Route(...$arguments);
    }

    /**
     * Build a collection from neutral route specs, processing each route the way a collector does before it adds one.
     *
     * @param list<array<string, mixed>> $specs The route specs
     */
    public static function collection(array $specs): RouteCollection
    {
        $collection = new RouteCollection();
        $processor  = new Processor();

        foreach ($specs as $spec) {
            $collection->add($processor->route(self::route($spec)));
        }

        return $collection;
    }

    /**
     * Get a container, holding every type that a cast type names when the cast types are bound.
     */
    public static function container(bool $castTypesBound): Container
    {
        $container = new Container();

        if ($castTypesBound) {
            foreach (new TypeServiceProvider()->publishers() as $publisher) {
                $publisher($container);
            }
        }

        return $container;
    }

    /**
     * Build parameters from neutral parameter specs.
     *
     * @param list<array<string, mixed>> $specs The parameter specs
     *
     * @return list<ParameterContract>
     */
    public static function parameters(array $specs): array
    {
        return array_map(self::parameter(...), $specs);
    }

    /**
     * Build a parameter from a neutral parameter spec.
     *
     * @param array<string, mixed> $spec The parameter spec
     */
    public static function parameter(array $spec): Parameter
    {
        /** @var array<string, mixed>|null $cast */
        $cast = $spec['cast'] ?? null;
        /** @var array<array-key, mixed>|string|int|bool|float|null $default */
        $default = $spec['default'] ?? null;
        /** @var array<array-key, mixed>|string|int|bool|float|null $value */
        $value = $spec['value'] ?? null;

        return new Parameter(
            name: (string) $spec['name'],
            regex: self::regex((string) $spec['regex']),
            cast: $cast !== null ? self::cast($cast) : null,
            isOptional: (bool) ($spec['isOptional'] ?? false),
            shouldCapture: (bool) ($spec['shouldCapture'] ?? true),
            default: $default,
            value: $value,
        );
    }

    /**
     * Build a cast from a neutral cast spec, whose type is a cast type case name.
     *
     * @param array<string, mixed> $spec The cast spec
     */
    public static function cast(array $spec): Cast
    {
        /** @var CastType $type */
        $type = constant(CastType::class . '::' . (string) $spec['type']);

        return new Cast(
            type: $type,
            convert: (bool) ($spec['convert'] ?? true),
        );
    }

    /**
     * Get the cast type case name of a cast.
     */
    public static function castTypeName(Cast $cast): string
    {
        return CastType::from($cast->type)->name;
    }

    /**
     * Get the pattern of a Regex constant name.
     */
    public static function regex(string $name): string
    {
        /** @var string $regex */
        $regex = constant(Regex::class . '::' . $name);

        return $regex;
    }

    /**
     * Get the first Regex constant name whose pattern is the given pattern.
     */
    public static function regexName(string $regex): string
    {
        $name = array_search($regex, new ReflectionClass(Regex::class)->getConstants(), true);

        return is_string($name)
            ? $name
            : throw new RuntimeException("No Regex constant holds the pattern $regex");
    }

    /**
     * Get the request methods of neutral method names.
     *
     * @return list<RequestMethod>
     */
    public static function methods(mixed $methods): array
    {
        /** @var list<string> $methods */
        return array_map(RequestMethod::from(...), $methods);
    }

    /**
     * Get the neutral method names of request methods.
     *
     * @param array<array-key, RequestMethod> $methods The request methods
     *
     * @return list<string>
     */
    public static function methodNames(array $methods): array
    {
        return array_values(array_map(static fn (RequestMethod $method): string => $method->value, $methods));
    }

    /**
     * Get the middleware classes of neutral middleware ids.
     *
     * @return list<class-string>
     */
    public static function middlewareClasses(mixed $ids): array
    {
        /** @var list<string> $ids */
        return array_map(static fn (string $id): string => self::MIDDLEWARE[$id], $ids);
    }

    /**
     * Get the neutral middleware ids of middleware classes.
     *
     * @param array<array-key, class-string> $classes The middleware classes
     *
     * @return list<string>
     */
    public static function middlewareIds(array $classes): array
    {
        $ids = array_flip(self::MIDDLEWARE);

        return array_values(array_map(static fn (string $class): string => $ids[$class], $classes));
    }

    /**
     * Get the request struct of a neutral struct id.
     */
    public static function requestStruct(string $id): RequestStructContract
    {
        return match ($id) {
            'QueryRequestStructFixture' => QueryRequestStructEnum::first,
            default                     => throw new RuntimeException("No request struct fixture is mapped to $id"),
        };
    }

    /**
     * Get the response struct of a neutral struct id.
     */
    public static function responseStruct(string $id): ResponseStructContract
    {
        return match ($id) {
            'ResponseStructFixture' => ResponseStructEnum::first,
            default                 => throw new RuntimeException("No response struct fixture is mapped to $id"),
        };
    }

    /**
     * Get the neutral id of a struct.
     */
    public static function structId(RequestStructContract|ResponseStructContract $struct): string
    {
        return match ($struct::class) {
            QueryRequestStructEnum::class => 'QueryRequestStructFixture',
            ResponseStructEnum::class     => 'ResponseStructFixture',
            default                       => $struct::class,
        };
    }

    /**
     * Project a matched route to its name and the value of each parameter, or null when nothing matched.
     *
     * @return array{name: string, parameters: array<string, mixed>}|null
     */
    public static function projectMatch(RouteContract|null $route): array|null
    {
        if ($route === null) {
            return null;
        }

        $parameters = [];

        if ($route instanceof DynamicRouteContract) {
            foreach ($route->getParameters() as $parameter) {
                $value = $parameter->getValue();

                $parameters[$parameter->getName()] = $value instanceof TypeContract
                    ? ['type' => $value->asValue()]
                    : $value;
            }
        }

        return [
            'name'       => $route->getName(),
            'parameters' => $parameters,
        ];
    }
}
