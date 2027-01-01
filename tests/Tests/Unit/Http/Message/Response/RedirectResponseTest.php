<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Response;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Location;
use Valkyrja\Http\Message\Header\Referer;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\RedirectResponse;
use Valkyrja\Http\Message\Response\Throwable\Exception\HttpRequestInvalidRedirectStatusCodeException;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Http\Message\Uri\Uri;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;
use function array_map;
use function array_values;
use function strtolower;
use function strval;

final class RedirectResponseTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<int, array{0: StatusCode}>
     */
    public static function validStatusCodesProvider(): array
    {
        $codes = [];

        foreach (StatusCode::cases() as $value) {
            if ($value->isRedirect()) {
                $codes[] = [$value];
            }
        }

        return $codes;
    }

    /**
     * @return array<int, array{0: StatusCode}>
     */
    public static function invalidStatusCodesProvider(): array
    {
        $codes = [];

        foreach (StatusCode::cases() as $value) {
            if (! $value->isRedirect()) {
                $codes[] = [$value];
            }
        }

        return $codes;
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.redirect-response.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateFromUriVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.redirect-response.create-from-uri');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithUriVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.redirect-response.with-uri');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSecureVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.redirect-response.secure');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideBackVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.redirect-response.back');
    }

    /**
     * Map the vector uri, status and headers inputs to named arguments.
     *
     * @param array<string, mixed> $input The vector input
     *
     * @return array<string, mixed>
     */
    private static function vectorRedirectArgs(array $input): array
    {
        $args = self::vectorResponseArgs($input);

        if (array_key_exists('uri', $input)) {
            $args['uri'] = UriFactory::fromString($input['uri']);
        }

        return $args;
    }

    /**
     * Project a header collection to a map of the lower-case header name to the list of values.
     *
     * @return array<string, list<string>>
     */
    private static function projectVectorHeaders(HeaderCollectionContract $headers): array
    {
        $projected = [];

        foreach ($headers->getAll() as $header) {
            $projected[strtolower($header->getName())] = array_values(array_map(strval(...), $header->getValues()));
        }

        return $projected;
    }

    /**
     * Build a header collection from a vector list of headers.
     *
     * @param list<array{name: string, values: list<string>}> $headers The headers
     */
    private static function vectorHeaderCollection(array $headers): HeaderCollection
    {
        return new HeaderCollection(
            ...array_map(
                static fn (array $header): Header => new Header($header['name'], ...$header['values']),
                $headers
            )
        );
    }

    /**
     * Project a response to the named vector fields.
     *
     * @return array<string, mixed>
     */
    private static function projectVectorResponse(ResponseContract $response, string ...$fields): array
    {
        $projected = [];

        foreach ($fields as $field) {
            $projected[$field] = match ($field) {
                'status'   => $response->getStatusCode()->value,
                'reason'   => $response->getReasonPhrase(),
                'protocol' => $response->getProtocolVersion()->value,
                'headers'  => self::projectVectorHeaders($response->getHeaders()),
                'body'     => $response->getBody()->__toString(),
                'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
            };
        }

        return $projected;
    }

    /**
     * Map the vector status and headers inputs to named arguments.
     *
     * @param array<string, mixed> $input The vector input
     *
     * @return array<string, mixed>
     */
    private static function vectorResponseArgs(array $input): array
    {
        $args = [];

        if (array_key_exists('status', $input)) {
            $args['statusCode'] = StatusCode::from($input['status']);
        }

        if (array_key_exists('headers', $input)) {
            $args['headers'] = self::vectorHeaderCollection($input['headers']);
        }

        return $args;
    }

    public function testConstruct(): void
    {
        $response = new RedirectResponse(
            new Uri(path: '/'),
            headers: HeaderCollection::fromArray([
                new Header('Random-Header', 'test'),
            ])
        );

        self::assertSame(StatusCode::FOUND, $response->getStatusCode());
        self::assertSame(StatusCode::FOUND->asPhrase(), $response->getReasonPhrase());
        self::assertSame('test', $response->getHeaders()->getHeaderLine('Random-Header'));
        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testCannotReplaceLocationHeaderFromConstruct(): void
    {
        $response = new RedirectResponse(
            new Uri(path: '/'),
            headers: HeaderCollection::fromArray([
                new ContentType('text'),
                new Location('uri.com'),
            ])
        );

        self::assertSame('text', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testGetUri(): void
    {
        $response = new RedirectResponse(
            $uri = new Uri(path: '/')
        );

        self::assertSame($uri, $response->getUri());
    }

    public function testWithUri(): void
    {
        $response  = new RedirectResponse(
            $uri = new Uri(path: '/')
        );
        $response2 = $response->withUri(
            $uri2 = new Uri(path: '/')
        );

        self::assertNotSame($response, $response2);
        self::assertNotSame($uri, $uri2);
        self::assertSame($uri, $response->getUri());
        self::assertSame($uri2, $response2->getUri());
        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
        self::assertSame('/', $response2->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testSecure(): void
    {
        $response  = new RedirectResponse(
            $uri = new Uri(path: '/')
        );
        $response2 = $response->secure(
            '/new-path',
            new ServerRequest(uri: new Uri(host: $host = 'www.example.com')),
        );

        self::assertNotSame($response, $response2);
        self::assertSame($uri, $response->getUri());
        self::assertNotSame($uri, $response2->getUri());
        self::assertSame($host, $response2->getUri()->getHost());
        self::assertSame('https://www.example.com/new-path', (string) $response2->getUri());
        self::assertSame('https://www.example.com/new-path', $response2->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testSecureKeepsThePortOfTheRequest(): void
    {
        $request  = new ServerRequest(uri: UriFactory::fromString('http://example.com:8080/a'));
        $response = new RedirectResponse()->secure('/x', $request);

        self::assertSame('example.com', $response->getUri()->getHost());
        self::assertSame(8080, $response->getUri()->getPort());
        self::assertSame('https://example.com:8080/x', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testBack(): void
    {
        $response  = new RedirectResponse(
            $uri = new Uri(path: '/')
        );
        $response2 = $response->back(
            new ServerRequest(headers: HeaderCollection::fromArray([new Referer($path = '/path')])),
        );
        $response3 = $response->back(
            new ServerRequest(),
        );
        $response4 = $response->back(
            new ServerRequest(headers: HeaderCollection::fromArray([new Referer('//www.external-uri.com/path')])),
        );
        $response5 = $response->back(
            new ServerRequest(
                uri: new Uri(host: 'www.example.com'),
                headers: HeaderCollection::fromArray([new Referer($url = '//www.example.com/path')])
            ),
        );

        self::assertNotSame($response, $response2);
        self::assertNotSame($response, $response3);
        self::assertSame($uri, $response->getUri());
        self::assertNotSame($uri, $response2->getUri());
        self::assertNotSame($uri, $response3->getUri());

        self::assertSame($path, (string) $response2->getUri());
        self::assertSame($path, $response2->getHeaders()->getHeaderLine(HeaderName::LOCATION));

        self::assertSame('/', (string) $response3->getUri());
        self::assertSame('/', $response3->getHeaders()->getHeaderLine(HeaderName::LOCATION));

        self::assertSame('/', (string) $response4->getUri());
        self::assertSame('/', $response4->getHeaders()->getHeaderLine(HeaderName::LOCATION));

        self::assertSame($url, (string) $response5->getUri());
        self::assertSame($url, $response5->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    #[TestWith(['https://0/example.com'])]
    #[TestWith(['https:/example.com'])]
    #[TestWith(['//'])]
    #[TestWith(['httpx://example.com/'])]
    #[TestWith(['https://example.com:99999/'])]
    public function testBackGoesToTheRootForAnExternalOrInvalidReferer(string $referer): void
    {
        $response = new RedirectResponse(new Uri(path: '/'))->back(
            new ServerRequest(headers: HeaderCollection::fromArray([new Referer($referer)])),
        );

        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    #[DataProvider('invalidStatusCodesProvider')]
    public function testExceptionForNonRedirectStatusCode(StatusCode $code): void
    {
        $this->expectException(HttpRequestInvalidRedirectStatusCodeException::class);

        new RedirectResponse(
            new Uri(path: '/'),
            $code
        );
    }

    #[DataProvider('validStatusCodesProvider')]
    public function testValidRedirectStatusCode(StatusCode $code): void
    {
        $response = new RedirectResponse(
            new Uri(path: '/'),
            $code
        );

        self::assertSame($code, $response->getStatusCode());
    }

    public function testEmptyUriDefaultsToSlash(): void
    {
        // Create a Uri that converts to an empty string
        $emptyUri = new Uri();

        // Verify the Uri is indeed empty when cast to string
        self::assertSame('', (string) $emptyUri);

        $response = new RedirectResponse($emptyUri);

        // The Location header should default to '/' when the URI is empty
        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    public function testCreateFromUriFactory(): void
    {
        $response = RedirectResponse::createFromUri();

        self::assertSame(StatusCode::FOUND, $response->getStatusCode());
        self::assertSame('/', $response->getHeaders()->getHeaderLine(HeaderName::LOCATION));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new RedirectResponse(...self::vectorRedirectArgs($input));

            return [
                ...self::projectVectorResponse($response, 'status', 'reason', 'location', 'body'),
                'uri' => $response->getUri()->__toString(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateFromUriVectors')]
    public function testCreateFromUriVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = RedirectResponse::createFromUri(...self::vectorRedirectArgs($input));

            return [
                ...self::projectVectorResponse($response, 'status', 'reason', 'location', 'body'),
                'uri' => $response->getUri()->__toString(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithUriVectors')]
    public function testWithUriVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new RedirectResponse(...self::vectorRedirectArgs($input))
                ->withUri(UriFactory::fromString($input['newUri']));

            return [
                'uri'      => $response->getUri()->__toString(),
                'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSecureVectors')]
    public function testSecureVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $request  = new ServerRequest(uri: UriFactory::fromString($input['requestUri']));
            $response = new RedirectResponse()->secure($input['path'], $request);

            return [
                'uri'      => $response->getUri()->__toString(),
                'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideBackVectors')]
    public function testBackVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $headers = array_key_exists('referer', $input)
                ? new HeaderCollection(new Header(HeaderName::REFERER, $input['referer']))
                : new HeaderCollection();

            $request  = new ServerRequest(uri: UriFactory::fromString($input['requestUri']), headers: $headers);
            $response = new RedirectResponse()->back($request);

            return [
                'uri'      => $response->getUri()->__toString(),
                'location' => $response->getHeaders()->getHeaderLine(HeaderName::LOCATION),
            ];
        });
    }
}
