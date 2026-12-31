<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Container\Vector;

use Closure;
use LogicException;
use ReflectionClass;
use Throwable;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\ChildContainer;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;

use function array_keys;
use function array_map;
use function count;
use function is_array;
use function is_object;
use function is_scalar;
use function sort;

/**
 * Runs the steps of a container vector over the containers the steps name, and projects each result.
 */
final class ContainerStepRunnerFixture
{
    /**
     * The name of the object that a step with no `on` runs on.
     */
    private const string FIRST = 'parent';

    /**
     * The containers of the case, by the name the steps give them.
     *
     * @var array<string, ContainerContract>
     */
    private array $containers = [];

    /**
     * The case objects, by label. The first use of a label creates the object.
     *
     * @var array<string, LabeledObjectFixture>
     */
    private array $caseObjects = [];

    /**
     * The unprojected result of each top-level step, for `same`.
     *
     * @var list<mixed>
     */
    private array $results = [];

    /**
     * Run the steps of one case, and return the projected result of each step.
     *
     * @param list<array<string, mixed>> $steps The steps of the case
     *
     * @return list<mixed>
     */
    public static function runSteps(array $steps): array
    {
        return new self()->run($steps);
    }

    /**
     * Project the result of one call to neutral data.
     */
    private static function project(string $call, mixed $result): mixed
    {
        return match ($call) {
            'get', 'getService', 'getSingleton', 'getAliased'   => self::label($result),
            'getData'                                           => $result instanceof ContainerData ? self::projectData($result) : $result,
            'has', 'isService', 'isSingleton', 'isSingletonBinding', 'isSingletonInstance', 'isAlias',
            'isDeferred', 'isPublished', 'getAliasedId', 'same' => $result,
            default                                             => null,
        };
    }

    /**
     * Give the label of a resolved object, or its short class name when it carries no label.
     */
    private static function label(mixed $result): mixed
    {
        if ($result instanceof LabeledObjectFixture) {
            return $result->label;
        }

        return is_object($result) ? new ReflectionClass($result)->getShortName() : $result;
    }

    /**
     * Project container data to its aliases and the sorted ids of its other parts.
     *
     * @return array{aliases: array<string, string>, callbacks: list<string>, services: list<string>, singletons: list<string>}
     */
    private static function projectData(ContainerData $data): array
    {
        return [
            'aliases'    => $data->aliases,
            'callbacks'  => self::sortedKeys($data->callbacks),
            'services'   => self::sortedKeys($data->services),
            'singletons' => self::sortedKeys($data->singletons),
        ];
    }

