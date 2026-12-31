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

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Client\Manager\NullClient;
use Valkyrja\Http\Message\Enum\RequestMethod;
use Valkyrja\Http\Message\Request\Request;
use Valkyrja\Http\Message\Response\EmptyResponse;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the NullClient service.
 */
final class NullClientTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.client.manager.null-client.send-request');
    }

    public function testSendRequest(): void
    {
        $client  = new NullClient();
        $request = new Request();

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
            $response = new NullClient()->sendRequest(new Request(UriFactory::fromString($input['uri']), RequestMethod::from($input['method'])));

            return ['status' => $response->getStatusCode()->value];
        });
    }
}
