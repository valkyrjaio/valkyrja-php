<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Queue\Client\Provider;

use Google\Cloud\PubSub\Topic;
use Override;
use PHPUnit\Framework\MockObject\Exception;
use Predis\Client;
use Predis\ClientInterface;
use ReflectionProperty;
use Valkyrja\Application\Constant\ApplicationInfo;
use Valkyrja\Application\Data\Contract\ConfigContract;
use Valkyrja\Orm\Manager\Contract\ManagerContract;
use Valkyrja\PhpUnit\Abstract\ServiceProviderTestCase;
use Valkyrja\Queue\Client\Data\Contract\QueueAmqpClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueBeanstalkdClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueDatabaseClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueDeferredClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueuePubSubClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueRedisClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueSqsClientConfigContract;
use Valkyrja\Queue\Client\Data\Contract\QueueSyncClientConfigContract;
use Valkyrja\Queue\Client\Data\QueueAmqpClientConfig;
use Valkyrja\Queue\Client\Data\QueueBeanstalkdClientConfig;
use Valkyrja\Queue\Client\Data\QueueClientConfig;
use Valkyrja\Queue\Client\Data\QueueDatabaseClientConfig;
use Valkyrja\Queue\Client\Data\QueuePubSubClientConfig;
use Valkyrja\Queue\Client\Data\QueueRedisClientConfig;
use Valkyrja\Queue\Client\Data\QueueSqsClientConfig;
use Valkyrja\Queue\Client\Manager\AmqpClient;
use Valkyrja\Queue\Client\Manager\BeanstalkdClient;
use Valkyrja\Queue\Client\Manager\Contract\ClientContract;
use Valkyrja\Queue\Client\Manager\DatabaseClient;
use Valkyrja\Queue\Client\Manager\DeferredClient;
use Valkyrja\Queue\Client\Manager\InMemoryClient;
use Valkyrja\Queue\Client\Manager\PubSubClient;
use Valkyrja\Queue\Client\Manager\RedisClient;
use Valkyrja\Queue\Client\Manager\SqsClient;
use Valkyrja\Queue\Client\Manager\SyncClient;
use Valkyrja\Queue\Client\Provider\QueueClientServiceProvider;
use Valkyrja\Queue\Client\Throwable\Exception\QueueClientConfigNotFoundException;
use Valkyrja\Queue\Message\Job\Factory\JobFactory;
use Valkyrja\Tests\Fixtures\Application\Entry\InternalQueueFixture;
use Valkyrja\Tests\Fixtures\Cache\Data\CacheConfigFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\Data\QueueClientConfigFixture;
use Valkyrja\Tests\Fixtures\Queue\Client\DatabaseManagerFixture;
use Valkyrja\Tests\Fixtures\Queue\Middleware\ResultLogMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Queue\Routing\Provider\QueueRoutingProviderFixture;

