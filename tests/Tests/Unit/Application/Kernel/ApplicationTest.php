<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Kernel;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Valkyrja;
use Valkyrja\Application\Provider\ApplicationComponentProvider;
use Valkyrja\Application\Provider\CliApplicationComponentProvider;
use Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider;
use Valkyrja\Application\Throwable\Exception\ApplicationInvalidTimezoneIdException;
use Valkyrja\Application\Throwable\Exception\ApplicationProviderCycleException;
use Valkyrja\Cli\Interaction\Provider\CliInteractionComponentProvider;
use Valkyrja\Cli\Middleware\Provider\CliMiddlewareComponentProvider;
use Valkyrja\Cli\Routing\Provider\CliRoutingComponentProvider;
use Valkyrja\Cli\Server\Provider\CliServerComponentProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Provider\ContainerComponentProvider;
use Valkyrja\Event\Provider\EventComponentProvider;
use Valkyrja\Http\Message\Provider\HttpMessageComponentProvider;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingComponentProvider;
use Valkyrja\Http\Server\Provider\HttpServerComponentProvider;
use Valkyrja\Log\Provider\LogComponentProvider;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliContainerDataProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CliRoutingDataProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\ComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CycleEndComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\CycleStartComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\DiamondComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\EventComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\GrpcRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpContainerDataProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpRoutingDataProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\QueueRouteProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\SelfCycleComponentProviderFixture;
use Valkyrja\Tests\Fixtures\Application\Provider\Tree\ProviderTreeFixture;
use Valkyrja\Tests\Fixtures\Event\Provider\ListenerProviderFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Provider\TypeComponentProvider;

use function array_filter;
use function count;
use function date_default_timezone_get;
use function date_default_timezone_set;

/**
 * Test the Application service.
 */
