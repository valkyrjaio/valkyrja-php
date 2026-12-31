<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Http\Application\Entry\RoadRunner;

use Override;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Spiral\RoadRunner\WorkerInterface;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Factory\RequestFactory;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\RoadRunner\RoadRunnerAppSmokeFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the RoadRunnerApp entry point against a fully booted application.
 */
#[RunTestsInSeparateProcesses]
final class RoadRunnerAppTest extends TestCase
{
    private ApplicationContract $workerApp;

    /**
     * The route handler.
     */
    public static function handleRoute(): TextResponse
    {
        return new TextResponse('RoadRunner route');
    }

    #[Override]
    protected function setUp(): void
    {
        $this->workerApp = RoadRunnerApp::bootstrap(new HttpConfig(dir: Directory::$basePath));

        $collection = $this->workerApp->getContainer()->getSingleton(RouteCollectionContract::class);

        $collection->add(
            new Route(
                path: '/roadrunner',
                name: 'roadrunner',
                handler: [self::class, 'handleRoute']
            )
        );
    }

    public function testHandleRoadRunnerRequestDispatchesAndReturnsResponse(): void
    {
        $data = $this->workerApp->getContainer()->getData();

        $request = RequestFactory::fromGlobals(
            server: [
                'REQUEST_URI'    => '/roadrunner',
                'REQUEST_METHOD' => 'GET',
            ]
        );

        $response = RoadRunnerApp::handleRoadRunnerRequest($this->workerApp, $data, $request);

        self::assertInstanceOf(ResponseContract::class, $response);
        self::assertSame('RoadRunner route', (string) $response->getBody());
    }

    public function testRunLoopServesRequestAndRespondsToWorker(): void
    {
        RoadRunnerAppSmokeFixture::reset();

        RoadRunnerAppSmokeFixture::$app      = $this->workerApp;
        RoadRunnerAppSmokeFixture::$worker   = new HttpWorker(self::createStub(WorkerInterface::class));
        RoadRunnerAppSmokeFixture::$requests = [
            new Request(method: 'GET', uri: 'http://localhost/roadrunner'),
            null,
        ];

        RoadRunnerAppSmokeFixture::run(new HttpConfig());

        self::assertSame(StatusCode::OK->value, RoadRunnerAppSmokeFixture::$sentStatus);
        self::assertSame('RoadRunner route', RoadRunnerAppSmokeFixture::$sentBody);
    }
}
