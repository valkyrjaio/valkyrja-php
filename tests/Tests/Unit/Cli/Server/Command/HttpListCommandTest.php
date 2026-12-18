<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Command;

use Valkyrja\Application\Data\CliConfig;
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Provider\HttpApplicationComponentProvider;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Output\Contract\OutputContract;
use Valkyrja\Cli\Interaction\Output\Factory\OutputFactory;
use Valkyrja\Cli\Routing\Data\Contract\RouteContract;
use Valkyrja\Cli\Server\Command\HttpListCommand;
use Valkyrja\Cli\Server\Command\VersionCommand;
use Valkyrja\Tests\Fixtures\Application\Data\CliProtocolsConfigFixture;
use Valkyrja\Tests\Fixtures\Cli\Server\Command\HttpListComponentProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_get_clean;
use function ob_start;
use function strpos;

/**
 * Test the HttpListCommand service.
 */
final class HttpListCommandTest extends TestCase
{
    public function testListsTheRoutesOfTheBootedHttpApplication(): void
    {
        $command = $this->command(new CliProtocolsConfigFixture(
            httpConfig: new HttpConfig(providers: [
                new HttpApplicationComponentProvider(),
                new HttpListComponentProviderFixture(),
            ]),
        ));

        $output   = $command->run();
        $contents = $this->write($output);

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
        self::assertStringContainsString('zebra', $contents);
        self::assertStringContainsString('apple-regex', $contents);
        self::assertStringContainsString('mango', $contents);

        $applePos = strpos($contents, '/apple');
        $mangoPos = strpos($contents, '/mango');
        $zebraPos = strpos($contents, '/zebra');

        self::assertIsInt($applePos);
        self::assertIsInt($mangoPos);
        self::assertIsInt($zebraPos);
        // The routes sort by path
        self::assertLessThan($mangoPos, $applePos);
        self::assertLessThan($zebraPos, $mangoPos);
    }

    public function testNoRoutes(): void
    {
        $command = $this->command(new CliProtocolsConfigFixture(
            httpConfig: new HttpConfig(providers: [new HttpApplicationComponentProvider()]),
        ));

        $output = $command->run();

        self::assertSame(ExitCode::ERROR, $output->getExitCode());
        self::assertStringContainsString('No routes were found', $this->write($output));
    }

    public function testHttpIsNotConfigured(): void
    {
        $output = $this->command(null)->run();

        self::assertSame(ExitCode::ERROR, $output->getExitCode());
        self::assertStringContainsString('Http is not configured', $this->write($output));
    }

    public function testHelp(): void
    {
        $text = 'A command to list all the routes present within the Http component.';

        self::assertSame($text, HttpListCommand::help()->getText());
        self::assertSame($text, HttpListCommand::help()->getFormattedText());
    }

    private function command(CliProtocolsConfigFixture|null $config): HttpListCommand
    {
        $outputFactory = new OutputFactory();

        return new HttpListCommand(
            outputFactory: $outputFactory,
            version: new VersionCommand($outputFactory, new CliConfig(), self::createStub(RouteContract::class)),
            config: $config,
        );
    }

    private function write(OutputContract $output): string
    {
        ob_start();
        $output->writeMessages();

        return (string) ob_get_clean();
    }
}