final class ApplicationTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCliProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-cli-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-container-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetContainerVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-container');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetDebugModeVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-debug-mode');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEnvironmentVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-environment');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetEventProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-event-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetGrpcProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-grpc-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetHttpProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-http-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetQueueProvidersVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-queue-providers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetVersionVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.get-version');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function providePublishProviderCallbacksVectors(): array
    {
        return VectorLoaderFixture::provide('application.kernel.valkyrja.publish-provider-callbacks');
    }

    /**
     * Construct an application from the config arguments of a vector input.
     *
     * @param array<string, mixed> $input    The vector input
     * @param Closure|null         $callback The callback to list once for each callback the input counts
     */
    private static function makeVectorApplication(array $input, Closure|null $callback = null, Container|null $container = null): Valkyrja
    {
        return new Valkyrja($container ?? new Container(), new Config(...ConfigVectorFixture::arguments($input, $callback)));
    }

    /**
     * Test the application with defaults.
     */
    public function testDefaults(): void
    {
        $config    = new Config();
        $container = new Container();

        $application = new Valkyrja(
            container: $container,
            config: $config,
        );

        self::assertSame($container, $application->getContainer());
        self::assertSame($config->environment, $application->getEnvironment());
        self::assertSame($config->debugMode, $application->getDebugMode());
        self::assertSame($config->version, $application->getVersion());
        self::assertSame($config->timezone, date_default_timezone_get());

        $providers = $application->getProviders();
        self::assertCount(3, $providers);
        self::assertInstanceOf(ContainerComponentProvider::class, $providers[0]);
        self::assertInstanceOf(EventComponentProvider::class, $providers[1]);
        self::assertInstanceOf(ApplicationComponentProvider::class, $providers[2]);
    }

    /**
     * Test the application with defaults.
     */
    public function testWithCustomComponent(): void
    {
        $config    = new Config(
            providers: [
                new CliWithHttpApplicationComponentProvider(),
                new CliComponentProviderFixture(),
            ],
        );
        $container = new Container();

        $application = new Valkyrja(
            container: $container,
            config: $config,
        );

        self::assertSame($container, $application->getContainer());
        self::assertSame($config->environment, $application->getEnvironment());
        self::assertSame($config->debugMode, $application->getDebugMode());
        self::assertSame($config->version, $application->getVersion());
        self::assertSame($config->timezone, date_default_timezone_get());

        $providers = $application->getProviders();
        self::assertCount(18, $providers);
        self::assertInstanceOf(ContainerComponentProvider::class, $providers[0]);
        self::assertInstanceOf(EventComponentProvider::class, $providers[1]);
        self::assertInstanceOf(ApplicationComponentProvider::class, $providers[2]);
        self::assertInstanceOf(CliInteractionComponentProvider::class, $providers[3]);
        self::assertInstanceOf(CliMiddlewareComponentProvider::class, $providers[4]);
        self::assertInstanceOf(TypeComponentProvider::class, $providers[5]);
        self::assertInstanceOf(CliRoutingComponentProvider::class, $providers[6]);
        self::assertInstanceOf(CliServerComponentProvider::class, $providers[7]);
        self::assertInstanceOf(LogComponentProvider::class, $providers[8]);
        self::assertInstanceOf(CliApplicationComponentProvider::class, $providers[9]);
        self::assertInstanceOf(HttpMessageComponentProvider::class, $providers[10]);
        self::assertInstanceOf(HttpMiddlewareComponentProvider::class, $providers[11]);
        self::assertInstanceOf(TypeComponentProvider::class, $providers[12]);
        self::assertInstanceOf(HttpRoutingComponentProvider::class, $providers[13]);
        self::assertInstanceOf(HttpRoutingCliComponentProvider::class, $providers[14]);
        self::assertInstanceOf(HttpServerComponentProvider::class, $providers[15]);
        self::assertInstanceOf(CliWithHttpApplicationComponentProvider::class, $providers[16]);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[17]);
    }

    public function testConstructSetsTheConfiguredTimezone(): void
    {
        $original = date_default_timezone_get();

        try {
            new Valkyrja(container: new Container(), config: new Config(timezone: 'America/Denver'));

            self::assertSame('America/Denver', date_default_timezone_get());
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function testConstructAcceptsATimezoneIdInAnyLetterCase(): void
    {
        $original = date_default_timezone_get();

        try {
            new Valkyrja(container: new Container(), config: new Config(timezone: 'america/DENVER'));

            self::assertSame('america/DENVER', date_default_timezone_get());
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function testConstructThrowsForAnInvalidTimezoneIdAndKeepsTheDefault(): void
    {
        $original = date_default_timezone_get();

        try {
            new Valkyrja(container: new Container(), config: new Config(timezone: 'Not/AZone'));

            self::fail('Expected an invalid timezone id to throw');
        } catch (ApplicationInvalidTimezoneIdException $exception) {
            self::assertSame('Timezone id `Not/AZone` does not exist.', $exception->getMessage());
            self::assertSame($original, date_default_timezone_get());
        }
    }

    /**
     * Test that getProviders expands nested component providers from getComponentProviders.
     */
    public function testGetProvidersExpandsComponentProviders(): void
    {
        $config      = new Config(providers: [new ComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $providers = $application->getProviders();
        self::assertCount(3, $providers);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[0]);
        self::assertInstanceOf(HttpComponentProviderFixture::class, $providers[1]);
        self::assertInstanceOf(ComponentProviderFixture::class, $providers[2]);
    }

    public function testGetProvidersRegistersAProviderEachTimeTheTreeNamesIt(): void
    {
        $config      = new Config(providers: [new CliComponentProviderFixture(), new ComponentProviderFixture(), new CliComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $providers = $application->getProviders();
        self::assertCount(5, $providers);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[0]);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[1]);
        self::assertInstanceOf(HttpComponentProviderFixture::class, $providers[2]);
        self::assertInstanceOf(ComponentProviderFixture::class, $providers[3]);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[4]);
    }

    public function testGetProvidersRegistersAProviderTheTreeNamesOnTwoBranches(): void
    {
        $config      = new Config(providers: [new DiamondComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $providers = $application->getProviders();
        self::assertCount(5, $providers);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[0]);
        self::assertInstanceOf(CliComponentProviderFixture::class, $providers[1]);
        self::assertInstanceOf(HttpComponentProviderFixture::class, $providers[2]);
        self::assertInstanceOf(ComponentProviderFixture::class, $providers[3]);
        self::assertInstanceOf(DiamondComponentProviderFixture::class, $providers[4]);
    }

    public function testGetProvidersThrowsForAProviderThatNamesItself(): void
    {
        $config      = new Config(providers: [new SelfCycleComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $this->expectException(ApplicationProviderCycleException::class);
        $this->expectExceptionMessage(
            'Component provider `' . SelfCycleComponentProviderFixture::class . '` names itself through its dependencies: '
            . SelfCycleComponentProviderFixture::class . ' -> ' . SelfCycleComponentProviderFixture::class . '.'
        );

        $application->getProviders();
    }

    public function testGetProvidersThrowsForACycleBetweenTwoProviders(): void
    {
        $config      = new Config(providers: [new CycleStartComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $this->expectException(ApplicationProviderCycleException::class);
        $this->expectExceptionMessage(
            CycleStartComponentProviderFixture::class . ' -> ' . CycleEndComponentProviderFixture::class . ' -> ' . CycleStartComponentProviderFixture::class . '.'
        );

        $application->getProviders();
    }

    public function testGetProvidersKeepsNoPartialListAfterACycle(): void
    {
        $config      = new Config(providers: [new CliComponentProviderFixture(), new SelfCycleComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        try {
            $application->getProviders();
        } catch (ApplicationProviderCycleException) {
        }

        $this->expectException(ApplicationProviderCycleException::class);

        $application->getProviders();
    }

    /**
     * Test that getProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetProvidersIsCached(): void
    {
        $config      = new Config(providers: [new ComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('providers');

        self::assertSame([], $property->getValue($application));

        $result = $application->getProviders();

        self::assertCount(3, $result);
        self::assertInstanceOf(CliComponentProviderFixture::class, $result[0]);
        self::assertInstanceOf(HttpComponentProviderFixture::class, $result[1]);
        self::assertInstanceOf(ComponentProviderFixture::class, $result[2]);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getProviders());
    }

    /**
     * Test that getContainerProviders collects results from all expanded providers.
     */
    public function testGetContainerProviders(): void
    {
        $config      = new Config(providers: [new ComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        $result = $application->getContainerProviders();

        self::assertCount(4, $result);
        self::assertInstanceOf(CliContainerDataProviderFixture::class, $result[0]);
        self::assertInstanceOf(CliRoutingDataProviderFixture::class, $result[1]);
        self::assertInstanceOf(HttpContainerDataProviderFixture::class, $result[2]);
        self::assertInstanceOf(HttpRoutingDataProviderFixture::class, $result[3]);
    }

    /**
     * Test that getContainerProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetContainerProvidersIsCached(): void
    {
        $config      = new Config(providers: [new ComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('serviceProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getContainerProviders();

        self::assertCount(4, $result);
        self::assertInstanceOf(CliContainerDataProviderFixture::class, $result[0]);
        self::assertInstanceOf(CliRoutingDataProviderFixture::class, $result[1]);
        self::assertInstanceOf(HttpContainerDataProviderFixture::class, $result[2]);
        self::assertInstanceOf(HttpRoutingDataProviderFixture::class, $result[3]);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getContainerProviders());
    }

    /**
     * Test that getEventProviders collects results from all expanded providers.
     */
    public function testGetEventProviders(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame(
            [ListenerProviderFixture::class],
            $application->getEventProviders(),
        );
    }

    /**
     * Test that getEventProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetEventProvidersIsCached(): void
    {
        $config      = new Config(providers: [new EventComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('eventProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getEventProviders();

        self::assertSame([ListenerProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getEventProviders());
    }

    /**
     * Test that getCliProviders collects results from all expanded providers.
     */
    public function testGetCliProviders(): void
    {
        $config      = new Config(providers: [new CliRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame(
            [CliRouteProviderFixture::class],
            $application->getCliProviders(),
        );
    }

    /**
     * Test that getCliProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetCliProvidersIsCached(): void
    {
        $config      = new Config(providers: [new CliRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('cliRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getCliProviders();

        self::assertSame([CliRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getCliProviders());
    }

    /**
     * Test that getHttpProviders collects results from all expanded providers.
     */
    public function testGetHttpProviders(): void
    {
        $config      = new Config(providers: [new HttpRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame(
            [HttpRouteProviderFixture::class],
            $application->getHttpProviders(),
        );
    }

    /**
     * Test that getQueueProviders collects results from all expanded providers.
     */
    public function testGetQueueProviders(): void
    {
        $config      = new Config(providers: [new QueueRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame(
            [QueueRouteProviderFixture::class],
            $application->getQueueProviders(),
        );
    }

    /**
     * Test that getGrpcProviders collects results from all expanded providers.
     */
    public function testGetGrpcProviders(): void
    {
        $config      = new Config(providers: [new GrpcRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame(
            [GrpcRouteProviderFixture::class],
            $application->getGrpcProviders(),
        );
    }

    /**
     * Test that getHttpProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetHttpProvidersIsCached(): void
    {
        $config      = new Config(providers: [new HttpRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('httpRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getHttpProviders();

        self::assertSame([HttpRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getHttpProviders());
    }

    /**
     * Test that getQueueProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetQueueProvidersIsCached(): void
    {
        $config      = new Config(providers: [new QueueRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('queueRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getQueueProviders();

        self::assertSame([QueueRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getQueueProviders());
    }

    /**
     * Test that getGrpcProviders populates the internal cache and subsequent calls use it.
     */
    public function testGetGrpcProvidersIsCached(): void
    {
        $config      = new Config(providers: [new GrpcRouteComponentProviderFixture()]);
        $application = new Valkyrja(container: new Container(), config: $config);
        $reflection  = new ReflectionClass($application);
        $property    = $reflection->getProperty('grpcRouteProviders');

        self::assertSame([], $property->getValue($application));

        $result = $application->getGrpcProviders();

        self::assertSame([GrpcRouteProviderFixture::class], $result);
        self::assertSame($result, $property->getValue($application));
        self::assertSame($result, $application->getGrpcProviders());
    }

    /**
     * Test that publishProviderCallbacks invokes each callback with the application.
     */
    public function testPublishProviderCallbacks(): void
    {
        $received = [];

        $config = new Config(
            providers: [],
            callbacks: [
                static function (ApplicationContract $app) use (&$received): void {
                    $received[] = $app;
                },
                static function (ApplicationContract $app) use (&$received): void {
                    $received[] = $app;
                },
            ],
        );

        $application = new Valkyrja(container: new Container(), config: $config);
        $application->publishProviderCallbacks();

        self::assertCount(2, $received);
        self::assertSame($application, $received[0]);
        self::assertSame($application, $received[1]);
    }

    /**
     * Test that the provider getters return empty arrays when there are no providers.
     */
    public function testProviderGettersWithNoProviders(): void
    {
        $config      = new Config(providers: []);
        $application = new Valkyrja(container: new Container(), config: $config);

        self::assertSame([], $application->getProviders());
        self::assertSame([], $application->getContainerProviders());
        self::assertSame([], $application->getEventProviders());
        self::assertSame([], $application->getCliProviders());
        self::assertSame([], $application->getHttpProviders());
        self::assertSame([], $application->getQueueProviders());
        self::assertSame([], $application->getGrpcProviders());
    }

    /**
     * Test that publishProviderCallbacks with no callbacks does nothing.
     */
    public function testPublishProviderCallbacksWithNoCallbacks(): void
    {
        $config      = new Config(providers: [], callbacks: []);
        $application = new Valkyrja(container: new Container(), config: $config);

        // No exception should be thrown
        $application->publishProviderCallbacks();

        self::assertTrue(true);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        $timezone = date_default_timezone_get();

        try {
            self::assertVector($case, static function (mixed $input): array {
                /** @var array<string, mixed> $input */
                self::makeVectorApplication($input);

                return ['defaultTimezone' => date_default_timezone_get()];
            });
        } finally {
            date_default_timezone_set($timezone);
        }
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerProvidersVectors')]
    public function testGetContainerProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getContainerProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEventProvidersVectors')]
    public function testGetEventProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getEventProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCliProvidersVectors')]
    public function testGetCliProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getCliProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetHttpProvidersVectors')]
    public function testGetHttpProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getHttpProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetQueueProvidersVectors')]
    public function testGetQueueProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getQueueProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetGrpcProvidersVectors')]
    public function testGetGrpcProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            return ProviderTreeFixture::idsOf(self::makeVectorApplication($input)->getGrpcProviders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetProvidersVectors')]
    public function testGetProvidersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $steps = $input['steps'] ?? null;

            unset($input['steps']);

            $application = self::makeVectorApplication($input);

            if ($steps === null) {
                return ProviderTreeFixture::idsOf($application->getProviders());
            }

            /** @var list<array{call: string, args?: list<mixed>}> $steps */
            return self::runVectorSteps(
                $application,
                $steps,
                static fn (string $call, mixed $result): array => ProviderTreeFixture::idsOf((array) $result)
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetContainerVectors')]
    public function testGetContainerVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $container = new Container();

            return ['isGivenContainer' => self::makeVectorApplication($input, container: $container)->getContainer() === $container];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetDebugModeVectors')]
    public function testGetDebugModeVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorApplication($input)->getDebugMode();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetEnvironmentVectors')]
    public function testGetEnvironmentVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorApplication($input)->getEnvironment();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetVersionVectors')]
    public function testGetVersionVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): bool|string {
            /** @var array<string, mixed> $input */
            return self::makeVectorApplication($input)->getVersion();
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('providePublishProviderCallbacksVectors')]
    public function testPublishProviderCallbacksVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array<string, mixed> $input */
            $received = [];
            $callback = static function (ApplicationContract $app) use (&$received): void {
                $received[] = $app;
            };

            $application = self::makeVectorApplication($input, $callback);
            $application->publishProviderCallbacks();

            $everyCallReceivedTheApplication = array_filter($received, static fn (ApplicationContract $app): bool => $app !== $application) === [];

            return [
                'calls'    => count($received),
                'received' => $everyCallReceivedTheApplication ? 'application' : 'other',
            ];
        });
    }
}
