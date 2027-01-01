<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry;

use Override;
<<<<<<< HEAD:tests/Tests/Unit/Http/Application/Entry/AppTest.php
=======
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Throwable;
>>>>>>> df2a386a4 ([Application] fix: Answer 400 to a request that is not valid (#1582)):tests/Tests/Unit/Application/Entry/HttpTest.php
use TypeError;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
<<<<<<< HEAD:tests/Tests/Unit/Http/Application/Entry/AppTest.php
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\App;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract as HttpApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
=======
use Valkyrja\Http\Message\Enum\StatusCode;
>>>>>>> df2a386a4 ([Application] fix: Answer 400 to a request that is not valid (#1582)):tests/Tests/Unit/Application/Entry/HttpTest.php
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Tests\Fixtures\Application\Entry\InvalidRequestHttpFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the Http entry point.
 */
final class AppTest extends TestCase
{
    public function testRunThrowsWhenBaseConfigPassed(): void
    {
        $this->expectException(TypeError::class);

        App::run(config: new Config());
    }

    public function testAppBindsTheHttpApplicationUnderBothContracts(): void
    {
        $app       = App::app(new HttpConfig(providers: []));
        $container = $app->getContainer();

        self::assertInstanceOf(Valkyrja::class, $app);
        self::assertSame($app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($app, $container->getSingleton(HttpApplicationContract::class));
    }

    public function testAppBindsTheConfigUnderTheHttpConfigContract(): void
    {
        $config    = new HttpConfig(providers: []);
        $container = App::app($config)->getContainer();

        self::assertSame($config, $container->getSingleton(ConfigContract::class));
        self::assertSame($config, $container->getSingleton(HttpConfig::class));
        self::assertSame($config, $container->getSingleton(HttpConfigContract::class));
    }

    public function testRunBootstrapsAndDispatchesRequestHandler(): void
    {
        $handler = $this->createMock(RequestHandlerContract::class);
        $handler->expects($this->once())
            ->method('run')
            ->with(self::isInstanceOf(ServerRequestContract::class));

        $container = $this->createMock(ContainerContract::class);
        $container->expects($this->once())
            ->method('getSingleton')
            ->with(RequestHandlerContract::class)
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

        $entry::run(new HttpConfig());
    }

    public function testRunCallsAnOverriddenBootstrapThrowableHandler(): void
    {
        $handler = self::createStub(RequestHandlerContract::class);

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

        $entry::run(new HttpConfig());

        self::assertSame([[$app, $container]], $entry::$bootstrapped);
    }

    public function testARequestThatIsNotValidGetsA400(): void
    {
        $handler = $this->createMock(RequestHandlerContract::class);
        $handler->expects($this->never())->method('run');

        $this->setUpInvalidRequest($handler, new HttpUriInvalidPortException('Invalid port'));

        InvalidRequestHttpFixture::run(new HttpConfig());

        self::assertSame(StatusCode::BAD_REQUEST->value, InvalidRequestHttpFixture::$invalidRequestResponse->responseCode);
        self::assertSame(['HTTP/1.1 400 Bad Request', true], InvalidRequestHttpFixture::$invalidRequestResponse->sentHeaders);
    }

    public function testAnErrorThatIsNotAboutTheRequestStillShows(): void
    {
        $throwable = new RuntimeException('Failure');

        $this->setUpInvalidRequest(self::createStub(RequestHandlerContract::class), $throwable);

        $this->expectExceptionObject($throwable);

        InvalidRequestHttpFixture::run(new HttpConfig());
    }

    /**
     * Set up the fixture to throw when it reads the request.
     */
    private function setUpInvalidRequest(RequestHandlerContract $handler, Throwable $throwable): void
    {
        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($handler);

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        InvalidRequestHttpFixture::$app              = $app;
        InvalidRequestHttpFixture::$requestThrowable = $throwable;
    }
}
