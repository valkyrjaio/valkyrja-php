<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\NativeChildContainer;
use Valkyrja\Queue\Application\Kernel\ChildApplication;
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Queue\Application\Kernel\Valkyrja;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ChildApplicationTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('queue.application.kernel.child-application.get-queue-providers');
    }

    public function testAnswersTheQueueContractWithItsOwnContainer(): void
    {
        $parentContainer = new Container();
        $childContainer  = new NativeChildContainer($parentContainer);
        $child           = new ChildApplication(new Valkyrja($parentContainer, new Config()), $childContainer);

        self::assertInstanceOf(ApplicationContract::class, $child);
        self::assertSame($childContainer, $child->getContainer());
    }

    public function testGetQueueProvidersForwardsToTheParent(): void
    {
        $parentContainer = new Container();
        $parent          = new Valkyrja($parentContainer, new Config(providers: [new QueueRouteComponentProviderFixture()]));
        $child           = new ChildApplication($parent, new NativeChildContainer($parentContainer));

        self::assertSame([QueueRouteProviderFixture::class], $child->getQueueProviders());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{parent?: array<string, mixed>} $input */
            $parentContainer = new Container();
            $parent          = new Valkyrja($parentContainer, new Config(...ConfigVectorFixture::arguments($input['parent'] ?? [])));

            return ProviderTreeFixture::idsOf(
                new ChildApplication($parent, new NativeChildContainer($parentContainer))->getQueueProviders()
            );
        });
    }
}
