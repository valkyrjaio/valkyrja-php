<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Functional\Queue;

use Override;
use PDO;
use PDOException;
use Valkyrja\Container\Manager\Container;
use Valkyrja\Orm\Manager\SqliteManager;
use Valkyrja\Queue\Client\Manager\DatabaseClient;
use Valkyrja\Queue\Message\Enum\JobResult;
use Valkyrja\Queue\Message\Job\Contract\JobContract;
use Valkyrja\Queue\Message\Job\Job;
use Valkyrja\Queue\Server\Throwable\Exception\QueueServerNotConnectedException;
use Valkyrja\Support\Time\Microtime;
use Valkyrja\Tests\Fixtures\Application\Entry\DatabaseQueueFixture;
use Valkyrja\Tests\Functional\Abstract\TestCase;

/**
 * Test the database queue against an SQLite database in memory.
 */
final class DatabaseSqliteTest extends TestCase
{
    private const float NOW = 1768564798.0;

    private const int RESERVATION_TIMEOUT_MS = 60_000;

    private PDO $pdo;

    private DatabaseClient $client;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Microtime::freeze(self::NOW);

        $this->pdo = new PDO('sqlite::memory:');
        // An application can key the table on a text column, and SQLite then accepts a row with no key
        $this->pdo->exec(
            'CREATE TABLE queue_jobs (id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(16)))), queue TEXT NOT NULL,'
            . ' envelope TEXT NULL, priority INT NOT NULL DEFAULT 0, available_at_ms BIGINT NOT NULL, reserved_at_ms BIGINT NULL)'
        );

        $manager      = new SqliteManager($this->pdo, new Container());
        $this->client = new DatabaseClient($manager);

        DatabaseQueueFixture::inject($manager, reservationTimeoutMs: self::RESERVATION_TIMEOUT_MS);
    }

    #[Override]
    protected function tearDown(): void
    {
        DatabaseQueueFixture::reset();
        Microtime::unfreeze();

        parent::tearDown();
    }

    public function testAnAcknowledgedJobLeavesTheTable(): void
    {
        $this->client->push(new Job(name: 'First'));

        $job = $this->receive('First');

        // The claim hides the row from the other workers
        self::assertNull(DatabaseQueueFixture::receive());

        DatabaseQueueFixture::settle($job, JobResult::ACK, $this->client);

        self::assertSame(0, $this->countRows());
    }

    public function testARetryGoesBackOntoTheTableOnce(): void
    {
        $this->client->push(new Job(name: 'First', retryDelayMs: 0));

        DatabaseQueueFixture::settle($this->receive('First'), JobResult::RETRY, $this->client);

        self::assertSame(1, $this->countRows());
        self::assertSame(2, $this->receive('First')->getAttempts());
    }

    public function testDisconnectGivesTheJobBack(): void
    {
        $this->client->push(new Job(name: 'First'));

        $this->receive('First');
        DatabaseQueueFixture::disconnect();

        self::assertSame(1, $this->countRows('reserved_at_ms IS NULL'));
    }

    public function testAnUnreadableRowDoesNotHoldUpTheNextJob(): void
    {
        $this->insert("'bad'", 'NULL');
        $this->client->push(new Job(name: 'First'));

        self::assertNull(DatabaseQueueFixture::receive());

        $this->receive('First');
    }

    public function testARowWithNoKeyDoesNotHoldUpTheNextJob(): void
    {
        $this->insert('NULL', "'{}'");
        $this->client->push(new Job(name: 'First'));

        self::assertNull(DatabaseQueueFixture::receive());

        $this->receive('First');
    }

    public function testAWorkerWhoseClaimLapsedLeavesTheRowOfTheNextWorker(): void
    {
        $this->client->push(new Job(name: 'First'));

        $job = $this->receive('First');
        $this->claimByAnotherWorker();

        DatabaseQueueFixture::settle($job, JobResult::ACK, $this->client);

        self::assertSame(1, $this->countRows('reserved_at_ms IS NOT NULL'));
    }

    public function testDisconnectLeavesTheClaimOfTheNextWorker(): void
    {
        $this->client->push(new Job(name: 'First'));

        $this->receive('First');
        $this->claimByAnotherWorker();

        DatabaseQueueFixture::disconnect();

        self::assertSame(1, $this->countRows('reserved_at_ms IS NOT NULL'));
    }

    public function testDisconnectDropsTheConnectionWhenTheReleaseFails(): void
    {
        $this->client->push(new Job(name: 'First'));
        $this->receive('First');
        $this->pdo->exec('DROP TABLE queue_jobs');

        try {
            DatabaseQueueFixture::disconnect();

            self::fail('Expected the release failure to reach the caller');
        } catch (PDOException) {
            $this->expectException(QueueServerNotConnectedException::class);

            DatabaseQueueFixture::receive();
        }
    }

    /**
     * Receive the next job, and check its name.
     */
    private function receive(string $name): JobContract
    {
        $job = DatabaseQueueFixture::receive();

        self::assertNotNull($job);
        self::assertSame($name, $job->getName());

        return $job;
    }

    /**
     * Put a row at the head of the queue.
     */
    private function insert(string $id, string $envelope): void
    {
        $this->pdo->exec(
            "INSERT INTO queue_jobs (id, queue, envelope, priority, available_at_ms) VALUES ($id, 'default', $envelope, 9, 0)"
        );
    }

    /**
     * Claim the row again, the way a second worker does after the reservation lapsed.
     */
    private function claimByAnotherWorker(): void
    {
        $this->pdo->exec('UPDATE queue_jobs SET reserved_at_ms = reserved_at_ms + ' . self::RESERVATION_TIMEOUT_MS);
    }

    private function countRows(string $where = '1 = 1'): int
    {
        $statement = $this->pdo->query("SELECT COUNT(*) FROM queue_jobs WHERE $where");

        self::assertNotFalse($statement);

        return (int) $statement->fetchColumn();
    }
}
