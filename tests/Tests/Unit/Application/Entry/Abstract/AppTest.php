<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\Abstract;

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Data\Contract\GrpcConfigContract;
use Valkyrja\Application\Data\Contract\QueueConfigContract;
use Valkyrja\Application\Data\GrpcConfig;
use Valkyrja\Application\Data\QueueConfig;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Entry\Abstract\App;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Valkyrja;
use Valkyrja\Application\Throwable\Exception\ApplicationInvalidTimezoneIdException;
use Valkyrja\Attribute\Collector\Contract\CollectorContract;
use Valkyrja\Cli\Application\Data\CliConfig;
use Valkyrja\Cli\Application\Data\Contract\CliConfigContract;
use Valkyrja\Cli\Interaction\Data\Contract\CliInteractionConfigContract;
use Valkyrja\Cli\Interaction\Output\Factory\Contract\OutputFactoryContract;
use Valkyrja\Cli\Interaction\Provider\CliInteractionComponentProvider;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ProcessExitingHandlerContract;
use Valkyrja\Cli\Middleware\Handler\Contract\ThrowableCaughtHandlerContract;
use Valkyrja\Cli\Middleware\Provider\CliMiddlewareComponentProvider;
use Valkyrja\Cli\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Cli\Routing\Collector\Contract\RouteCollectorContract as CliRoutingCollector;
use Valkyrja\Cli\Routing\Data\CliRoutingData;
use Valkyrja\Cli\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Cli\Routing\Provider\CliRoutingCliRouteProvider;
use Valkyrja\Cli\Routing\Provider\CliRoutingComponentProvider;
use Valkyrja\Cli\Server\Handler\Contract\InputHandlerContract;
use Valkyrja\Cli\Server\Middleware\ThrowableCaught\LogThrowableCaughtMiddleware as CliLogThrowableCaughtMiddleware;
use Valkyrja\Cli\Server\Provider\CliServerComponentProvider;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Container\Provider\ContainerComponentProvider;
use Valkyrja\Event\Collection\Contract\ListenerCollectionContract;
use Valkyrja\Event\Collector\Contract\ListenerCollectorContract;
use Valkyrja\Event\Data\EventData;
use Valkyrja\Event\Dispatcher\Contract\EventDispatcherContract;
use Valkyrja\Event\Provider\EventComponentProvider;
use Valkyrja\Grpc\Application\Kernel\Contract\ApplicationContract as GrpcApplicationContract;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Message\Provider\HttpMessageComponentProvider;
use Valkyrja\Http\Message\Response\Factory\Contract\ResponseFactoryContract;
use Valkyrja\Http\Middleware\Handler\Contract\RequestReceivedHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ResponseSentHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\SendingResponseHandlerContract;
use Valkyrja\Http\Middleware\Handler\Contract\ThrowableCaughtHandlerContract as HttpThrowableCaughtHandler;
use Valkyrja\Http\Middleware\Provider\HttpMiddlewareComponentProvider;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract as HttpRoutingCollection;
use Valkyrja\Http\Routing\Collector\Contract\RouteCollectorContract;
use Valkyrja\Http\Routing\Data\HttpRoutingData;
use Valkyrja\Http\Routing\Dispatcher\Contract\RouterContract as HttpRoutingRouter;
use Valkyrja\Http\Routing\Factory\Contract\RoutingResponseFactoryContract;
use Valkyrja\Http\Routing\Matcher\Contract\MatcherContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteDispatchedHandlerContract as HttpRouteDispatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteMatchedHandlerContract as HttpRouteMatchedHandlerContract;
use Valkyrja\Http\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract as HttpRouteNotMatchedHandlerContract;
use Valkyrja\Http\Routing\Processor\Contract\ProcessorContract;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliComponentProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingCliRouteProvider;
use Valkyrja\Http\Routing\Provider\HttpRoutingComponentProvider;
use Valkyrja\Http\Routing\Url\Contract\UrlContract;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Http\Server\Middleware\CacheResponseMiddleware;
use Valkyrja\Http\Server\Middleware\RouteMatched\RequestStructMiddleware;
use Valkyrja\Http\Server\Middleware\RouteMatched\ResponseStructMiddleware;
use Valkyrja\Http\Server\Middleware\RouteNotMatched\ViewRouteNotMatchedMiddleware;
use Valkyrja\Http\Server\Middleware\ThrowableCaught\LogThrowableCaughtMiddleware;
use Valkyrja\Http\Server\Middleware\ThrowableCaught\ViewThrowableCaughtMiddleware;
use Valkyrja\Http\Server\Provider\HttpServerComponentProvider;
use Valkyrja\Queue\Application\Kernel\Contract\ApplicationContract as QueueApplicationContract;
use Valkyrja\Reflection\Reflector\Contract\ReflectorContract;
use Valkyrja\Support\Time\Microtime;
use Valkyrja\Tests\Fixtures\Application\Data\ConfigVectorFixture;
use Valkyrja\Tests\Fixtures\Application\Entry\AppExceptionHandlerFixture;
use Valkyrja\Tests\Fixtures\Application\Entry\VectorAppFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Throwable\Handler\Contract\ThrowableHandlerContract;
use Valkyrja\View\Provider\ViewComponentProvider;
use Valkyrja\View\Renderer\Contract\RendererContract;
use Valkyrja\View\Template\Contract\TemplateContract;