    /**
     * @param array<array-key, mixed> $map The map
     *
     * @return list<string>
     */
    private static function sortedKeys(array $map): array
    {
        $keys = array_map(strval(...), array_keys($map));

        sort($keys);

        return $keys;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function steps(mixed $value): array
    {
        /** @var list<array<string, mixed>> */
        return self::map($value);
    }

    /**
     * @return class-string
     */
    private static function classString(mixed $value): string
    {
        /** @var class-string */
        return (string) $value;
    }

    /**
     * @param list<array<string, mixed>> $steps The steps of the case
     *
     * @return list<mixed>
     */
    private function run(array $steps): array
    {
        // A case that constructs the first object passes its data; every other case starts empty.
        if (($steps[0]['call'] ?? null) !== 'construct') {
            $this->containers[self::FIRST] = new Container();
        }

        $projected = [];
        $last      = count($steps) - 1;

        foreach ($steps as $index => $step) {
            $call = (string) $step['call'];

            try {
                $result = $this->runStep($this->containers[(string) ($step['on'] ?? self::FIRST)] ?? null, $step);
            } catch (Throwable $throwable) {
                // A throws case applies to the last step only, so an earlier throw is a failure of its own.
                if ($index === $last) {
                    throw $throwable;
                }

                throw new LogicException("Step $index `$call` threw " . $throwable::class . ': ' . $throwable->getMessage(), 0, $throwable);
            }

            $this->results[] = $result;
            $projected[]     = ($step['catches'] ?? false) === true ? $result : self::project($call, $result);
        }

        return $projected;
    }

    /**
     * Run one step, and give the name of the throwable it caught when the step names `catches`.
     *
     * @param array<string, mixed> $step The step
     */
    private function runStep(ContainerContract|null $container, array $step): mixed
    {
        if (($step['catches'] ?? false) !== true) {
            return $this->call($container, $step);
        }

        try {
            $this->call($container, $step);
        } catch (Throwable $throwable) {
            return new ReflectionClass($throwable)->getShortName();
        }

        return null;
    }

    /**
     * Call the container method that the step names.
     *
     * @param array<string, mixed> $step The step
     */
    private function call(ContainerContract|null $container, array $step): mixed
    {
        $call = (string) $step['call'];
        /** @var list<mixed> $args */
        $args = $step['args'] ?? [];

        if ($call === 'construct') {
            $this->containers[self::FIRST] = new Container($this->data(self::map($args[0] ?? [])));

            return null;
        }

        if ($container === null) {
            throw new LogicException('Step `' . $call . '` names `' . (string) ($step['on'] ?? self::FIRST) . '`, and no step created it');
        }

        // The first argument is the id, except for `register`, `setFromData` and `same`, which ignore it.
        /** @var class-string $id */
        $id = is_scalar($args[0] ?? null) ? (string) $args[0] : '';

        return match ($call) {
            'createChild'         => $this->createChild($container, $id, self::map($args[1] ?? [])),
            'same'                => $this->results[(int) $args[0]] === $this->results[(int) $args[1]],
            'bind'                => $container->bind($id, $this->factory($id, self::map($args[1] ?? []))),
            'bindSingleton'       => $container->bindSingleton($id, $this->factory($id, self::map($args[1] ?? []))),
            'bindAlias'           => $container->bindAlias($id, self::classString($args[1] ?? '')),
            'setSingleton'        => $container->setSingleton($id, $this->caseObject((string) ($args[1] ?? $id), isset($args[1]))),
            'register'            => $container->register(new PublishersProviderFixture($this->publishers(self::map(self::map($args[0] ?? [])['publishers'] ?? [])))),
            'setFromData'         => $container->setFromData($this->data(self::map($args[0] ?? []))),
            'getData'             => $container->getData(),
            'has'                 => $container->has($id),
            'isService'           => $container->isService($id),
            'isSingleton'         => $container->isSingleton($id),
            'isSingletonBinding'  => $container->isSingletonBinding($id),
            'isSingletonInstance' => $container->isSingletonInstance($id),
            'isAlias'             => $container->isAlias($id),
            'isDeferred'          => $container->isDeferred($id),
            'isPublished'         => $container->isPublished($id),
            'publish'             => $container->publish($id),
            'get'                 => $container->get($id),
            'getService'          => $container->getService($id),
            'getSingleton'        => $container->getSingleton($id),
            'getAliased'          => $container->getAliased($id),
            'getAliasedId'        => $container->getAliasedId($id),
            default               => throw new LogicException("The step call `$call` is not a container vector call"),
        };
    }

    /**
     * Run nested steps on the container that a factory or a publisher receives.
     *
     * @param list<array<string, mixed>> $steps The nested steps
     */
    private function runNested(ContainerContract $container, array $steps): void
    {
        foreach ($steps as $step) {
            $this->runStep($container, $step);
        }
    }

    /**
     * Create a child of a container, with or without a copy of the parent's data.
     *
     * @param array<string, mixed> $options The `snapshot` option
     */
    private function createChild(ContainerContract $parent, string $name, array $options): null
    {
        $data = ($options['snapshot'] ?? false) === true
            ? $parent->getData()
            : new ContainerData();

        $this->containers[$name] = new ChildContainer($parent, $data);

        return null;
    }

    /**
     * Build the factory that a factory spec describes.
     *
     * @param array<string, mixed> $spec The factory spec
     *
     * @return Closure(ContainerContract): (object|null)
     */
    private function factory(string $id, array $spec): Closure
    {
        return function (ContainerContract $container) use ($id, $spec): object|null {
            /** @var list<array<string, mixed>> $runs */
            $runs = $spec['runs'] ?? [];

            $this->runNested($container, $runs);

            if (($spec['returnsNothing'] ?? false) === true) {
                return null;
            }

            if (isset($spec['returns'])) {
                return $this->caseObject((string) $spec['returns'], true);
            }

            return new LabeledObjectFixture((string) ($spec['builds'] ?? $id));
        };
    }

    /**
     * Build the publishers that a `register` spec describes. A null publisher stays null, which cannot be called.
     *
     * @param array<string, mixed> $publishers The steps, or null, for each id
     *
     * @return array<string, (Closure(ContainerContract): void)|null>
     */
    private function publishers(array $publishers): array
    {
        $callbacks = [];

        foreach ($publishers as $id => $steps) {
            $callbacks[$id] = is_array($steps) ? $this->publisher(self::steps($steps)) : null;
        }

        return $callbacks;
    }

    /**
     * Build one publish callback that runs the given steps.
     *
     * @param list<array<string, mixed>> $steps The steps
     *
     * @return Closure(ContainerContract): void
     */
    private function publisher(array $steps): Closure
    {
        return function (ContainerContract $container) use ($steps): void {
            $this->runNested($container, $steps);
        };
    }

    /**
     * Build the container data that a data spec describes.
     *
     * @param array<string, mixed> $spec The `aliases`, `callbacks`, `services` and `singletons` of the data
     */
    private function data(array $spec): ContainerData
    {
        $callbacks = [];

        foreach (self::map($spec['callbacks'] ?? []) as $id => $steps) {
            $callbacks[$id] = $this->publisher(self::steps($steps));
        }

        $services = [];

        foreach (self::map($spec['services'] ?? []) as $id => $factory) {
            $services[$id] = $this->factory($id, self::map($factory));
        }

        // PHP keys its singleton markers by id, so the neutral list becomes a map of each id to itself.
        $singletons = [];

        foreach (self::map($spec['singletons'] ?? []) as $id) {
            $singletons[(string) $id] = (string) $id;
        }

        /** @var array<class-string, class-string> $aliases */
        $aliases = self::map($spec['aliases'] ?? []);

        /**
         * @var array<class-string, callable(ContainerContract):void>                            $callbacks
         * @var array<class-string, callable(ContainerContract, array<array-key, mixed>):object> $services
         * @var array<class-string, class-string>                                                $singletons
         */
        return new ContainerData(
            aliases: $aliases,
            callbacks: $callbacks,
            services: $services,
            singletons: $singletons,
        );
    }

    /**
     * Get the case object with a label, or a new object with that label.
     */
    private function caseObject(string $label, bool $shared): LabeledObjectFixture
    {
        if (! $shared) {
            return new LabeledObjectFixture($label);
        }

        return $this->caseObjects[$label] ??= new LabeledObjectFixture($label);
    }
}
