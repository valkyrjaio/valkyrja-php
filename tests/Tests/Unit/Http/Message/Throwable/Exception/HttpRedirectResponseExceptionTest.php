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
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Throwable\Exception\HttpRedirectResponseException;
use Valkyrja\Http\Message\Throwable\Exception\HttpResponseException;
use Valkyrja\Http\Message\Uri\Contract\UriContract;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;

final class HttpRedirectResponseExceptionTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.throwable.exception.http-redirect-response-exception.construct');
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
        self::assertInstanceOf(HttpResponseException::class, new HttpRedirectResponseException());
    }

    public function testDefaultsToFoundStatusCodeAndRootUriAndGeneratedResponse(): void
    {
        $exception = new HttpRedirectResponseException();

        self::assertSame(StatusCode::FOUND, $exception->getStatusCode());
        self::assertInstanceOf(UriContract::class, $exception->getUri());
        self::assertSame('/', $exception->getUri()->getPath());
        self::assertInstanceOf(ResponseContract::class, $exception->getResponse());
        self::assertSame('Redirect', $exception->getMessage());
    }

    public function testUsesProvidedUriStatusCodeHeadersAndResponse(): void
    {
        $uri      = new Uri(path: '/target');
        $headers  = new HeaderCollection();
        $response = $this->createMock(ResponseContract::class);
        $response->expects($this->once())
            ->method('withStatusCode')
            ->with(StatusCode::MOVED_PERMANENTLY)
            ->willReturnSelf();

        $exception = new HttpRedirectResponseException(
            $uri,
            StatusCode::MOVED_PERMANENTLY,
            $headers,
            $response,
        );

        self::assertSame($uri, $exception->getUri());
        self::assertSame(StatusCode::MOVED_PERMANENTLY, $exception->getStatusCode());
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

            if (array_key_exists('uri', $input)) {
                $args['uri'] = UriFactory::fromString($input['uri']);
            }

            $exception = new HttpRedirectResponseException(...$args);

            return [
                'status'   => $exception->getStatusCode()->value,
                'message'  => $exception->getMessage(),
                'uri'      => $exception->getUri()->__toString(),
                'response' => self::projectVectorExceptionResponse($exception->getResponse()),
            ];
        });
    }

    public function testTheResponseHasTheProvidedHeaders(): void
    {
        $exception = new HttpRedirectResponseException(headers: HeaderCollection::fromArray([new Header('Retry-After', '120')]));

        self::assertSame('120', $exception->getHeaders()->getHeaderLine('Retry-After'));
        self::assertSame('120', $exception->getResponse()?->getHeaders()->getHeaderLine('Retry-After'));
    }
}
