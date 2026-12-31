<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Middleware\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Input\Input;
use Valkyrja\Cli\Interaction\Output\Output;
use Valkyrja\Cli\Middleware\Handler\ProcessExitingHandler;
use Valkyrja\Tests\Fixtures\Cli\Middleware\Handler\ProcessExitingHandlerFixture;
use Valkyrja\Tests\Fixtures\Cli\Middleware\LabelMiddlewareLogFixture;
use Valkyrja\Tests\Fixtures\Cli\Middleware\ProcessExitingMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Cli\Middleware\ProcessExitingMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;

/**
 * Test the process exiting handler.
 */
final class ProcessExitingHandlerTest extends HandlerTestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideProcessExitingVectors(): array
    {
        return VectorLoaderFixture::provide('cli.middleware.handler.process-exiting-handler.process-exiting');
    }

    /**
     * Test with the default middleware (empty arrays).
     */
    public function testWithDefaults(): void
    {
        $beforeHandler = new ProcessExitingHandlerFixture($this->container);

        $beforeHandler->processExiting($this->input, $this->output);

        self::assertSame(1, $beforeHandler->getCount());
    }

    /**
     * Test the add method.
     */
    public function testAddWithDefault(): void
    {
        ProcessExitingMiddlewareChangedFixture::resetCounter();

        $handler = new ProcessExitingHandlerFixture($this->container);

        $handler->add(ProcessExitingMiddlewareChangedFixture::class);
        $handler->processExiting($this->input, $this->output);

        // Only once because the last iteration that checks for null nextMiddleware doesn't run because the middleware
        // exits early and doesn't call the handler
        self::assertSame(1, $handler->getCount());
        self::assertSame(1, ProcessExitingMiddlewareChangedFixture::getCounter());
    }

    /**
     * Test the add method.
     */
    public function testAdd(): void
    {
        ProcessExitingMiddlewareChangedFixture::resetCounter();
        ProcessExitingMiddlewareFixture::resetCounter();

        $handler = new ProcessExitingHandlerFixture(
            $this->container,
            ProcessExitingMiddlewareFixture::class
        );

        $handler->add(ProcessExitingMiddlewareChangedFixture::class);
        $handler->processExiting($this->input, $this->output);

        // Only once because the last middleware exits early and doesn't call the handler
        self::assertSame(2, $handler->getCount());
        self::assertSame(1, ProcessExitingMiddlewareChangedFixture::getCounter());
        self::assertSame(1, ProcessExitingMiddlewareFixture::getCounter());
    }

    /**
     * Test the before method.
     */
    public function testBefore(): void
    {
        ProcessExitingMiddlewareChangedFixture::resetCounter();
        ProcessExitingMiddlewareFixture::resetCounter();

        $handler = new ProcessExitingHandlerFixture(
            $this->container,
            ProcessExitingMiddlewareFixture::class,
            ProcessExitingMiddlewareFixture::class
        );

        $handler->processExiting($this->input, $this->output);

        // One time for each middleware and once for the last iteration that checks for null nextMiddleware
        self::assertSame(3, $handler->getCount());
        self::assertSame(0, ProcessExitingMiddlewareChangedFixture::getAndResetCounter());
        self::assertSame(2, ProcessExitingMiddlewareFixture::getAndResetCounter());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideProcessExitingVectors')]
    public function testProcessExitingVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input   = (array) $input;
            $handler = new ProcessExitingHandler(
                self::makeLabelMiddlewareContainer(),
                ...LabelMiddlewareLogFixture::classesOf((array) $input['middleware'])
            );

            $handler->add(...LabelMiddlewareLogFixture::classesOf((array) $input['added']));
            $handler->processExiting(new Input(), new Output());

            return LabelMiddlewareLogFixture::getLabels();
        });
    }
}
