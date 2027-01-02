<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Provider;

use PHPUnit\Framework\MockObject\Exception;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Server\Command\HelpCommand;
use Valkyrja\Cli\Server\Command\ListBashCommand;
use Valkyrja\Cli\Server\Command\ListCommand;
use Valkyrja\Cli\Server\Command\VersionCommand;
use Valkyrja\Cli\Server\Provider\CliServerCliRouteProvider;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the cli route provider service.
 */
final class CliRouteProviderTest extends TestCase
{
    public function testGetRoutes(): void
    {
        self::assertEmpty(new CliServerCliRouteProvider()->getRoutes());
    }

    public function testGetControllerClasses(): void
    {
        $controllers = new CliServerCliRouteProvider()->getControllerClasses();

        self::assertContains(HelpCommand::class, $controllers);
        self::assertContains(ListBashCommand::class, $controllers);
        self::assertContains(ListCommand::class, $controllers);
        self::assertContains(VersionCommand::class, $controllers);
    }

    /**
     * @throws Exception
     */
    public function testListHandler(): void
    {
        $output  = self::createStub(OutputContract::class);
        $command = $this->createMock(ListCommand::class);
        $command->expects($this->once())->method('run')->willReturn($output);

        $container = new Container();
        $container->setSingleton(ListCommand::class, $command);

        self::assertSame($output, CliServerCliRouteProvider::listHandler($container, self::createStub(RouteContract::class)));
    }

    /**
     * @throws Exception
     */
    public function testListBashHandler(): void
    {
        $output  = self::createStub(OutputContract::class);
        $command = $this->createMock(ListBashCommand::class);
        $command->expects($this->once())->method('run')->willReturn($output);

        $container = new Container();
        $container->setSingleton(ListBashCommand::class, $command);

        self::assertSame($output, CliServerCliRouteProvider::listBashHandler($container, self::createStub(RouteContract::class)));
    }

    /**
     * @throws Exception
     */
    public function testHelpHandler(): void
    {
        $output  = self::createStub(OutputContract::class);
        $command = $this->createMock(HelpCommand::class);
        $command->expects($this->once())->method('run')->willReturn($output);

        $container = new Container();
        $container->setSingleton(HelpCommand::class, $command);

        self::assertSame($output, CliServerCliRouteProvider::helpHandler($container, self::createStub(RouteContract::class)));
    }

    /**
     * @throws Exception
     */
    public function testVersionHandler(): void
    {
        $output  = self::createStub(OutputContract::class);
        $command = $this->createMock(VersionCommand::class);
        $command->expects($this->once())->method('run')->willReturn($output);

        $container = new Container();
        $container->setSingleton(VersionCommand::class, $command);

        self::assertSame($output, CliServerCliRouteProvider::versionHandler($container, self::createStub(RouteContract::class)));
    }
}
