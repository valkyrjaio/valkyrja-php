<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Application\Entry;

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use TypeError;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Application\Entry\App;
use Valkyrja\Cli\Application\Kernel\Contract\ApplicationContract as CliApplicationContract;
use Valkyrja\Cli\Application\Kernel\Valkyrja;
use Valkyrja\Cli\Interaction\Input\Contract\InputContract;
use Valkyrja\Cli\Server\Handler\Contract\InputHandlerContract;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Tests\Fixtures\Cli\Application\Entry\AppFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Cli entry point.
 */
#[RunTestsInSeparateProcesses]
final class AppTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideStartVectors(): array
    {
        return VectorLoaderFixture::provide('cli.application.entry.app.start');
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

    public function testRunThrowsWhenBaseConfigPassed(): void
    {
        $this->expectException(TypeError::class);

        App::run(config: new Config());
    }

    public function testRunBootstrapsAndDispatchesInputHandler(): void
    {
        $_SERVER['argv'] = ['cli'];

        $handler = $this->createMock(InputHandlerContract::class);
        $handler->expects($this->once())
            ->method('run')
            ->with(self::isInstanceOf(InputContract::class));

        $container = $this->createMock(ContainerContract::class);
        $container->expects($this->once())
            ->method('getSingleton')
            ->with(InputHandlerContract::class)
            ->willReturn($handler);

        $app = $this->createMock(ApplicationContract::class);
        $app->expects($this->once())->method('getContainer')->willReturn($container);
        $app->expects($this->once())->method('getDebugMode')->willReturn(false);

        $entry = new class extends App {
            public static ApplicationContract $appMock;

            #[Override]
            public static function start(ConfigContract $config): ApplicationContract
            {
                return self::$appMock;
            }
        };
        $entry::$appMock = $app;

        $entry::run(new CliConfig());
    }

    public function testRunCallsAnOverriddenBootstrapThrowableHandler(): void
    {
        $_SERVER['argv'] = ['cli'];

        $handler = self::createStub(InputHandlerContract::class);

        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($handler);

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        $entry = new class extends App {
            public static ApplicationContract $appMock;

            /** @var array{ApplicationContract, ContainerContract}[] */
            public static array $bootstrapped = [];

            #[Override]
            public static function start(ConfigContract $config): ApplicationContract
            {
                return self::$appMock;
            }

            #[Override]
            public static function bootstrapThrowableHandler(ApplicationContract $app, ContainerContract $container): void
            {
                self::$bootstrapped[] = [$app, $container];
            }
        };
        $entry::$appMock = $app;

        $entry::run(new CliConfig());

        self::assertSame([[$app, $container]], $entry::$bootstrapped);
    }

    public function testGetInputDefaults(): void
    {
        $_SERVER['argv'] = [];

        $input = AppFixture::getInputExposed(new CliConfig());

        self::assertSame('valkyrja', $input->getCaller());
        self::assertSame('list', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testGetInputWithCustomApplicationName(): void
    {
        $_SERVER['argv'] = [];

        $input = AppFixture::getInputExposed(new CliConfig(applicationName: 'test'));

        self::assertSame('test', $input->getCaller());
        self::assertSame('list', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testGetInputWithCustomCommandName(): void
    {
        $_SERVER['argv'] = [];

        $input = AppFixture::getInputExposed(new CliConfig(defaultCommandName: 'test'));

        self::assertSame('valkyrja', $input->getCaller());
        self::assertSame('test', $input->getCommandName());
        self::assertEmpty($input->getArguments());
        self::assertEmpty($input->getOptions());
    }

    public function testGetInputFromGlobals(): void
    {
        $_SERVER['argv'] = [
            'cli',
            'command',
            '-t',
            '-v=value',
            '--value',
            '--value2=test',
            'argument',
            'argument2',
        ];

        $input = AppFixture::getInputExposed(new CliConfig());

        self::assertSame('cli', $input->getCaller());
        self::assertSame('command', $input->getCommandName());
        self::assertCount(2, $input->getArguments());
        self::assertCount(4, $input->getOptions());
    }

    public function testGetInputWithoutServerArgv(): void
    {
        // A process started without argv registered, such as a non-CLI SAPI,
        // reaches the fallback rather than reading a missing global
        unset($_SERVER['argv']);

        $input = AppFixture::getInputExposed(new CliConfig());

        self::assertSame('valkyrja', $input->getCaller());
        self::assertSame([], $input->getArguments());
    }

    public function testAppBindsOneApplicationUnderBothContracts(): void
    {
        $application = App::app(new CliConfig());
        $container   = $application->getContainer();

        self::assertInstanceOf(Valkyrja::class, $application);
        self::assertSame($application, $container->getSingleton(ApplicationContract::class));
        self::assertSame($application, $container->getSingleton(CliApplicationContract::class));
    }

    public function testAppBindsTheConfigUnderTheCliContract(): void
    {
        $config    = new CliConfig();
        $container = App::app($config)->getContainer();

        self::assertSame($config, $container->getSingleton(ConfigContract::class));
        self::assertSame($config, $container->getSingleton(CliConfigContract::class));
    }

    public function testAppLeavesTheCliConfigContractUnboundForAnotherConfig(): void
    {
        $container = App::app(new Config(providers: []))->getContainer();

        self::assertFalse($container->has(CliConfigContract::class));
    }

    public function testBindApplicationLeavesTheCliContractUnboundForAnotherApplication(): void
    {
        $container   = new Container();
        $application = self::createStub(ApplicationContract::class);

        App::bindApplication($application, $container);

        self::assertSame($application, $container->getSingleton(ApplicationContract::class));
        self::assertFalse($container->has(CliApplicationContract::class));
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
                'cli-config' => new CliConfig(dir: Directory::$basePath),
                default      => throw new LogicException("No App vector config `{$input['config']}`"),
            };

            $entry       = new class extends App {};
            $application = $entry::start($config);
            $container   = $application->getContainer();

            return [
                'configContract'         => self::bindsVectorObject($container, ConfigContract::class, $config),
                'configClass'            => self::bindsVectorObject($container, $config::class, $config),
                'containerContract'      => self::bindsVectorObject($container, ContainerContract::class, $container),
                'applicationContract'    => self::bindsVectorObject($container, ApplicationContract::class, $application),
                'httpConfigContract'     => self::bindsVectorObject($container, HttpConfigContract::class, $config),
                'cliConfigContract'      => self::bindsVectorObject($container, CliConfigContract::class, $config),
                'grpcConfigContract'     => self::bindsVectorObject($container, GrpcConfigContract::class, $config),
                'queueConfigContract'    => self::bindsVectorObject($container, QueueConfigContract::class, $config),
                'cliApplicationContract' => self::bindsVectorObject($container, CliApplicationContract::class, $application),
            ];
        });
    }
}