use function date_default_timezone_get;
use function date_default_timezone_set;
use function defined;
use function restore_error_handler;
use function restore_exception_handler;
use function set_exception_handler;
use function unlink;

use const E_ALL;

/**
 * Test the App service.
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
        return VectorLoaderFixture::provide('application.entry.abstract.app.start');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGrpcStartVectors(): array
    {
        return VectorLoaderFixture::provide('grpc.application.entry.app.start');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideQueueStartVectors(): array
    {
        return VectorLoaderFixture::provide('queue.application.entry.app.start');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBootstrapThrowableHandlerVectors(): array
    {
        return VectorLoaderFixture::provide('application.entry.abstract.app.bootstrap-throwable-handler');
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

    /**
     * Assert a vector case of the start on an entry that takes the config of any protocol.
     *
     * @param array<string, mixed> $case The vector case
     */
    private static function assertStartVector(array $case): void
    {
        // The start sets the base path and the default timezone for the whole process.
        $basePath = Directory::$basePath;
        $timezone = date_default_timezone_get();

        try {
            self::assertVector($case, static function (mixed $input): array {
                /** @var array{config: string, args?: array<string, mixed>, callbacks?: list<string>} $input */
                $calls     = 0;
                $published = null;
                $callbacks = [];

                // A loop, not an arrow function, so each callback writes to the counters of this closure.
                foreach ($input['callbacks'] ?? [] as $name) {
                    $callbacks[] = match ($name) {
                        'record'                 => static function () use (&$calls): void {
                            $calls++;
                        },
                        'publish-container-data' => static function (ApplicationContract $app) use (&$published): void {
                            $published = new ContainerData();

                            $app->getContainer()->setSingleton(ContainerData::class, $published);
                        },
                        default                  => throw new LogicException("No App vector callback `$name`"),
                    };
                }

                $arguments = [...ConfigVectorFixture::arguments($input['args'] ?? []), 'callbacks' => $callbacks];
                $config    = match ($input['config']) {
                    'config'       => new Config(...$arguments),
                    'http-config'  => new HttpConfig(...$arguments),
                    'cli-config'   => new CliConfig(...$arguments),
                    'grpc-config'  => new GrpcConfig(...$arguments),
                    'queue-config' => new QueueConfig(...$arguments),
                    default        => throw new LogicException("No App vector config `{$input['config']}`"),
                };

                VectorAppFixture::$defaultExceptionHandlerCalled = false;

                $application = VectorAppFixture::start($config);
                $container   = $application->getContainer();

                return [
                    'configContract'                => self::bindsVectorObject($container, ConfigContract::class, $config),
                    'configClass'                   => self::bindsVectorObject($container, $config::class, $config),
                    'containerContract'             => self::bindsVectorObject($container, ContainerContract::class, $container),
                    'applicationContract'           => self::bindsVectorObject($container, ApplicationContract::class, $application),
                    'grpcApplicationContract'       => self::bindsVectorObject($container, GrpcApplicationContract::class, $application),
                    'queueApplicationContract'      => self::bindsVectorObject($container, QueueApplicationContract::class, $application),
                    'httpConfigContract'            => self::bindsVectorObject($container, HttpConfigContract::class, $config),
                    'cliConfigContract'             => self::bindsVectorObject($container, CliConfigContract::class, $config),
                    'grpcConfigContract'            => self::bindsVectorObject($container, GrpcConfigContract::class, $config),
                    'queueConfigContract'           => self::bindsVectorObject($container, QueueConfigContract::class, $config),
                    'basePath'                      => Directory::$basePath,
                    'defaultTimezone'               => date_default_timezone_get(),
                    'defaultExceptionHandlerCalled' => VectorAppFixture::$defaultExceptionHandlerCalled,
                    'callbackCalls'                 => $calls,
                    'containerDataFromCallback'     => $published !== null && self::bindsVectorObject($container, ContainerData::class, $published),
                ];
            });
        } finally {
            Directory::$basePath = $basePath;
            date_default_timezone_set($timezone);
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        $directory = Directory::srcPath('App/Provider/Data');

        @unlink("$directory/ContainerData.php");
        @unlink("$directory/HttpRoutingData.php");
    }

    /**
     * Test the appStart method.
     */
    #[RunInSeparateProcess]
    public function testAppStart(): void
    {
        $time = Microtime::get();

        Microtime::freeze($time);

        App::appStart();

        self::assertTrue(defined('APP_START'));
        self::assertSame(APP_START, $time);

        Microtime::unfreeze();
    }

    /**
     * Test the appStart method with all debug modes.
     */
    #[RunInSeparateProcess]
    public function testStartExceptionHandlerDebugModes(): void
    {
        AppExceptionHandlerFixture::$called = false;

        AppExceptionHandlerFixture::start(new Config(debugMode: true));

        self::assertTrue(AppExceptionHandlerFixture::$called);

        AppExceptionHandlerFixture::$called = false;

        AppExceptionHandlerFixture::start(new Config(debugMode: false));

        self::assertFalse(AppExceptionHandlerFixture::$called);

        AppExceptionHandlerFixture::$called = false;
    }

    /**
     * Test the directory method.
     */
    public function testDirectory(): void
    {
        $path = __DIR__;

        App::directory($path);

        self::assertSame($path, Directory::$basePath);
    }

    /**
     * Test the app method.
     */
    public function testApp(): void
    {
        App::directory(Directory::$basePath);

        $config = new Config();

        $application = App::app($config);

        $container = $application->getContainer();

        self::assertSame($config, $container->getSingleton(Config::class));
    }

    public function testAppKeepsTheTimezoneOfTheProcess(): void
    {
        date_default_timezone_set('Asia/Tokyo');

        App::app(new Config(timezone: 'America/Denver'));

        self::assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    public function testAppAcceptsAnInvalidTimezoneId(): void
    {
        date_default_timezone_set('Asia/Tokyo');

        App::app(new Config(timezone: 'Not/AZone'));

        self::assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    public function testStartSetsTheConfiguredTimezone(): void
    {
        date_default_timezone_set('Asia/Tokyo');

        App::start(new Config(dir: Directory::$basePath, timezone: 'America/Denver'));

        self::assertSame('America/Denver', date_default_timezone_get());
    }

    public function testStartAcceptsATimezoneIdInAnyLetterCase(): void
    {
        App::start(new Config(dir: Directory::$basePath, timezone: 'america/DENVER'));

        self::assertSame('america/DENVER', date_default_timezone_get());
    }

    public function testStartThrowsForAnInvalidTimezoneIdAndKeepsTheDefault(): void
    {
        date_default_timezone_set('Asia/Tokyo');

        try {
            App::start(new Config(dir: Directory::$basePath, timezone: 'Not/AZone'));

            self::fail('Expected an invalid timezone id to throw');
        } catch (ApplicationInvalidTimezoneIdException $exception) {
            self::assertSame('Timezone id `Not/AZone` does not exist.', $exception->getMessage());
            self::assertSame('Asia/Tokyo', date_default_timezone_get());
        }
    }

    public function testStartSetsTheBasePathBeforeTheTimezone(): void
    {
        $basePath = Directory::$basePath;

        try {
            App::start(new Config(dir: '/app/test/path', timezone: 'Not/AZone'));

            self::fail('Expected an invalid timezone id to throw');
        } catch (ApplicationInvalidTimezoneIdException) {
            self::assertSame('/app/test/path', Directory::$basePath);
        } finally {
            Directory::$basePath = $basePath;
        }
    }

    public function testBootstrapServicesCallsAnOverriddenBindStep(): void
    {
        $entry = new class extends App {
            /** @var list<string> */
            public static array $steps = [];

            #[Override]
            public static function bindApplication(ApplicationContract $app, ContainerContract $container): void
            {
                parent::bindApplication($app, $container);

                self::$steps[] = 'application';
            }

            #[Override]
            public static function bindConfig(ConfigContract $config, ContainerContract $container): void
            {
                parent::bindConfig($config, $container);

                self::$steps[] = 'config';
            }
        };

        $config      = new Config(providers: []);
        $application = $entry::app($config);
        $container   = $application->getContainer();

        self::assertSame(['config', 'application'], $entry::$steps);
        self::assertSame($application, $container->getSingleton(ApplicationContract::class));
        self::assertSame($config, $container->getSingleton(ConfigContract::class));
    }

    /**
     * Test the app method.
     */
    public function testAppWithCache(): void
    {
        App::directory(Directory::$basePath);

        $config = new Config(
            providers: [
                new EventComponentProvider(),
                new CliRoutingComponentProvider(),
                new HttpRoutingComponentProvider(),
            ]
        );

        $application = App::app($config);

        $container = $application->getContainer();

        self::assertTrue($container->has(ContainerData::class));
        self::assertTrue($container->has(EventData::class));
        self::assertTrue($container->has(CliRoutingData::class));
        self::assertTrue($container->has(HttpRoutingData::class));
        self::assertSame($config, $container->getSingleton(Config::class));
    }

    /**
     * Ensure that default components are added when using config with empty APP_COMPONENTS.
     */
    public function testEnsureDefaultComponents(): void
    {
        $config = new Config(
            providers: [
                new EventComponentProvider(),
                new CliInteractionComponentProvider(),
                new CliMiddlewareComponentProvider(),
                new CliRoutingComponentProvider(),
                new CliServerComponentProvider(),
                new HttpMessageComponentProvider(),
                new HttpMiddlewareComponentProvider(),
                new HttpRoutingComponentProvider(),
                new HttpRoutingCliComponentProvider(),
                new HttpServerComponentProvider(),
            ]
        );

        $application = App::app($config);

        $container = $application->getContainer();

        self::assertSame($container, $application->getContainer());
        self::assertFalse($container->has(ReflectorContract::class));
        self::assertFalse($container->has(CollectorContract::class));
        self::assertTrue($container->has(ApplicationContract::class));
        self::assertTrue($container->has(Config::class));
        self::assertTrue($container->has(CliInteractionConfigContract::class));
        self::assertTrue($container->has(OutputFactoryContract::class));
        self::assertTrue($container->has(InputReceivedHandlerContract::class));
        self::assertTrue($container->has(ThrowableCaughtHandlerContract::class));
        self::assertTrue($container->has(RouteMatchedHandlerContract::class));
        self::assertTrue($container->has(RouteNotMatchedHandlerContract::class));
        self::assertTrue($container->has(RouteDispatchedHandlerContract::class));
        self::assertTrue($container->has(ProcessExitingHandlerContract::class));
        self::assertTrue($container->has(CliRoutingCollector::class));
        self::assertTrue($container->has(RouterContract::class));
        self::assertTrue($container->has(RouteCollectionContract::class));
        self::assertTrue($container->has(InputHandlerContract::class));
        self::assertTrue($container->has(CliLogThrowableCaughtMiddleware::class));
        self::assertTrue($container->has(ListenerCollectorContract::class));
        self::assertTrue($container->has(EventDispatcherContract::class));
        self::assertTrue($container->has(ListenerCollectionContract::class));
        self::assertTrue($container->has(ResponseFactoryContract::class));
        self::assertTrue($container->has(RequestReceivedHandlerContract::class));
        self::assertTrue($container->has(HttpThrowableCaughtHandler::class));
        self::assertTrue($container->has(HttpRouteMatchedHandlerContract::class));
        self::assertTrue($container->has(HttpRouteNotMatchedHandlerContract::class));
        self::assertTrue($container->has(HttpRouteDispatchedHandlerContract::class));
        self::assertTrue($container->has(SendingResponseHandlerContract::class));
        self::assertTrue($container->has(ResponseSentHandlerContract::class));
        self::assertTrue($container->has(CacheResponseMiddleware::class));
        self::assertTrue($container->has(HttpRoutingRouter::class));
        self::assertTrue($container->has(HttpRoutingCollection::class));
        self::assertTrue($container->has(MatcherContract::class));
        self::assertTrue($container->has(UrlContract::class));
        self::assertTrue($container->has(RouteCollectorContract::class));
        self::assertTrue($container->has(ProcessorContract::class));
        self::assertTrue($container->has(RoutingResponseFactoryContract::class));
        self::assertTrue($container->has(RequestStructMiddleware::class));
        self::assertTrue($container->has(ResponseStructMiddleware::class));
        self::assertTrue($container->has(ViewRouteNotMatchedMiddleware::class));
        self::assertTrue($container->has(RequestHandlerContract::class));
        self::assertTrue($container->has(LogThrowableCaughtMiddleware::class));
        self::assertTrue($container->has(ViewThrowableCaughtMiddleware::class));

        $cliProviders = $application->getCliProviders();

        self::assertCount(2, $cliProviders);
        self::assertInstanceOf(CliRoutingCliRouteProvider::class, $cliProviders[0]);
        self::assertInstanceOf(HttpRoutingCliRouteProvider::class, $cliProviders[1]);

        self::assertEmpty($application->getEventProviders());
        self::assertEmpty($application->getHttpProviders());
    }

    /**
     * Testing custom components capability.
     */
    public function testCustomComponents(): void
    {
        $config = new Config(
            providers: [
                new ContainerComponentProvider(),
            ],
        );

        $application = App::app($config);

        $container = $application->getContainer();

        self::assertSame($container, $application->getContainer());
        self::assertFalse($container->has(TemplateContract::class));

        $config2 = new Config(
            providers: [
                new ContainerComponentProvider(),
                new ViewComponentProvider(),
            ],
        );

        $application2 = App::app($config2);

        $container2 = $application2->getContainer();

        self::assertSame($container2, $application2->getContainer());
        self::assertTrue($container2->has(RendererContract::class));
    }

    public function testBootstrapServicesLeavesTheCliConfigContractToTheCliEntry(): void
    {
        App::directory(Directory::$basePath);

        $config = new CliConfig(providers: []);

        $application = App::app($config);

        self::assertFalse($application->getContainer()->has(CliConfigContract::class));
        self::assertSame($config, $application->getContainer()->getSingleton(CliConfig::class));
    }

    public function testBootstrapServicesLeavesTheHttpConfigContractToTheHttpEntry(): void
    {
        App::directory(Directory::$basePath);

        $config = new HttpConfig(providers: []);

        $application = App::app($config);

        self::assertFalse($application->getContainer()->has(HttpConfigContract::class));
        self::assertSame($config, $application->getContainer()->getSingleton(HttpConfig::class));
    }

    public function testBootstrapServicesRegistersGrpcConfigContract(): void
    {
        App::directory(Directory::$basePath);

        $config = new GrpcConfig(providers: []);

        $application = App::app($config);

        self::assertTrue($application->getContainer()->has(GrpcConfigContract::class));
        self::assertSame($config, $application->getContainer()->getSingleton(GrpcConfigContract::class));
    }

    /**
     * Test bootstrapServices registers the QueueConfigContract when a queue config is given.
     */
    public function testBootstrapServicesRegistersQueueConfigContract(): void
    {
        App::directory(Directory::$basePath);

        $config = new QueueConfig(providers: []);

        $application = App::app($config);

        self::assertTrue($application->getContainer()->has(QueueConfigContract::class));
        self::assertSame($config, $application->getContainer()->getSingleton(QueueConfigContract::class));
    }

    /**
     * Test loadContainerData publishes through an overridden publishContainerData.
     */
    public function testLoadContainerDataCallsAnOverriddenPublishContainerData(): void
    {
        $entry = new class extends App {
            public static ContainerData $data;

            #[Override]
            public static function publishContainerData(ContainerContract $container): void
            {
                $container->setSingleton(ContainerData::class, self::$data);
            }
        };
        $entry::$data = new ContainerData();

        $container = new Container();

        $entry::loadContainerData($container);

        self::assertSame($entry::$data, $container->getSingleton(ContainerData::class));
    }

    /**
     * Test the default exception handler enables without error.
     */
    #[RunInSeparateProcess]
    public function testDefaultExceptionHandler(): void
    {
        App::defaultExceptionHandler();

        self::assertIsCallable(set_exception_handler(null));
    }

    /**
     * Test bootstrapThrowableHandler registers and enables the handler when debug is on.
     */
    #[RunInSeparateProcess]
    public function testBootstrapThrowableHandlerEnablesHandlerWhenDebug(): void
    {
        $app = $this->createMock(ApplicationContract::class);
        $app->expects($this->once())->method('getDebugMode')->willReturn(true);

        $container = $this->createMock(ContainerContract::class);
        $container->expects($this->once())
            ->method('setSingleton')
            ->with(ThrowableHandlerContract::class, self::isInstanceOf(ThrowableHandlerContract::class));

        App::bootstrapThrowableHandler($app, $container);
    }

    /**
     * Test bootstrapThrowableHandler does nothing when debug is off.
     */
    public function testBootstrapThrowableHandlerSkipsWhenNotDebug(): void
    {
        $app = $this->createMock(ApplicationContract::class);
        $app->expects($this->once())->method('getDebugMode')->willReturn(false);

        $container = $this->createMock(ContainerContract::class);
        $container->expects($this->never())->method('setSingleton');

        App::bootstrapThrowableHandler($app, $container);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideStartVectors')]
    public function testStartVectors(array $case): void
    {
        self::assertStartVector($case);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGrpcStartVectors')]
    public function testGrpcStartVectors(array $case): void
    {
        self::assertStartVector($case);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideQueueStartVectors')]
    public function testQueueStartVectors(array $case): void
    {
        self::assertStartVector($case);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBootstrapThrowableHandlerVectors')]
    public function testBootstrapThrowableHandlerVectors(array $case): void
    {
        try {
            self::assertVector($case, static function (mixed $input): array {
                /** @var array<string, mixed> $input */
                $container   = new Container();
                $application = new Valkyrja($container, new Config(...ConfigVectorFixture::arguments($input)));

                VectorAppFixture::$throwableHandler = null;
                VectorAppFixture::bootstrapThrowableHandler($application, $container);

                $handler = VectorAppFixture::$throwableHandler;

                return [
                    'throwableHandlerBound' => $handler !== null && self::bindsVectorObject($container, ThrowableHandlerContract::class, $handler),
                ];
            });
        } finally {
            // An enabled handler replaces the process handlers, so give them back to PHPUnit.
            if (VectorAppFixture::$throwableHandler !== null) {
                restore_error_handler();
                restore_exception_handler();
            }
        }
    }

    #[RunInSeparateProcess]
    public function testStartRecordsTheStartTime(): void
    {
        self::assertFalse(defined('APP_START'));

        App::start(new Config(dir: Directory::$basePath));

        self::assertTrue(defined('APP_START'));
    }

    public function testAppBindsItsContainerAndCallsTheCallbacks(): void
    {
        $received = [];

        $application = App::app(new Config(
            providers: [],
            callbacks: [
                static function (ApplicationContract $app) use (&$received): void {
                    $received[] = $app;
                },
            ],
        ));
        $container = $application->getContainer();

        self::assertSame($container, $container->getSingleton(ContainerContract::class));
        self::assertSame([$application], $received);
    }

    public function testLoadContainerDataInstallsTheDataThatTheContainerHolds(): void
    {
        $container = new Container();
        $container->setSingleton(
            ContainerData::class,
            new ContainerData(aliases: ['alias' => ApplicationContract::class]),
        );

        App::loadContainerData($container);

        self::assertTrue($container->isAlias('alias'));
    }

    public function testBootstrapThrowableHandlerDisplaysErrorsWhenDebug(): void
    {
        $handler = $this->createMock(ThrowableHandlerContract::class);
        $handler->expects($this->once())
            ->method('enable')
            ->with(E_ALL, true);

        $entry = new class extends App {
            public static ThrowableHandlerContract $handler;

            #[Override]
            public static function getThrowableHandler(): ThrowableHandlerContract
            {
                return self::$handler;
            }
        };
        $entry::$handler = $handler;

        $container = new Container();

        $entry::bootstrapThrowableHandler(new Valkyrja($container, new Config(debugMode: true)), $container);
    }
}
