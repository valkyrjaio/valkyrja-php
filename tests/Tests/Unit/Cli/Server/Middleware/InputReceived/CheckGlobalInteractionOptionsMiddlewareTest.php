<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Server\Middleware\InputReceived;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Data\CliInteractionConfig;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Option\Option;
use Valkyrja\Cli\Middleware\Handler\Contract\InputReceivedHandlerContract;
use Valkyrja\Cli\Middleware\Handler\InputReceivedHandler;
use Valkyrja\Cli\Routing\Constant\OptionName;
use Valkyrja\Cli\Routing\Constant\OptionShortName;
use Valkyrja\Cli\Server\Middleware\InputReceived\CheckGlobalInteractionOptionsMiddleware;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CheckGlobalInteractionOptionsMiddlewareTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideInputReceivedVectors(): array
    {
        return VectorLoaderFixture::provide('cli.server.middleware.input-received.check-global-interaction-options-middleware.input-received');
    }

    public function testWithoutHelpOptions(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input();
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertTrue($config->isInteractive);
        self::assertFalse($config->isQuiet);
        self::assertFalse($config->isSilent);
    }

    public function testWithNoInteractionOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionName::NO_INTERACTION));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertFalse($config->isInteractive);
        self::assertFalse($config->isQuiet);
        self::assertFalse($config->isSilent);
    }

    public function testWithNoInteractionShortOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionShortName::NO_INTERACTION));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertFalse($config->isInteractive);
        self::assertFalse($config->isQuiet);
        self::assertFalse($config->isSilent);
    }

    public function testWithQuietOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionName::QUIET));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertTrue($config->isInteractive);
        self::assertTrue($config->isQuiet);
        self::assertFalse($config->isSilent);
    }

    public function testWithQuietShortOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionShortName::QUIET));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertTrue($config->isInteractive);
        self::assertTrue($config->isQuiet);
        self::assertFalse($config->isSilent);
    }

    public function testWithSilentOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionName::SILENT));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertTrue($config->isInteractive);
        self::assertFalse($config->isQuiet);
        self::assertTrue($config->isSilent);
    }

    public function testWithSilentShortOption(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(new Option(name: OptionShortName::SILENT));
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertTrue($config->isInteractive);
        self::assertFalse($config->isQuiet);
        self::assertTrue($config->isSilent);
    }

    public function testWithAllOptions(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(
            new Option(name: OptionName::NO_INTERACTION),
            new Option(name: OptionName::QUIET),
            new Option(name: OptionName::SILENT),
        );
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertFalse($config->isInteractive);
        self::assertTrue($config->isQuiet);
        self::assertTrue($config->isSilent);
    }

    public function testWithAllShortOptions(): void
    {
        $config  = new CliInteractionConfig();
        $input   = new Input()->withOptions(
            new Option(name: OptionShortName::NO_INTERACTION),
            new Option(name: OptionShortName::QUIET),
            new Option(name: OptionShortName::SILENT),
        );
        $handler = $this->createMock(InputReceivedHandlerContract::class);
        $handler
            ->expects($this->once())
            ->method('inputReceived')
            ->with($input)
            ->willReturn($input);

        $middleware = new CheckGlobalInteractionOptionsMiddleware(
            config: $config,
            noInteractionOptionName: OptionName::NO_INTERACTION,
            noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
            quietOptionName: OptionName::QUIET,
            quietOptionShortName: OptionShortName::QUIET,
            silentOptionName: OptionName::SILENT,
            silentOptionShortName: OptionShortName::SILENT
        );

        $inputAfterMiddleware = $middleware->inputReceived($input, $handler);

        self::assertSame($input, $inputAfterMiddleware);
        self::assertFalse($config->isInteractive);
        self::assertTrue($config->isQuiet);
        self::assertTrue($config->isSilent);
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideInputReceivedVectors')]
    public function testInputReceivedVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $config = new CliInteractionConfig();

            new CheckGlobalInteractionOptionsMiddleware(
                config: $config,
                noInteractionOptionName: OptionName::NO_INTERACTION,
                noInteractionOptionShortName: OptionShortName::NO_INTERACTION,
                quietOptionName: OptionName::QUIET,
                quietOptionShortName: OptionShortName::QUIET,
                silentOptionName: OptionName::SILENT,
                silentOptionShortName: OptionShortName::SILENT,
            )->inputReceived(RouteVectorFixture::input((array) $input), new InputReceivedHandler());

            return [
                'isInteractive' => $config->isInteractive,
                'isQuiet'       => $config->isQuiet,
                'isSilent'      => $config->isSilent,
            ];
        });
    }
}
