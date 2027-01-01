<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\FrankenPhp;

use RuntimeException;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\FrankenPhp\FrankenPhpAppFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the FrankenPhpApp entry point.
 */
final class FrankenPhpAppTest extends TestCase
{
    protected function setUp(): void
    {
        FrankenPhpAppFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        FrankenPhpAppFixture::$app = $app;
    }

    public function testRunHandlesRequestsUntilRuntimeStops(): void
    {
        FrankenPhpAppFixture::$keepRunningReturns = [true, true, false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(3, FrankenPhpAppFixture::$handleCallCount);
        self::assertSame(3, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
    }

    public function testRunStopsAfterMaxRequests(): void
    {
        FrankenPhpAppFixture::$maxRequests         = 2;
        FrankenPhpAppFixture::$keepRunningReturns  = [true, true, true, true];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(2, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
    }

    public function testRunSwallowsThrowableFromHandler(): void
    {
        FrankenPhpAppFixture::$handleThrows        = true;
        FrankenPhpAppFixture::$keepRunningReturns  = [false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(1, FrankenPhpAppFixture::$handleCallCount);
    }

    public function testGetMaxRequestsReturnsZeroWhenUnset(): void
    {
        unset($_SERVER['MAX_REQUESTS']);

        self::assertSame(0, FrankenPhpApp::getMaxRequests());
    }

    public function testGetMaxRequestsReadsServerValue(): void
    {
        $_SERVER['MAX_REQUESTS'] = '5';

        try {
            self::assertSame(5, FrankenPhpApp::getMaxRequests());
        } finally {
            unset($_SERVER['MAX_REQUESTS']);
        }
    }

    public function testARequestThatIsNotValidGetsA400(): void
    {
        FrankenPhpAppFixture::$requestThrowable   = new HttpUriInvalidPortException('Invalid port');
        FrankenPhpAppFixture::$keepRunningReturns = [true, false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertSame(0, FrankenPhpAppFixture::$handleCallCount);
        self::assertSame(2, FrankenPhpAppFixture::$handleFrankenPhpRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, FrankenPhpAppFixture::$invalidRequestResponse?->responseCode);
        self::assertSame(['HTTP/1.1 400 Bad Request', true], FrankenPhpAppFixture::$invalidRequestResponse?->sentHeaders);
    }

    public function testAnErrorThatIsNotAboutTheRequestGetsNo400(): void
    {
        FrankenPhpAppFixture::$requestThrowable   = new RuntimeException('Failure');
        FrankenPhpAppFixture::$keepRunningReturns = [false];

        FrankenPhpAppFixture::run(new HttpConfig());

        self::assertNull(FrankenPhpAppFixture::$invalidRequestResponse);
    }
}
