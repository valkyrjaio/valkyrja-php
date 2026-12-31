<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Application\Provider\Tree;

use LogicException;
use ReflectionClass;
use Valkyrja\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\Abstract\TreeLeafProviderFixture;

use function array_map;
use function array_search;
use function array_values;
use function file_get_contents;
use function is_string;
use function json_decode;
use function preg_replace;
use function str_ends_with;
use function strlen;
use function strtolower;
use function substr;

use const JSON_THROW_ON_ERROR;

/**
 * The provider-tree vector fixture: maps each neutral provider id to its fixture class, and each provider back to its id.
 */
final class ProviderTreeFixture
{
    /**
     * The fixture class of each component provider id, one distinct class per id.
     *
     * @var array<non-empty-string, class-string<TreeComponentProviderFixture|TreeSharedContractProviderFixture>>
     */
    public const array COMPONENT_CLASSES = [
        'root'                      => TreeRootProviderFixture::class,
        'cli-component'             => TreeCliComponentProviderFixture::class,
        'http-component'            => TreeHttpComponentProviderFixture::class,
        'event-component'           => TreeEventComponentProviderFixture::class,
        'cli-route-component'       => TreeCliRouteComponentProviderFixture::class,
        'http-route-component'      => TreeHttpRouteComponentProviderFixture::class,
        'queue-route-component'     => TreeQueueRouteComponentProviderFixture::class,
        'grpc-route-component'      => TreeGrpcRouteComponentProviderFixture::class,
        'deep'                      => TreeDeepProviderFixture::class,
        'shared-a'                  => TreeSharedAProviderFixture::class,
        'shared-b'                  => TreeSharedBProviderFixture::class,
        'shared-leaf'               => TreeSharedLeafProviderFixture::class,
        'cycle-a'                   => TreeCycleAProviderFixture::class,
        'cycle-b'                   => TreeCycleBProviderFixture::class,
        'self-cycle'                => TreeSelfCycleProviderFixture::class,
        'duplicate-leaf-a'          => TreeDuplicateLeafAProviderFixture::class,
        'duplicate-leaf-b'          => TreeDuplicateLeafBProviderFixture::class,
        'shared-contract-component' => TreeSharedContractProviderFixture::class,
    ];

    /**
     * @param array<string, array<string, list<string>>> $componentProviders The tree, keyed by provider id
     */
    public function __construct(
        private readonly array $componentProviders = [],
    ) {
    }

    /**
     * Read the tree from a copy of the providers.json fixture, or create an empty tree when no fixture is given.
     */
    public static function fromFile(string|null $path): self
    {
        if ($path === null) {
            return new self();
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new LogicException("Cannot read the provider tree $path");
        }

        /** @var array{componentProviders: array<string, array<string, list<string>>>} $data */
        $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        return new self($data['componentProviders']);
    }

    /**
     * Get the neutral id of a component provider fixture class.
     */
    public static function idOfClass(string $class): string
    {
        $id = array_search($class, self::COMPONENT_CLASSES, true);

        if (! is_string($id)) {
            throw new LogicException("$class is not a provider-tree fixture class");
        }

        return $id;
    }

    /**
     * Get the neutral id of a provider: a tree fixture's own id, or the kebab-case name of a framework provider.
     */
    public static function idOf(object $provider): string
    {
        if ($provider instanceof TreeComponentProviderFixture || $provider instanceof TreeSharedContractProviderFixture) {
            return $provider->getTreeId();
        }

        if ($provider instanceof TreeLeafProviderFixture) {
            return $provider->id;
        }

        // A framework component provider's id is its short name without the suffix, in kebab case.
        $name   = new ReflectionClass($provider)->getShortName();
        $suffix = 'ComponentProvider';

        if (str_ends_with($name, $suffix)) {
            $name = substr($name, 0, -strlen($suffix));
        }

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
    }

    /**
     * Get the neutral id of each provider, in order.
     *
     * @param array<array-key, object> $providers The providers
     *
     * @return list<string>
     */
    public static function idsOf(array $providers): array
    {
        return array_values(array_map(self::idOf(...), $providers));
    }

    /**
     * Construct the component provider fixture for a neutral id.
     */
    public function make(string $id): ComponentProviderContract
    {
        $class = self::COMPONENT_CLASSES[$id] ?? throw new LogicException("No provider-tree fixture class for `$id`");

        return new $class($this);
    }

    /**
     * Construct the component provider fixture for each neutral id, in order.
     *
     * @param list<string> $ids The neutral ids
     *
     * @return list<ComponentProviderContract>
     */
    public function makeAll(array $ids): array
    {
        return array_map($this->make(...), $ids);
    }

    /**
     * Get the ids one provider lists for one kind: components, container, event, cli, http, queue, or grpc.
     *
     * @return list<string>
     */
    public function listOf(string $id, string $kind): array
    {
        return $this->componentProviders[$id][$kind]
            ?? throw new LogicException("The provider tree has no `$kind` list for `$id`");
    }
}
