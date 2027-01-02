<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Application\Entry;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\PushApp;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Handler\Contract\JobHandlerContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class PushAppTest extends TestCase
{
    /**
     * @return array<string, array{JobResult, StatusCode}>
     */
    public static function statusProvider(): array
    {
        return [
            'ack deletes'             => [JobResult::ACK, StatusCode::NO_CONTENT],
            'retry redelivers'        => [JobResult::RETRY, StatusCode::SERVICE_UNAVAILABLE],
            'fail is terminal'        => [JobResult::FAIL, StatusCode::UNPROCESSABLE_CONTENT],
            'dead letter is terminal' => [JobResult::DEAD_LETTER, StatusCode::UNPROCESSABLE_CONTENT],
        ];
    }

    /**
     * The processor reads the response status as the settlement, so this
     * mapping is the entire push-side settlement contract.
     */
    #[DataProvider('statusProvider')]
    public function testRespond(JobResult $result, StatusCode $expected): void
    {
        self::assertSame($expected, PushApp::respond($result)->getStatusCode());
    }

    public function testEveryAcknowledgementIsATwoHundred(): void
    {
        self::assertLessThan(300, PushApp::respond(JobResult::ACK)->getStatusCode()->value);
    }

    public function testEveryFailureIsNotATwoHundred(): void
    {
        foreach ([JobResult::RETRY, JobResult::FAIL, JobResult::DEAD_LETTER] as $result) {
            self::assertGreaterThanOrEqual(300, PushApp::respond($result)->getStatusCode()->value);
        }
    }

    public function testRunCallsAnOverriddenBootstrapThrowableHandler(): void
    {
        $handler = self::createStub(JobHandlerContract::class);
        $handler->method('run')->willReturn(JobResult::ACK);

        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($handler);

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        $entry = new class extends PushApp {
            public static ApplicationContract $appMock;

            /** @var array{ApplicationContract, ContainerContract}[] */
            public static array $bootstrapped = [];

            #[Override]
            public static function start(ConfigContract $config): ApplicationContract
            {
                return self::$appMock;
            }

            #[Override]
            public static function bootstrapThrowableHandler(ApplicationContract $app, ContainerContract $container): void
            {
                self::$bootstrapped[] = [$app, $container];
            }

            #[Override]
            public static function mapRequest(ServerRequestContract $request): JobContract
            {
                return new Job(name: 'test');
            }

            #[Override]
            public static function send(ResponseContract $response): void
            {
            }
        };
        $entry::$appMock = $app;

        $entry::run(new QueueConfig(), new ServerRequest());

        self::assertSame([[$app, $container]], $entry::$bootstrapped);
    }
}
