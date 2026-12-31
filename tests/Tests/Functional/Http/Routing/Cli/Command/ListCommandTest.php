<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Routing\Cli\Command;

use Valkyrja\Application\Data\CliConfig;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Entry\Cli;
use Valkyrja\Application\Provider\CliWithHttpApplicationComponentProvider;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Input\Factory\InputFactory;
use Valkyrja\Cli\Interaction\Message\Contract\MessageContract;
use Valkyrja\Cli\Server\Handler\Contract\InputHandlerContract;
use Valkyrja\Http\Routing\Cli\Command\Constant\CommandName;
use Valkyrja\Tests\Fixtures\Application\Provider\HttpComponentProviderFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

use function array_map;
use function implode;

final class ListCommandTest extends TestCase
{
    public function testACliApplicationListsItsHttpRoutes(): void
    {
        $container = Cli::app(
            new CliConfig(
                dir: Directory::$basePath,
                debugMode: true,
                providers: [
                    new CliWithHttpApplicationComponentProvider(),
                    new HttpComponentProviderFixture(),
                ],
            )
        )->getContainer();

        $output = $container->getSingleton(InputHandlerContract::class)->handle(
            InputFactory::fromGlobals(args: ['cli', CommandName::LIST], applicationName: 'cli', commandName: 'list')
        );

        $text = implode('', array_map(
            static fn (MessageContract $message): string => $message->getText(),
            $output->getMessages()
        ));

        self::assertSame(ExitCode::SUCCESS, $output->getExitCode());
        self::assertStringContainsString('Routes:', $text);
        self::assertStringContainsString('/version', $text);
        self::assertStringContainsString('Name: version', $text);
    }
}
