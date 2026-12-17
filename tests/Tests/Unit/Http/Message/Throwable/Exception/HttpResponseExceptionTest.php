<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Throwable\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;

final class HttpResponseExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.throwable.exception.http-response-exception.construct');
    }

    /**
     * Project the response of an exception to its status and location.
     *
     * @return array{status: int, location: string}|null
     */
    private static function projectVectorExceptionResponse(ResponseContract|null $response): array|null
    {
        if ($response === null) {
            return null;
        }

        return [
            'status'   => $response->getStatusCode()->value,
            'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
        ];
    }

    /**
     * Map the vector status and response inputs to named arguments.
     *
     * @param array<string, mixed> $input The vector input
     *
     * @return array<string, mixed>
     */
    private static function vectorExceptionArgs(array $input): array
    {
        $args = [];

        if (array_key_exists('status', $input)) {
            $args['statusCode'] = StatusCode::from($input['status']);
        }

        if (array_key_exists('response', $input)) {
            $args['response'] = new Response(statusCode: StatusCode::from($input['response']['status']));
        }

        return $args;
    }

    public function testDefaultsToInternalServerErrorWithEmptyHeadersAndNoResponse(): void
    {
        $exception = new HttpResponseException();

        self::assertSame(StatusCode::INTERNAL_SERVER_ERROR, $exception->getStatusCode());
        self::assertInstanceOf(HeaderCollection::class, $exception->getHeaders());
        self::assertNull($exception->getResponse());
        self::assertSame('', $exception->getMessage());
    }

    public function testUsesProvidedStatusCodeMessageAndHeaders(): void
    {
        $headers = new HeaderCollection();

        $exception = new HttpResponseException(StatusCode::NOT_FOUND, 'Nope', $headers);

        self::assertSame(StatusCode::NOT_FOUND, $exception->getStatusCode());
        self::assertSame('Nope', $exception->getMessage());
        self::assertSame($headers, $exception->getHeaders());
        self::assertNull($exception->getResponse());
    }

    public function testDerivesStatusCodeFromResponseWhenNoneGiven(): void
    {
        $response = $this->createMock(ResponseContract::class);
        $response->method('getStatusCode')->willReturn(StatusCode::FOUND);
        $response->expects($this->once())
            ->method('withStatusCode')
            ->with(StatusCode::FOUND)
            ->willReturnSelf();

        $exception = new HttpResponseException(response: $response);

        self::assertSame(StatusCode::FOUND, $exception->getStatusCode());
        self::assertSame($response, $exception->getResponse());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorExceptionArgs($input);

            if (array_key_exists('message', $input)) {
                $args['message'] = $input['message'];
            }

            $exception = new HttpResponseException(...$args);

            return [
                'status'   => $exception->getStatusCode()->value,
                'message'  => $exception->getMessage(),
                'response' => self::projectVectorExceptionResponse($exception->getResponse()),
            ];
        });
    }
}
