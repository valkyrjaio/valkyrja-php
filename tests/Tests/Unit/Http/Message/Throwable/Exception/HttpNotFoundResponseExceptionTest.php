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
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpNotFoundResponseException;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;

final class HttpNotFoundResponseExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.throwable.exception.http-not-found-response-exception.construct');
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

    public function testExtendsHttpResponseException(): void
    {
        self::assertInstanceOf(HttpResponseException::class, new HttpNotFoundResponseException());
    }

    public function testDefaultsToNotFoundStatusCode(): void
    {
        $exception = new HttpNotFoundResponseException();

        self::assertSame(StatusCode::NOT_FOUND, $exception->getStatusCode());
    }

    public function testUsesProvidedStatusCodeAndMessage(): void
    {
        $exception = new HttpNotFoundResponseException(StatusCode::GONE, 'Gone');

        self::assertSame(StatusCode::GONE, $exception->getStatusCode());
        self::assertSame('Gone', $exception->getMessage());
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

            $exception = new HttpNotFoundResponseException(...$args);

            return [
                'status'   => $exception->getStatusCode()->value,
                'message'  => $exception->getMessage(),
                'response' => self::projectVectorExceptionResponse($exception->getResponse()),
            ];
        });
    }
}
