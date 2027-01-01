<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\Abstract;

use Override;
use PhpAmqpLib\Connection\AbstractConnection;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Queue\Client\Manager\AmqpClient;
use Valkyrja\Queue\Client\Manager\Contract\InternalClientContract;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Handler\Contract\JobHandlerContract;
use Valkyrja\Tests\Fixtures\Application\Entry\InternalQueueFixture;
use Valkyrja\Tests\Fixtures\Application\Entry\ProcessStateInternalQueueFixture;
use Valkyrja\Tests\Fixtures\Queue\Routing\Handler\ProcessStateFixture;
use Valkyrja\Tests\Fixtures\Queue\Routing\Provider\QueueRoutingProviderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function date_default_timezone_get;
use function date_default_timezone_set;
use function restore_exception_handler;
use function set_exception_handler;

final class InternalQueueTest extends TestCase
{
    protected string $basePath;

    protected string $timezone;

    /**
     * @return array<string, array{int, JobResult, JobResult}>
     */
    public static function provideAttempts(): array
    {
        return [
            'a retry with an attempt left'   => [2, JobResult::RETRY, JobResult::RETRY],
            'a retry after the last attempt' => [3, JobResult::RETRY, JobResult::DEAD_LETTER],
            'a success on the last attempt'  => [3, JobResult::ACK, JobResult::ACK],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = Directory::$basePath;
        $this->timezone = date_default_timezone_get();

        ProcessStateFixture::reset();
    }

    #[Override]
    protected function tearDown(): void
    {
        Directory::$basePath = $this->basePath;
        date_default_timezone_set($this->timezone);

        ProcessStateFixture::reset();

        parent::tearDown();
    }

    public function testBootstrapLeavesTheHostProcessStateInPlace(): void
    {
        ProcessStateInternalQueueFixture::bootstrap(ProcessStateInternalQueueFixture::getConfig());

        self::assertSame($this->basePath, Directory::$basePath);
        self::assertSame($this->timezone, date_default_timezone_get());
    }

    public function testAJobSeesTheProcessStateOfTheQueueApplication(): void
    {
        $app = ProcessStateInternalQueueFixture::bootstrap(ProcessStateInternalQueueFixture::getConfig());

        ProcessStateInternalQueueFixture::handle(
            app: $app,
            data: $app->getContainer()->getSingleton(ContainerData::class),
            job: new JobFactory()->create(QueueRoutingProviderFixture::RECORD_PROCESS_STATE),
            client: new InMemoryClient(),
        );

        self::assertSame(ProcessStateInternalQueueFixture::getConfig()->dir, ProcessStateFixture::$basePath);
        self::assertSame(ProcessStateInternalQueueFixture::TIMEZONE, ProcessStateFixture::$timezone);
        self::assertSame($this->basePath, Directory::$basePath);
        self::assertSame($this->timezone, date_default_timezone_get());
    }

    public function testSettleRedeliversThroughAClientNoProcessorOwns(): void
    {
        // The buffer is not an entry-driving client, so a guard written against
        // that class alone leaves its retry unsettled and the job disappears
        $client = new InMemoryClient();

        ProcessStateInternalQueueFixture::settle(
            new JobFactory()->create(QueueRoutingProviderFixture::ALWAYS_ACK),
            JobResult::RETRY,
            $client,
        );

        self::assertCount(1, $client->getBuffered());
    }

    public function testSettleLeavesAProcessorOwnedClientAlone(): void
    {
        // This broker answers a retry from its own settlement, and refuses a
        // requeue, so reaching it here would throw rather than redeliver
        $client = new AmqpClient(connection: self::createStub(AbstractConnection::class));

        ProcessStateInternalQueueFixture::settle(
            new JobFactory()->create(QueueRoutingProviderFixture::ALWAYS_ACK),
            JobResult::RETRY,
            $client,
        );

        self::assertSame([], $client->getPushed());
    }

    /**
     * A job whose attempts ran out is dead-lettered, and only a retry needs an attempt.
     */
    #[DataProvider('provideAttempts')]
    public function testARetryNeedsAnAttemptThatIsLeft(int $attempts, JobResult $handled, JobResult $settled): void
    {
        $job = new Job(name: 'job', attempts: $attempts, maxAttempts: 3);

        $handler = $this->createMock(JobHandlerContract::class);
        $handler->method('handle')->willReturn($handled);
        $handler->expects($this->once())->method('settle')->with($job, $settled)->willReturnArgument(1);

        $container = new Container();
        $container->setSingleton(JobHandlerContract::class, $handler);

        $client = $this->createMock(InternalClientContract::class);
        $client->expects($this->once())->method('settle')->with($job, $settled);

        InternalQueueFixture::handleJob($container, $job, $client);
    }

    public function testTheExceptionHandlerOfTheHostStaysInPlace(): void
    {
        $handler = static function (Throwable $throwable): void {
        };

        set_exception_handler($handler);

        try {
            ProcessStateInternalQueueFixture::bootstrap(ProcessStateInternalQueueFixture::getConfig());

            self::assertSame($handler, set_exception_handler(null));
        } finally {
            restore_exception_handler();
            restore_exception_handler();
        }
    }

    public function testAFailedSettlementLeavesTheHostProcessStateInPlace(): void
    {
        $app    = ProcessStateInternalQueueFixture::bootstrap(ProcessStateInternalQueueFixture::getConfig());
        $client = self::createStub(InternalClientContract::class);
        $client->method('settle')->willThrowException(new RuntimeException('The client failed'));

        try {
            ProcessStateInternalQueueFixture::handle(
                app: $app,
                data: $app->getContainer()->getSingleton(ContainerData::class),
                job: new JobFactory()->create(QueueRoutingProviderFixture::RECORD_PROCESS_STATE),
                client: $client,
            );

            self::fail('Expected the failure to reach the host');
        } catch (RuntimeException $exception) {
            self::assertSame('The client failed', $exception->getMessage());
        }

        self::assertSame($this->basePath, Directory::$basePath);
        self::assertSame($this->timezone, date_default_timezone_get());
    }
}
