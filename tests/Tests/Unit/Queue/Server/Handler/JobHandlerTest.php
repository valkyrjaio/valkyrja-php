<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Server\Handler;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Queue\Client\Manager\Contract\InternalClientContract;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Middleware\Handler\JobReceivedHandler;
use Valkyrja\Queue\Middleware\Handler\ResultSettledHandler;
use Valkyrja\Queue\Middleware\Handler\SettlingResultHandler;
use Valkyrja\Queue\Middleware\Handler\ThrowableCaughtHandler;
use Valkyrja\Queue\Routing\Collection\RouteCollection;
use Valkyrja\Queue\Routing\Data\Contract\RouteContract;
use Valkyrja\Queue\Routing\Data\Route;
use Valkyrja\Queue\Routing\Dispatcher\Contract\RouterContract;
use Valkyrja\Queue\Routing\Dispatcher\Router;
use Valkyrja\Queue\Server\Handler\Contract\JobHandlerContract;
use Valkyrja\Queue\Server\Handler\JobHandler;
use Valkyrja\Queue\Server\Middleware\ThrowableCaught\RetryPolicyThrowableCaughtMiddleware;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNonRetryableJobException;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerWorkerShutdownException;
use Valkyrja\Tests\Fixtures\Queue\Application\Entry\InternalAppFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\JobReceivedMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\JobReceivedMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\ResultSettledMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\SettlingResultMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\ThrowableCaughtMiddlewareChangedFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\ThrowableCaughtMiddlewareThrowingFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;

final class JobHandlerTest extends TestCase
{
    /** @var non-empty-string */
    protected const string NAME = 'SendWelcomeEmail';

    protected Container $container;

    protected RouteCollection $collection;

    protected JobReceivedHandler $jobReceivedHandler;

    protected ThrowableCaughtHandler $throwableCaughtHandler;

    protected SettlingResultHandler $settlingResultHandler;

    protected ResultSettledHandler $resultSettledHandler;

    /**
     * @return array<non-empty-string, array{Throwable, positive-int, JobResult}>
     */
    public static function throwingThrowableCaughtProvider(): array
    {
        return [
            'an attempt is left'        => [new RuntimeException('boom'), 2, JobResult::RETRY],
            'the ceiling is reached'    => [new RuntimeException('boom'), 3, JobResult::DEAD_LETTER],
            'a shutdown at the ceiling' => [new QueueServerWorkerShutdownException('draining'), 3, JobResult::RETRY],
            'a non-retryable throwable' => [new QueueServerNonRetryableJobException('bad'), 1, JobResult::FAIL],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->container = new Container();

        // Every middleware the job handler tests schedule is bound, the same way an application binds its own.
        $this->container->bindSingleton(JobReceivedMiddlewareChangedFixture::class, static fn (): JobReceivedMiddlewareChangedFixture => new JobReceivedMiddlewareChangedFixture());
        $this->container->bindSingleton(JobReceivedMiddlewareFixture::class, static fn (): JobReceivedMiddlewareFixture => new JobReceivedMiddlewareFixture());
        $this->container->bindSingleton(ResultSettledMiddlewareFixture::class, static fn (): ResultSettledMiddlewareFixture => new ResultSettledMiddlewareFixture());
        $this->container->bindSingleton(SettlingResultMiddlewareFixture::class, static fn (): SettlingResultMiddlewareFixture => new SettlingResultMiddlewareFixture());
        $this->container->bindSingleton(ThrowableCaughtMiddlewareChangedFixture::class, static fn (): ThrowableCaughtMiddlewareChangedFixture => new ThrowableCaughtMiddlewareChangedFixture());
        $this->container->bindSingleton(RetryPolicyThrowableCaughtMiddleware::class, static fn (): RetryPolicyThrowableCaughtMiddleware => new RetryPolicyThrowableCaughtMiddleware());

        $this->collection             = new RouteCollection();
        $this->jobReceivedHandler     = new JobReceivedHandler($this->container);
        $this->throwableCaughtHandler = new ThrowableCaughtHandler($this->container);
        $this->settlingResultHandler  = new SettlingResultHandler($this->container);
        $this->resultSettledHandler   = new ResultSettledHandler($this->container);
    }

    public function testHandleDispatchesThroughTheRouter(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        self::assertSame(JobResult::ACK, $this->handler()->handle(new Job(name: self::NAME)));
    }

    public function testHandlePublishesTheJobInTheContainer(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        $job = new Job(name: self::NAME);

        $this->handler()->handle($job);

        self::assertSame($job, $this->container->getSingleton(JobContract::class));
    }

    public function testHandleRunsTheJobReceivedStage(): void
    {
        JobReceivedMiddlewareFixture::resetCounter();
        $this->jobReceivedHandler->add(JobReceivedMiddlewareFixture::class);
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        self::assertSame(JobResult::ACK, $this->handler()->handle(new Job(name: self::NAME)));
        self::assertSame(1, JobReceivedMiddlewareFixture::getCounter());
    }

    public function testJobReceivedMiddlewareCanShortCircuit(): void
    {
        JobReceivedMiddlewareChangedFixture::resetCounter();
        $this->jobReceivedHandler->add(JobReceivedMiddlewareChangedFixture::class);

        // The middleware settles the job without the router ever running
        self::assertSame(JobResult::FAIL, $this->handler()->handle(new Job(name: 'Unrouted')));
        self::assertSame(1, JobReceivedMiddlewareChangedFixture::getCounter());
    }

    public function testHandleSeedsARetryFromAThrowable(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => throw new RuntimeException('boom')));

