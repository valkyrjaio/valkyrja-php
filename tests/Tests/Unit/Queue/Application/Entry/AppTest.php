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
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Application\Data\QueueConfig;
use Valkyrja\Queue\Application\Entry\App;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Handler\Contract\JobHandlerContract;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class AppTest extends TestCase
{
    public function testRunCallsAnOverriddenBootstrapThrowableHandler(): void
    {
        $handler = self::createStub(JobHandlerContract::class);
        $handler->method('run')->willReturn(JobResult::ACK);

        $container = self::createStub(ContainerContract::class);
        $container->method('getSingleton')->willReturn($handler);

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        $entry = new class extends App {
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
        };
        $entry::$appMock = $app;

        $entry::run(new QueueConfig(), new Job(name: 'test'));

        self::assertSame([[$app, $container]], $entry::$bootstrapped);
    }
}
