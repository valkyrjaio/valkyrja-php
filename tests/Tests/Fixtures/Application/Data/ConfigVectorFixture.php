<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Data;

use Closure;
use LogicException;
use ReflectionClass;
use Valkyrja\Application\Constant\ApplicationInfo;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;

use function array_fill;
use function array_flip;
use function array_map;
use function array_values;
use function count;
use function is_array;
use function is_int;
use function is_string;
use function preg_replace;
use function str_ends_with;
use function strlen;
use function strtolower;
use function strval;
use function substr;

/**
 * Turns the neutral input of the application config vectors into config arguments, and a config back into neutral data.
 */
final class ConfigVectorFixture
{
    /**
     * The fixture class of each middleware id that a vector input names.
     *
     * @var array<non-empty-string, class-string>
     */
    public const array MIDDLEWARE_CLASSES = [
        'first-middleware' => FirstMiddlewareFixture::class,
    ];

    /**
     * Get the named constructor arguments of a config from a vector input.
     *
     * @param array<string, mixed> $input    The vector input
     * @param Closure|null         $callback The callback to list once for each callback the input counts
     *
     * @return array<string, mixed>
     */
    public static function arguments(array $input, Closure|null $callback = null): array
    {
        $tree      = ProviderTreeFixture::fromFile(isset($input['tree']) && is_string($input['tree']) ? $input['tree'] : null);
        $arguments = [];

        foreach ($input as $name => $value) {
            // The tree is the fixture the provider ids resolve against, not a config argument.
            if ($name === 'tree') {
                continue;
            }

            $arguments[$name] = match (true) {
                $name === 'providers'                   => $tree->makeAll(self::stringList($value)),
                $name === 'callbacks' && is_int($value) => $value > 0 ? array_fill(0, $value, $callback ?? static function (): void {}) : [],
                str_ends_with($name, 'Middleware')      => array_map(self::middlewareClass(...), self::stringList($value)),
                default                                 => $value,
            };
        }

        return $arguments;
    }

    /**
     * Project the settings every config contract declares to neutral data.
     *
     * @return array<string, mixed>
     */
    public static function project(ConfigContract $config): array
    {
        return [
            'namespace'                 => $config->namespace,
            'dir'                       => $config->dir,
            'version'                   => $config->version,
            'versionIsFrameworkVersion' => $config->version === ApplicationInfo::VERSION,
            'environment'               => $config->environment,
            'debugMode'                 => $config->debugMode,
            'timezone'                  => $config->timezone,
            'key'                       => $config->key,
            'keyIsSet'                  => $config->key !== '',
            'dataPath'                  => $config->dataPath,
            'dataNamespace'             => $config->dataNamespace,
            'providers'                 => ProviderTreeFixture::idsOf($config->providers),
            'callbacks'                 => count($config->callbacks),
        ];
    }

    /**
     * Get the neutral id of each middleware class, in order.
     *
     * @param array<array-key, class-string> $middleware The middleware classes
     *
     * @return list<string>
     */
    public static function middlewareIds(array $middleware): array
    {
        return array_values(array_map(self::middlewareId(...), $middleware));
    }

    /**
     * Get the neutral id of one middleware class: a fixture's own id, or the kebab-case name of a framework middleware.
     *
     * @param class-string $class The middleware class
     */
    public static function middlewareId(string $class): string
    {
        $fixtureIds = array_flip(self::MIDDLEWARE_CLASSES);

        if (isset($fixtureIds[$class])) {
            return $fixtureIds[$class];
        }

        // A framework middleware's id is its short name without the suffix, in kebab case.
        $name   = new ReflectionClass($class)->getShortName();
        $suffix = 'Middleware';

        if (str_ends_with($name, $suffix)) {
            $name = substr($name, 0, -strlen($suffix));
        }

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
    }

    /**
     * Get the fixture class of a middleware id.
     *
     * @return class-string
     */
    private static function middlewareClass(string $id): string
    {
        return self::MIDDLEWARE_CLASSES[$id] ?? throw new LogicException("No middleware fixture class for `$id`");
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            throw new LogicException('The vector input is not a list');
        }

        return array_values(array_map(strval(...), $value));
    }
}