use function file_put_contents;
use function getenv;
use function json_encode;
use function putenv;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class ServiceProviderTest extends ServiceProviderTestCase
{
    /** @inheritDoc */
    protected static string $provider = QueueClientServiceProvider::class;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        ResultLogMiddlewareFixture::reset();
    }

    #[Override]
    protected function tearDown(): void
    {
        ResultLogMiddlewareFixture::reset();

        parent::tearDown();
    }

    public function testExpectedPublishers(): void
    {
        $publishers = new QueueClientServiceProvider()->publishers();

        self::assertArrayHasKey(QueueClientConfigContract::class, $publishers);
        self::assertArrayHasKey(QueueSyncClientConfigContract::class, $publishers);
        self::assertArrayHasKey(QueueDeferredClientConfigContract::class, $publishers);
        self::assertArrayHasKey(QueueRedisClientConfigContract::class, $publishers);
        self::assertArrayHasKey(QueueAmqpClientConfigContract::class, $publishers);
        self::assertArrayHasKey(ClientContract::class, $publishers);
        self::assertArrayHasKey(SyncClient::class, $publishers);
        self::assertArrayHasKey(DeferredClient::class, $publishers);
        self::assertArrayHasKey(InMemoryClient::class, $publishers);
        self::assertArrayHasKey(RedisClient::class, $publishers);
        self::assertArrayHasKey(AmqpClient::class, $publishers);
        self::assertArrayHasKey(QueueSqsClientConfigContract::class, $publishers);
        self::assertArrayHasKey(SqsClient::class, $publishers);
        self::assertArrayHasKey(QueueBeanstalkdClientConfigContract::class, $publishers);
        self::assertArrayHasKey(BeanstalkdClient::class, $publishers);
        self::assertArrayHasKey(QueueDatabaseClientConfigContract::class, $publishers);
        self::assertArrayHasKey(DatabaseClient::class, $publishers);
        self::assertArrayHasKey(QueuePubSubClientConfigContract::class, $publishers);
        self::assertArrayHasKey(PubSubClient::class, $publishers);
    }

    public function testPublishConfig(): void
    {
        $this->publish(QueueClientConfigContract::class);

        self::assertSame(
            RedisClient::class,
            $this->container->getSingleton(QueueClientConfigContract::class)->defaultQueueClient
        );
    }

    public function testPublishConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueClientConfigContract::class);

        self::assertSame(
            SyncClient::class,
            $this->container->getSingleton(QueueClientConfigContract::class)->defaultQueueClient
        );
    }

    public function testPublishSyncConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueSyncClientConfigContract::class);

        self::assertSame(
            InternalQueueFixture::class,
            $this->container->getSingleton(QueueSyncClientConfigContract::class)->syncEntry
        );
    }

    public function testPublishSyncConfigWithoutApplicationConfigThrows(): void
    {
        $this->expectException(QueueClientConfigNotFoundException::class);
        $this->expectExceptionMessage(QueueSyncClientConfigContract::class);

        $this->publish(QueueSyncClientConfigContract::class);
    }

    public function testPublishDeferredConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueDeferredClientConfigContract::class);

        self::assertSame(
            InternalQueueFixture::class,
            $this->container->getSingleton(QueueDeferredClientConfigContract::class)->deferredEntry
        );
    }

    public function testPublishDeferredConfigWithoutApplicationConfigThrows(): void
    {
        $this->expectException(QueueClientConfigNotFoundException::class);
        $this->expectExceptionMessage(QueueDeferredClientConfigContract::class);

        $this->publish(QueueDeferredClientConfigContract::class);
    }

    public function testPublishRedisConfig(): void
    {
        $this->publish(QueueRedisClientConfigContract::class);

        $config = $this->container->getSingleton(QueueRedisClientConfigContract::class);

        self::assertSame('127.0.0.1', $config->queueRedisClientHost);
        self::assertSame(6379, $config->queueRedisClientPort);
        self::assertSame('', $config->queueRedisClientPrefix);
        self::assertSame('queues:default', $config->queueRedisClientQueue);
    }

    public function testPublishRedisConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueRedisClientConfigContract::class);

        $config = $this->container->getSingleton(QueueRedisClientConfigContract::class);

        self::assertSame('redis.test', $config->queueRedisClientHost);
        self::assertSame(6380, $config->queueRedisClientPort);
        self::assertSame('queues:test', $config->queueRedisClientQueue);
    }

    public function testPublishRedisConfigFallsBackToTheCacheRedis(): void
    {
        // The fixture implements the cache redis contract and no queue one, so
        // the queue takes the redis the application already named
        $this->container->setSingleton(ConfigContract::class, new CacheConfigFixture());

        $this->publish(QueueRedisClientConfigContract::class);

        $config = $this->container->getSingleton(QueueRedisClientConfigContract::class);

        self::assertSame('redis.test', $config->queueRedisClientHost);
        self::assertSame(6380, $config->queueRedisClientPort);
        self::assertSame('redis:', $config->queueRedisClientPrefix);
        self::assertSame('queues:default', $config->queueRedisClientQueue);
    }

    public function testPublishAmqpConfig(): void
    {
        $this->publish(QueueAmqpClientConfigContract::class);

        $config = $this->container->getSingleton(QueueAmqpClientConfigContract::class);

        self::assertSame('127.0.0.1', $config->queueAmqpClientHost);
        self::assertSame(5672, $config->queueAmqpClientPort);
        self::assertSame('queues.default', $config->queueAmqpClientQueue);
    }

    public function testPublishAmqpConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueAmqpClientConfigContract::class);

        $config = $this->container->getSingleton(QueueAmqpClientConfigContract::class);

        self::assertSame('amqp.test', $config->queueAmqpClientHost);
        self::assertSame(5673, $config->queueAmqpClientPort);
        self::assertSame('queues.test', $config->queueAmqpClientQueue);
    }

    /**
     * @throws Exception
     */
    public function testPublishClient(): void
    {
        $redis = new RedisClient(redis: self::createStub(ClientInterface::class));

        $this->container->setSingleton(QueueClientConfigContract::class, new QueueClientConfig());
        $this->container->setSingleton(RedisClient::class, $redis);

        $this->publish(ClientContract::class);

        self::assertSame($redis, $this->container->getSingleton(ClientContract::class));
    }

    public function testPublishClientWithConfiguredDefault(): void
    {
        $inMemory = new InMemoryClient();

        $this->container->setSingleton(
            QueueClientConfigContract::class,
            new QueueClientConfig(defaultQueueClient: InMemoryClient::class)
        );
        $this->container->setSingleton(InMemoryClient::class, $inMemory);

        $this->publish(ClientContract::class);

        self::assertSame($inMemory, $this->container->getSingleton(ClientContract::class));
    }

    public function testPublishSyncClient(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());
        $this->container->setSingleton(QueueSyncClientConfigContract::class, new QueueClientConfigFixture());

        $this->publish(SyncClient::class);

        $client = $this->container->getSingleton(SyncClient::class);
        $client->push(new JobFactory()->create(QueueRoutingProviderFixture::ALWAYS_ACK));

        self::assertSame('host php/' . ApplicationInfo::VERSION, $client->getPushed()[0]->getProducer());
        self::assertCount(1, ResultLogMiddlewareFixture::getLog());
    }

    public function testPublishDeferredClient(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());
        $this->container->setSingleton(QueueDeferredClientConfigContract::class, new QueueClientConfigFixture());

        $this->publish(DeferredClient::class);

        $client = $this->container->getSingleton(DeferredClient::class);
        $client->push(new JobFactory()->create(QueueRoutingProviderFixture::ALWAYS_ACK));
        $client->drain();

        self::assertSame('host php/' . ApplicationInfo::VERSION, $client->getPushed()[0]->getProducer());
        self::assertCount(1, ResultLogMiddlewareFixture::getLog());
    }

    public function testPublishInMemoryClient(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(InMemoryClient::class);

        $client = $this->container->getSingleton(InMemoryClient::class);
        $client->push(new JobFactory()->create(QueueRoutingProviderFixture::ALWAYS_ACK));

        self::assertSame('host php/' . ApplicationInfo::VERSION, $client->getPushed()[0]->getProducer());
    }

    public function testPublishRedisClient(): void
    {
        $this->container->setSingleton(QueueRedisClientConfigContract::class, new QueueRedisClientConfig());

        $this->publish(RedisClient::class);

        self::assertInstanceOf(RedisClient::class, $this->container->getSingleton(RedisClient::class));
    }

    public function testPublishAmqpClientDoesNotConnect(): void
    {
        $this->container->setSingleton(QueueAmqpClientConfigContract::class, new QueueAmqpClientConfig());

        // Nothing listens on the default port, so an eager connection would throw here
        $this->publish(AmqpClient::class);

        self::assertInstanceOf(AmqpClient::class, $this->container->getSingleton(AmqpClient::class));
    }

    public function testPublishSqsConfig(): void
    {
        $this->publish(QueueSqsClientConfigContract::class);

        $config = $this->container->getSingleton(QueueSqsClientConfigContract::class);

        self::assertSame('us-east-1', $config->queueSqsClientRegion);
        self::assertSame('https://sqs.us-east-1.amazonaws.com/000000000000/default', $config->queueSqsClientQueueUrl);
    }

    public function testPublishSqsConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueSqsClientConfigContract::class);

        $config = $this->container->getSingleton(QueueSqsClientConfigContract::class);

        self::assertSame('eu-west-1', $config->queueSqsClientRegion);
        self::assertSame('http://sqs.test/000000000000/test', $config->queueSqsClientQueueUrl);
    }

    public function testPublishSqsClient(): void
    {
        $this->container->setSingleton(QueueSqsClientConfigContract::class, new QueueSqsClientConfig());

        $this->publish(SqsClient::class);

        self::assertInstanceOf(SqsClient::class, $this->container->getSingleton(SqsClient::class));
    }

    public function testPublishSqsClientWithEveryOption(): void
    {
        $this->container->setSingleton(QueueSqsClientConfigContract::class, new QueueClientConfigFixture());

        $this->publish(SqsClient::class);

        self::assertInstanceOf(SqsClient::class, $this->container->getSingleton(SqsClient::class));
    }

    public function testPublishBeanstalkdConfig(): void
    {
        $this->publish(QueueBeanstalkdClientConfigContract::class);

        $config = $this->container->getSingleton(QueueBeanstalkdClientConfigContract::class);

        self::assertSame('127.0.0.1', $config->queueBeanstalkdClientHost);
        self::assertSame(60, $config->queueBeanstalkdClientTimeToRelease);
    }

    public function testPublishBeanstalkdConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueBeanstalkdClientConfigContract::class);

        $config = $this->container->getSingleton(QueueBeanstalkdClientConfigContract::class);

        self::assertSame('beanstalkd.test', $config->queueBeanstalkdClientHost);
        self::assertSame(90, $config->queueBeanstalkdClientTimeToRelease);
    }

    public function testPublishBeanstalkdClientDoesNotConnect(): void
    {
        $this->container->setSingleton(QueueBeanstalkdClientConfigContract::class, new QueueBeanstalkdClientConfig());

        // Nothing listens on the default port, so an eager connection would throw here
        $this->publish(BeanstalkdClient::class);

        self::assertInstanceOf(BeanstalkdClient::class, $this->container->getSingleton(BeanstalkdClient::class));
    }

    public function testPublishDatabaseConfig(): void
    {
        $this->publish(QueueDatabaseClientConfigContract::class);

        $config = $this->container->getSingleton(QueueDatabaseClientConfigContract::class);

        self::assertSame('default', $config->queueDatabaseClientQueue);
        self::assertSame('queue_jobs', $config->queueDatabaseClientTable);
    }

    public function testPublishDatabaseConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueueDatabaseClientConfigContract::class);

        $config = $this->container->getSingleton(QueueDatabaseClientConfigContract::class);

        self::assertSame('jobs', $config->queueDatabaseClientQueue);
        self::assertSame('jobs_test', $config->queueDatabaseClientTable);
    }

    /**
     * @throws Exception
     */
    public function testPublishDatabaseClient(): void
    {
        $manager = new DatabaseManagerFixture();

        $this->container->setSingleton(
            QueueDatabaseClientConfigContract::class,
            new QueueDatabaseClientConfig(
                queueDatabaseClientQueue: 'configured-queue',
                queueDatabaseClientTable: 'configured_table',
            )
        );
        $this->container->setSingleton(ManagerContract::class, $manager);

        $this->publish(DatabaseClient::class);

        $client = $this->container->getSingleton(DatabaseClient::class);

        self::assertInstanceOf(DatabaseClient::class, $client);

        // The config values are only observable through what the client
        // writes, so a provider that ignored them would pass an instanceof
        $client->push(new JobFactory()->create('x'));

        $insert = $manager->getStatements('INSERT')[0];

        self::assertStringContainsString('configured_table', $insert->query);
        self::assertSame('configured-queue', $insert->bound['queue']);
    }

    public function testPublishPubSubConfig(): void
    {
        $this->publish(QueuePubSubClientConfigContract::class);

        $config = $this->container->getSingleton(QueuePubSubClientConfigContract::class);

        self::assertSame('valkyrja', $config->queuePubSubClientProjectId);
        self::assertSame('default', $config->queuePubSubClientTopic);
    }

    public function testPublishPubSubConfigWithApplicationConfig(): void
    {
        $this->container->setSingleton(ConfigContract::class, new QueueClientConfigFixture());

        $this->publish(QueuePubSubClientConfigContract::class);

        $config = $this->container->getSingleton(QueuePubSubClientConfigContract::class);

        self::assertSame('valkyrja-tests', $config->queuePubSubClientProjectId);
        self::assertSame('jobs', $config->queuePubSubClientTopic);
    }

    public function testPublishPubSubClient(): void
    {
        $credentials = tempnam(sys_get_temp_dir(), 'valkyrja-gcp');
        $previous    = getenv('GOOGLE_APPLICATION_CREDENTIALS');

        // The SDK looks up credentials as it constructs, so the test names a
        // service account file instead of relying on the machine it runs on
        file_put_contents($credentials, json_encode([
            'type'           => 'service_account',
            'project_id'     => 'valkyrja-tests',
            'client_email'   => 'queue@valkyrja-tests.iam.gserviceaccount.com',
            'client_id'      => '0',
            'private_key_id' => '0',
            'private_key'    => 'not-a-key',
        ]));
        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $credentials);

        try {
            $this->container->setSingleton(
                QueuePubSubClientConfigContract::class,
                new QueuePubSubClientConfig(queuePubSubClientProjectId: 'project-test', queuePubSubClientTopic: 'topic-test')
            );

            $this->publish(PubSubClient::class);

            self::assertInstanceOf(PubSubClient::class, $this->container->getSingleton(PubSubClient::class));

            $topic = new ReflectionProperty(PubSubClient::class, 'topic')->getValue($this->container->getSingleton(PubSubClient::class));

            self::assertInstanceOf(Topic::class, $topic);
            self::assertSame('projects/project-test/topics/topic-test', $topic->name());
        } finally {
            putenv($previous === false ? 'GOOGLE_APPLICATION_CREDENTIALS' : 'GOOGLE_APPLICATION_CREDENTIALS=' . $previous);
            unlink($credentials);
        }
    }

    public function testTheRedisClientUsesItsConfig(): void
    {
        $this->container->setSingleton(
            QueueRedisClientConfigContract::class,
            new QueueRedisClientConfig(
                queueRedisClientHost: 'redis.test',
                queueRedisClientPort: 6380,
                queueRedisClientPrefix: 'app:',
                queueRedisClientQueue: 'jobs',
            )
        );

        $this->publish(RedisClient::class);

        $client = $this->container->getSingleton(RedisClient::class);
        $redis  = new ReflectionProperty(RedisClient::class, 'redis')->getValue($client);

        self::assertInstanceOf(Client::class, $redis);

        $parameters = $redis->getConnection()->getParameters();

        self::assertSame('redis.test', $parameters->host);
        self::assertSame(6380, $parameters->port);
        self::assertSame('app:jobs', new ReflectionProperty(RedisClient::class, 'queue')->getValue($client));
    }

    /**
     * @param class-string $contract
     */
    protected function publish(string $contract): void
    {
        $callback = new QueueClientServiceProvider()->publishers()[$contract];

        $callback($this->container);
    }
}