        // With no policy middleware registered the neutral seed survives
        self::assertSame(JobResult::RETRY, $this->handler()->handle(new Job(name: self::NAME)));
    }

    public function testThrowableCaughtMiddlewareCanChangeTheOutcome(): void
    {
        ThrowableCaughtMiddlewareChangedFixture::resetCounter();
        $this->throwableCaughtHandler->add(ThrowableCaughtMiddlewareChangedFixture::class);
        $this->collection->add($this->route(static fn (): JobResult => throw new RuntimeException('boom')));

        self::assertSame(JobResult::DEAD_LETTER, $this->handler()->handle(new Job(name: self::NAME)));
        self::assertSame(1, ThrowableCaughtMiddlewareChangedFixture::getCounter());
    }

    /**
     * @param positive-int $attempts
     */
    #[DataProvider('throwingThrowableCaughtProvider')]
    public function testHandleReturnsAnOutcomeWhenTheThrowableCaughtMiddlewareThrows(Throwable $throwable, int $attempts, JobResult $expected): void
    {
        ThrowableCaughtMiddlewareThrowingFixture::resetCounter();
        $this->container->bindSingleton(ThrowableCaughtMiddlewareThrowingFixture::class, static fn (): ThrowableCaughtMiddlewareThrowingFixture => new ThrowableCaughtMiddlewareThrowingFixture());
        $this->throwableCaughtHandler->add(ThrowableCaughtMiddlewareThrowingFixture::class, RetryPolicyThrowableCaughtMiddleware::class);
        $this->collection->add($this->route(static fn (): JobResult => throw $throwable));

        self::assertSame($expected, $this->handler()->handle(new Job(name: self::NAME, attempts: $attempts, maxAttempts: 3)));
        self::assertSame(1, ThrowableCaughtMiddlewareThrowingFixture::getCounter());
    }

    public function testAWorkerShutdownRetriesAtTheCeilingWithoutPenalty(): void
    {
        $this->throwableCaughtHandler->add(RetryPolicyThrowableCaughtMiddleware::class);
        $this->collection->add($this->route(
            static fn (): JobResult => throw new QueueServerWorkerShutdownException('draining')
        ));

        // A shutdown did not spend an attempt, so the ceiling must not turn the
        // retry into a dead letter and drop work for an unrelated reason
        self::assertSame(
            JobResult::RETRY,
            $this->handler()->handle(new Job(name: self::NAME, attempts: 3, maxAttempts: 3))
        );
    }

    public function testAHandlerReturnedRetryIsCappedAtTheCeiling(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::RETRY));

        // A retry is the one outcome the framework overrides: on the last
        // attempt there is nowhere left to retry into
        self::assertSame(
            JobResult::DEAD_LETTER,
            $this->handler()->handle(new Job(name: self::NAME, attempts: 3, maxAttempts: 3))
        );
    }

    public function testAHandlerReturnedRetrySurvivesWhileAttemptsRemain(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::RETRY));

        self::assertSame(
            JobResult::RETRY,
            $this->handler()->handle(new Job(name: self::NAME, attempts: 2, maxAttempts: 3))
        );
    }

    public function testATerminalOutcomeIsNeverCapped(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        self::assertSame(
            JobResult::ACK,
            $this->handler()->handle(new Job(name: self::NAME, attempts: 3, maxAttempts: 3))
        );
    }

    public function testHandleRethrowsInDebugMode(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => throw new RuntimeException('boom')));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('boom');

        $this->handler(debug: true)->handle(new Job(name: self::NAME));
    }

    public function testSettleRunsTheSettlingResultStage(): void
    {
        SettlingResultMiddlewareFixture::resetCounter();
        $this->settlingResultHandler->add(SettlingResultMiddlewareFixture::class);

        self::assertSame(
            JobResult::ACK,
            $this->handler()->settle(new Job(name: self::NAME), JobResult::ACK)
        );
        self::assertSame(1, SettlingResultMiddlewareFixture::getCounter());
    }

    public function testTerminateRunsTheResultSettledStage(): void
    {
        ResultSettledMiddlewareFixture::resetCounter();
        $this->resultSettledHandler->add(ResultSettledMiddlewareFixture::class);

        $this->handler()->terminate(new Job(name: self::NAME), JobResult::ACK);

        self::assertSame(1, ResultSettledMiddlewareFixture::getCounter());
    }

    public function testRunBundlesHandleAndSettle(): void
    {
        SettlingResultMiddlewareFixture::resetCounter();
        $this->settlingResultHandler->add(SettlingResultMiddlewareFixture::class);
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        self::assertSame(JobResult::ACK, $this->handler()->run(new Job(name: self::NAME)));
        self::assertSame(1, SettlingResultMiddlewareFixture::getCounter());
    }

    public function testRunLeavesTerminateForTheAdapter(): void
    {
        ResultSettledMiddlewareFixture::resetCounter();
        $this->resultSettledHandler->add(ResultSettledMiddlewareFixture::class);
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        $this->handler()->run(new Job(name: self::NAME));

        // The adapter settles between run() and terminate(), so run() must not fire it
        self::assertSame(0, ResultSettledMiddlewareFixture::getCounter());
    }

    public function testTheDefaultRouterHoldsTheContainerOfTheHandler(): void
    {
        $container = new Container();
        $result    = JobResult::ACK;
        $received  = null;

        $route = $this->route(static function (ContainerContract $container) use (&$received, $result): JobResult {
            $received = $container;

            return $result;
        });

        // The default router holds no route, so the handler dispatches one directly.
        $handler = new class($container) extends JobHandler {
            public function dispatchRoute(JobContract $job, RouteContract $route): JobResult
            {
                return $this->router->dispatchRoute($job, $route);
            }
        };

        self::assertSame($result, $handler->dispatchRoute(new Job(name: self::NAME), $route));
        self::assertSame($container, $received);
    }

    public function testTheLaterStagesGetTheJobThatWasDispatched(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => JobResult::ACK));

        $replaced = new Job(name: self::NAME);
        $seen     = $this->runAndRecordTheStages(new Job(name: self::NAME), $replaced);

        self::assertSame(['SettlingResult', 'ResultSettled'], array_keys($seen));
        self::assertSame($replaced, $seen['SettlingResult']);
        self::assertSame($replaced, $seen['ResultSettled']);
    }

    public function testTheThrowableCaughtStageGetsTheJobThatWasDispatched(): void
    {
        $this->collection->add($this->route(static fn (): JobResult => throw new RuntimeException('boom')));

        $replaced = new Job(name: self::NAME);
        $seen     = $this->runAndRecordTheStages(new Job(name: self::NAME), $replaced);

        self::assertSame(['ThrowableCaught', 'SettlingResult', 'ResultSettled'], array_keys($seen));
        self::assertSame($replaced, $seen['ThrowableCaught']);
        self::assertSame($replaced, $seen['SettlingResult']);
        self::assertSame($replaced, $seen['ResultSettled']);
    }

    public function testTheLaterStagesGetTheJobThatArrivedWhenNothingWasDispatched(): void
    {
        $job  = new Job(name: self::NAME);
        $seen = $this->runAndRecordTheStages($job, JobResult::FAIL);

        self::assertSame(['SettlingResult', 'ResultSettled'], array_keys($seen));
        self::assertSame($job, $seen['SettlingResult']);
        self::assertSame($job, $seen['ResultSettled']);
    }

    public function testAThrowableIsNotRethrownByDefault(): void
    {
        $router = self::createStub(RouterContract::class);
        $router->method('dispatch')->willThrowException(new RuntimeException('boom'));

        self::assertSame(JobResult::RETRY, new JobHandler(router: $router)->handle(new Job(name: self::NAME)));
    }

    public function testEachStageFindsItsJobInTheContainer(): void
    {
        $arrived  = new Job(name: self::NAME);
        $replaced = new Job(name: 'Replaced');
        $seen     = [];

        $this->jobReceivedHandler = self::createStub(JobReceivedHandler::class);
        $this->jobReceivedHandler->method('jobReceived')->willReturnCallback(
            function () use (&$seen, $replaced): JobContract {
                $seen['JobReceived'] = $this->container->getSingleton(JobContract::class);

                return $replaced;
            }
        );

        $router = self::createStub(RouterContract::class);
        $router->method('dispatch')->willReturnCallback(
            function () use (&$seen): JobResult {
                $seen['Router'] = $this->container->getSingleton(JobContract::class);

                return JobResult::ACK;
            }
        );

        new JobHandler(container: $this->container, router: $router, jobReceivedHandler: $this->jobReceivedHandler)->handle($arrived);

        self::assertSame(['JobReceived' => $arrived, 'Router' => $replaced], $seen);
    }

    /**
     * @param callable(ContainerContract, RouteContract):JobResult $handler
     */
    protected function route(callable $handler): Route
    {
        return new Route(
            name: self::NAME,
            description: 'Send the welcome email',
            handler: $handler,
        );
    }

    protected function handler(bool $debug = false): JobHandler
    {
        return new JobHandler(
            container: $this->container,
            router: new Router(container: $this->container, collection: $this->collection),
            jobReceivedHandler: $this->jobReceivedHandler,
            throwableCaughtHandler: $this->throwableCaughtHandler,
            settlingResultHandler: $this->settlingResultHandler,
            resultSettledHandler: $this->resultSettledHandler,
            debug: $debug,
        );
    }

    /**
     * Take a job through every step, and get the job that each later stage received.
     *
     * @param JobContract|JobResult $received What the JobReceived stage returns
     *
     * @return array<string, JobContract>
     */
    protected function runAndRecordTheStages(JobContract $job, JobContract|JobResult $received): array
    {
        $seen = [];

        $jobReceived = self::createStub(JobReceivedHandler::class);
        $jobReceived->method('jobReceived')->willReturn($received);

        $throwableCaught = self::createStub(ThrowableCaughtHandler::class);
        $throwableCaught->method('throwableCaught')->willReturnCallback(
            static function (JobContract $job, JobResult $result) use (&$seen): JobResult {
                $seen['ThrowableCaught'] = $job;

                return $result;
            }
        );

        $settlingResult = self::createStub(SettlingResultHandler::class);
        $settlingResult->method('settlingResult')->willReturnCallback(
            static function (JobContract $job, JobResult $result) use (&$seen): JobResult {
                $seen['SettlingResult'] = $job;

                return $result;
            }
        );

        $resultSettled = self::createStub(ResultSettledHandler::class);
        $resultSettled->method('resultSettled')->willReturnCallback(
            static function (JobContract $job) use (&$seen): void {
                $seen['ResultSettled'] = $job;
            }
        );

        $this->jobReceivedHandler     = $jobReceived;
        $this->throwableCaughtHandler = $throwableCaught;
        $this->settlingResultHandler  = $settlingResult;
        $this->resultSettledHandler   = $resultSettled;

        $this->container->setSingleton(JobHandlerContract::class, $this->handler());

        // The entry takes the job through every step, and the client settles the job that arrived.
        $client = $this->createMock(InternalClientContract::class);
        $client->expects($this->once())->method('settle')->with(self::identicalTo($job));

        InternalAppFixture::handleJob($this->container, $job, $client);

        return $seen;
    }
}
