<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry\Abstract;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Valkyrja as SharedValkyrja;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Grpc\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Queue\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\Abstract\App;
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract as QueueApplicationContract;
use Valkyrja\Queue\Application\Kernel\Valkyrja;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the boot steps that every Queue entry point shares.
 */
final class AppTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideStartVectors(): array
    {
        return VectorLoaderFixture::provide('queue.application.entry.app.start');
    }

    /**
     * Report whether a container binds a contract to the given object.
     *
     * @param class-string $id The binding id
     */
    private static function bindsVectorObject(ContainerContract $container, string $id, object $object): bool
    {
        return $container->has($id) && $container->getSingleton($id) === $object;
    }

    public function testAppBindsTheQueueApplicationUnderBothContracts(): void
    {
        $entry = new class extends App {};

        $app       = $entry::app(new QueueConfig(providers: []));
        $container = $app->getContainer();

        self::assertInstanceOf(Valkyrja::class, $app);
        self::assertSame($app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($app, $container->getSingleton(QueueApplicationContract::class));
    }

    public function testAppBindsTheConfigUnderTheQueueConfigContract(): void
    {
        $entry = new class extends App {};

        $config    = new QueueConfig(providers: []);
        $container = $entry::app($config)->getContainer();

        self::assertSame($config, $container->getSingleton(ConfigContract::class));
        self::assertSame($config, $container->getSingleton(QueueConfig::class));
        self::assertSame($config, $container->getSingleton(QueueConfigContract::class));
    }

    public function testBindStepsSkipTheQueueContractsForAnApplicationAndAConfigOfAnotherProtocol(): void
    {
        $entry = new class extends App {};

        $config    = new Config(providers: []);
        $container = new Container();
        $app       = new SharedValkyrja($container, $config);

        $entry::bindApplication($app, $container);
        $entry::bindConfig($config, $container);

        self::assertSame($app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($config, $container->getSingleton(Config::class));
        self::assertFalse($container->has(QueueApplicationContract::class));
        self::assertFalse($container->has(QueueConfigContract::class));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideStartVectors')]
    public function testStartVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{config: string} $input */
            $config = match ($input['config']) {
                'queue-config' => new QueueConfig(dir: Directory::$basePath),
                default        => throw new LogicException("No App vector config `{$input['config']}`"),
            };

            $entry       = new class extends App {};
            $application = $entry::start($config);
            $container   = $application->getContainer();

            return [
                'configContract'           => self::bindsVectorObject($container, ConfigContract::class, $config),
                'configClass'              => self::bindsVectorObject($container, $config::class, $config),
                'containerContract'        => self::bindsVectorObject($container, ContainerContract::class, $container),
                'applicationContract'      => self::bindsVectorObject($container, ApplicationContract::class, $application),
                'httpConfigContract'       => self::bindsVectorObject($container, HttpConfigContract::class, $config),
                'cliConfigContract'        => self::bindsVectorObject($container, CliConfigContract::class, $config),
                'grpcConfigContract'       => self::bindsVectorObject($container, GrpcConfigContract::class, $config),
                'queueConfigContract'      => self::bindsVectorObject($container, QueueConfigContract::class, $config),
                'queueApplicationContract' => self::bindsVectorObject($container, QueueApplicationContract::class, $application),
            ];
        });
    }
}
