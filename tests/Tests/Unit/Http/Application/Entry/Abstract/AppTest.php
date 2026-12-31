<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\Abstract;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Data\Config;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Application\Kernel\Valkyrja as SharedValkyrja;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Http\Application\Data\Contract\HttpConfigContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\Abstract\App;
use Valkyrja\Http\Application\Kernel\Contract\ApplicationContract as HttpApplicationContract;
use Valkyrja\Http\Application\Kernel\Valkyrja;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the boot steps that every Http entry point shares.
 */
#[RunTestsInSeparateProcesses]
final class AppTest extends TestCase
{
    public function testAppBindsTheHttpApplicationUnderBothContracts(): void
    {
        $entry = new class extends App {};

        $app       = $entry::app(new HttpConfig(providers: []));
        $container = $app->getContainer();

        self::assertInstanceOf(Valkyrja::class, $app);
        self::assertSame($app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($app, $container->getSingleton(HttpApplicationContract::class));
    }

    public function testAppBindsTheConfigUnderTheHttpConfigContract(): void
    {
        $entry = new class extends App {};

        $config    = new HttpConfig(providers: []);
        $container = $entry::app($config)->getContainer();

        self::assertSame($config, $container->getSingleton(ConfigContract::class));
        self::assertSame($config, $container->getSingleton(HttpConfig::class));
        self::assertSame($config, $container->getSingleton(HttpConfigContract::class));
    }

    public function testBindStepsSkipTheHttpContractsForAnApplicationAndAConfigOfAnotherProtocol(): void
    {
        $entry = new class extends App {};

        $config    = new Config(providers: []);
        $container = new Container();
        $app       = new SharedValkyrja($container, $config);

        $entry::bindApplication($app, $container);
        $entry::bindConfig($config, $container);

        self::assertSame($app, $container->getSingleton(ApplicationContract::class));
        self::assertSame($config, $container->getSingleton(Config::class));
        self::assertFalse($container->has(HttpApplicationContract::class));
        self::assertFalse($container->has(HttpConfigContract::class));
    }
}
