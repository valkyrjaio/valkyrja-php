<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Middleware\Trait;

use LogicException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Fixtures\Http\Middleware\Abstract\VectorMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\FirstMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\MiddlewareRunRecorderFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\SecondMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\Vector\ShortCircuitMiddlewareFixture;

use function array_map;
use function array_values;

/**
 * Builds the container and the middleware lists that the middleware handler vectors name.
 */
trait MiddlewareHandlerVectorTrait
{
    /**
     * Create a container that binds each vector middleware fixture to one recorder.
     */
    protected static function createVectorMiddlewareContainer(MiddlewareRunRecorderFixture $recorder): Container
    {
        $container = new Container();

        $container->bind(FirstMiddlewareFixture::class, static fn (): FirstMiddlewareFixture => new FirstMiddlewareFixture($recorder));
        $container->bind(SecondMiddlewareFixture::class, static fn (): SecondMiddlewareFixture => new SecondMiddlewareFixture($recorder));
        $container->bind(ShortCircuitMiddlewareFixture::class, static fn (): ShortCircuitMiddlewareFixture => new ShortCircuitMiddlewareFixture($recorder));

        return $container;
    }

    /**
     * Map the neutral middleware names of a vector to the fixture classes.
     *
     * @param array<array-key, string> $names The neutral names
     *
     * @return list<class-string<VectorMiddlewareFixture>>
     */
    protected static function vectorMiddlewareClasses(array $names): array
    {
        return array_values(array_map(
            static fn (string $name): string => match ($name) {
                'FirstMiddlewareFixture'        => FirstMiddlewareFixture::class,
                'SecondMiddlewareFixture'       => SecondMiddlewareFixture::class,
                'ShortCircuitMiddlewareFixture' => ShortCircuitMiddlewareFixture::class,
                default                         => throw new LogicException("Unknown vector middleware $name"),
            },
            $names
        ));
    }
}
