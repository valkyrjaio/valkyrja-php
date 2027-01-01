<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Middleware\RouteNotMatched;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Enum\ExitCode;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Message\Banner;
use Valkyrja\Cli\Interaction\Message\ErrorMessage;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Routing\Collection\RouteCollection;
use Valkyrja\Cli\Routing\Data\Route;
use Valkyrja\Cli\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Cli\Routing\Dispatcher\Router;
use Valkyrja\Cli\Routing\Middleware\Handler\Contract\RouteNotMatchedHandlerContract;
use Valkyrja\Cli\Routing\Middleware\Handler\RouteNotMatchedHandler;
use Valkyrja\Cli\Server\Middleware\RouteNotMatched\CheckCommandForTypoMiddleware;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Cli\Server\Middleware\RouteNotMatched\NoResponseQuestionWriterFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function ob_end_clean;
use function ob_get_clean;
use function ob_start;

final class CheckCommandForTypoMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideRouteNotMatchedVectors(): array
    {
        return VectorLoaderFixture::provide('cli.server.middleware.route-not-matched.check-command-for-typo-middleware.route-not-matched');
    }

    public function testRouteNotMatchedDefault(): void
    {
        $input   = new Input(commandName: 'comand');
        $output  = new Output(isInteractive: false);
        $output2 = new Output(isInteractive: false);
        $handler = $this->createMock(RouteNotMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeNotMatched')
            ->withAnyParameters()
            ->willReturnArgument(1);
        $router = $this->createMock(RouterContract::class);
        $router->expects($this->never())
            ->method('dispatch')
            ->withAnyParameters()
            ->willReturn($output2);
        $collection = new RouteCollection();
        $collection->add(
            new Route(
                name: 'command',
                description: 'description',
                handler: static fn (): null => null,
            ),
            new Route(
                name: 'command2',
                description: 'description',
                handler: static fn (): null => null,
            )
        );

        $middleware = new CheckCommandForTypoMiddleware(
            router: $router,
            collection: $collection,
        );

        ob_start();
        $outputFromMiddleware = $middleware->routeNotMatched($input, $output, $handler);
        $outputFromOutput     = ob_get_clean();

        self::assertSame($output, $outputFromMiddleware);
        self::assertStringContainsString('Did you mean to run one of the following commands?', $outputFromOutput);
        self::assertStringContainsString('(`command` or `command2` or `no`)', $outputFromOutput);
        self::assertStringContainsString('> You answered: `no`', $outputFromOutput);
    }

    public function testRouteNotMatched(): void
    {
        $input   = new Input(commandName: 'comand');
        $output  = new Output(isInteractive: false);
        $output2 = new Output(isInteractive: false);
        $handler = $this->createMock(RouteNotMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeNotMatched')
            ->withAnyParameters()
            ->willReturnArgument(1);
        $router = $this->createMock(RouterContract::class);
        $router->expects($this->once())
            ->method('dispatch')
            ->withAnyParameters()
            ->willReturn($output2);
        $collection = new RouteCollection();
        $collection->add(
            new Route(
                name: 'command',
                description: 'description',
                handler: static fn (): null => null,
            ),
            new Route(
                name: 'command2',
                description: 'description',
                handler: static fn (): null => null,
            )
        );

        $middleware = new CheckCommandForTypoMiddleware(
            router: $router,
            collection: $collection,
            defaultAnswer: 'command'
        );

        ob_start();
        $outputFromMiddleware = $middleware->routeNotMatched($input, $output, $handler);
        $outputFromOutput     = ob_get_clean();

        self::assertSame($output2, $outputFromMiddleware);
        self::assertStringContainsString('Did you mean to run one of the following commands?', $outputFromOutput);
        self::assertStringContainsString('(`command` or `command2`)', $outputFromOutput);
        self::assertStringContainsString('> You answered: `command`', $outputFromOutput);
    }

    public function testRouteNotMatchedWithInvalidCommandThatIsNotInCollection(): void
    {
        $input   = new Input(commandName: 'comand');
        $output  = new Output(isInteractive: false);
        $output2 = new Output(isInteractive: false);
        $handler = $this->createMock(RouteNotMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeNotMatched')
            ->withAnyParameters()
            ->willReturnArgument(1);
        $router = $this->createMock(RouterContract::class);
        $router->expects($this->never())
            ->method('dispatch')
            ->withAnyParameters()
            ->willReturn($output2);
        $collection = new RouteCollection();
        $collection->add(
            new Route(
                name: 'command',
                description: 'description',
                handler: static fn (): null => null,
            ),
            new Route(
                name: 'command2',
                description: 'description',
                handler: static fn (): null => null,
            )
        );

        $middleware = new CheckCommandForTypoMiddleware(
            router: $router,
            collection: $collection,
            defaultAnswer: 'invalidcommand'
        );

        ob_start();
        $outputFromMiddleware = $middleware->routeNotMatched($input, $output, $handler);
        $outputFromOutput     = ob_get_clean();

        self::assertSame($output, $outputFromMiddleware);
        self::assertStringContainsString('Did you mean to run one of the following commands?', $outputFromOutput);
        self::assertStringContainsString('(`command` or `command2` or `invalidcommand`)', $outputFromOutput);
        self::assertStringContainsString('> You answered: `invalidcommand`', $outputFromOutput);
    }

    public function testRouteNotMatchedWithNoMatches(): void
    {
        $input   = new Input(commandName: 'comand');
        $output  = new Output(isInteractive: false);
        $output2 = new Output(isInteractive: false);
        $handler = $this->createMock(RouteNotMatchedHandlerContract::class);
        $handler->expects($this->once())
            ->method('routeNotMatched')
            ->withAnyParameters()
            ->willReturnArgument(1);
        $router = $this->createMock(RouterContract::class);
        $router->expects($this->never())
            ->method('dispatch')
            ->withAnyParameters()
            ->willReturn($output2);
        $collection = new RouteCollection();
        $collection->add(
            new Route(
                name: 'nomatch',
                description: 'description',
                handler: static fn (): null => null,
            ),
            new Route(
                name: 'nomatch2',
                description: 'description',
                handler: static fn (): null => null,
            )
        );

        $middleware = new CheckCommandForTypoMiddleware(
            router: $router,
            collection: $collection
        );

        ob_start();
        $outputFromMiddleware = $middleware->routeNotMatched($input, $output, $handler);
        $outputFromOutput     = ob_get_clean();

        self::assertSame($output, $outputFromMiddleware);
        self::assertEmpty($outputFromOutput);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideRouteNotMatchedVectors')]
    public function testRouteNotMatchedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input       = (array) $input;
            $commandName = (string) $input['commandName'];
            $collection  = new RouteCollection();

            foreach ((array) $input['routes'] as $route) {
                $collection->add(RouteVectorFixture::route($route));
            }

            $writer = new NoResponseQuestionWriterFixture();
            // The output the router returns for a command it does not find.
            $output = new Output(isInteractive: (bool) ($input['isInteractive'] ?? true), exitCode: ExitCode::ERROR)
                ->withWriters($writer)
                ->withMessages(new Banner(new ErrorMessage("Command `$commandName` was not found.")));

            ob_start();

            try {
                $result = new CheckCommandForTypoMiddleware(router: new Router(collection: $collection), collection: $collection)
                    ->routeNotMatched(new Input(commandName: $commandName), $output, new RouteNotMatchedHandler());
            } finally {
                ob_end_clean();
            }

            $exitCode = $result->getExitCode();

            return [
                'asked'    => $writer->wroteQuestion,
                'exitCode' => $exitCode instanceof ExitCode ? $exitCode->name : $exitCode,
            ];
        });
    }
}
