<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\FrankenPhp;

use Override;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\FrankenPhp\FrankenPhpApp;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\FrankenPhp\FrankenPhpAppSmokeFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the FrankenPhpApp entry point against a fully booted application.
 */
#[RunTestsInSeparateProcesses]
final class FrankenPhpAppTest extends TestCase
{
    private ApplicationContract $workerApp;

    /**
     * The route handler.
     */
    public static function handleRoute(): TextResponse
    {
        return new TextResponse('FrankenPhp route');
    }

    #[Override]
    protected function setUp(): void
    {
        $this->workerApp = FrankenPhpApp::bootstrap(new HttpConfig(dir: Directory::$basePath));

        $collection = $this->workerApp->getContainer()->getSingleton(RouteCollectionContract::class);

        $collection->add(
            new Route(
                path: '/franken',
                name: 'franken',
                handler: [self::class, 'handleRoute']
            )
        );
    }

    public function testRunLoopDispatchesRouteAndEmitsThroughSapi(): void
    {
        FrankenPhpAppSmokeFixture::reset();

        FrankenPhpAppSmokeFixture::$app        = $this->workerApp;
        FrankenPhpAppSmokeFixture::$requestUri = '/franken';

        FrankenPhpAppSmokeFixture::run(new HttpConfig());

        self::assertStringContainsString('FrankenPhp route', (string) FrankenPhpAppSmokeFixture::$sentBody);
    }
}
