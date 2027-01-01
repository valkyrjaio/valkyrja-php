<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Client\Manager;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use Valkyrja\Http\Client\Manager\LogClient;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Request\Request;
use Valkyrja\Http\Message\Response\EmptyResponse;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Log\Logger\Contract\LoggerContract;
use Valkyrja\Tests\Fixtures\Http\Client\Manager\InfoCountingLoggerFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the LogClient service.
 */
final class LogClientTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.client.manager.log-client.send-request');
    }

    /**
     * @throws Exception
     * @throws JsonException
     */
    public function testSendRequest(): void
    {
        $logger = $this->createMock(LoggerContract::class);

        $client  = new LogClient($logger);
        $request = new Request();

        $logger->expects($this->once())->method('info');

        $response = $client->sendRequest($request);

        self::assertInstanceOf(EmptyResponse::class, $response);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendRequestVectors')]
    public function testSendRequestVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            /** @var array{method: string, uri: string} $input */
            $logger   = new InfoCountingLoggerFixture();
            $response = new LogClient($logger)->sendRequest(new Request(UriFactory::fromString($input['uri']), RequestMethod::from($input['method'])));

            return [
                'status' => $response->getStatusCode()->value,
                'logged' => $logger->infoCount,
            ];
        });
    }

    public function testSendRequestLogsTheMethodAndTheUri(): void
    {
        $logger = $this->createMock(LoggerContract::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(self::stringStartsWith(LogClient::class . ' request: POST, uri https://example.com/path'));

        new LogClient($logger)->sendRequest(
            new Request(UriFactory::fromString('https://example.com/path'), RequestMethod::POST)
        );
    }
}
