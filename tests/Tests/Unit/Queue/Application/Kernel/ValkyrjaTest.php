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
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Queue\Application\Kernel\Valkyrja;
use Valkyrja\Queue\Application\Provider\Contract\ComponentProviderContract;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Queue\Application\Provider\SharedContractComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ValkyrjaTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('queue.application.kernel.valkyrja.get-queue-providers');
    }

    public function testImplementsTheQueueContract(): void
    {
        self::assertInstanceOf(ApplicationContract::class, new Valkyrja(new Container(), new Config()));
    }

    public function testGetQueueProvidersReadsAProviderOfTheQueueContract(): void
    {
        $application = new Valkyrja(new Container(), new Config(providers: [new QueueRouteComponentProviderFixture()]));

        self::assertSame([QueueRouteProviderFixture::class], $application->getQueueProviders());
    }

    public function testGetQueueProvidersPassesOverAProviderOfTheSharedContract(): void
    {
        $provider    = new SharedContractComponentProviderFixture();
        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame([QueueRouteProviderFixture::class], $provider->getQueueProviders($application));
        self::assertSame([$provider], $application->getProviders());
        self::assertSame([], $application->getQueueProviders());
    }

    public function testGetQueueProvidersKeepsItsCollection(): void
    {
        $calls    = 0;
        $provider = self::createStub(ComponentProviderContract::class);
        $provider->method('getQueueProviders')->willReturnCallback(static function () use (&$calls): array {
            $calls++;

            return [new QueueRouteProviderFixture()];
        });

        $application = new Valkyrja(new Container(), new Config(providers: [$provider]));

        self::assertSame($application->getQueueProviders(), $application->getQueueProviders());
        self::assertSame(1, $calls);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $application = new Valkyrja(new Container(), new Config(...ConfigVectorFixture::arguments($input)));

            return ProviderTreeFixture::idsOf($application->getQueueProviders());
        });
    }
}
