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
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\HtmlResponse;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_key_exists;
use function array_map;
use function array_values;
use function strtolower;
use function strval;

final class HtmlResponseTest extends TestCase
{
    use VectorTrait;

    protected const string HTML = '<html lang="en"></html>';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.html-response.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.html-response.create');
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
        $response = new HtmlResponse(
            self::HTML,
            headers: HeaderCollection::fromArray([new Header('Random-Header', 'test')])
        );

        self::assertSame(self::HTML, $response->getBody()->getContents());
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame(StatusCode::OK->asPhrase(), $response->getReasonPhrase());
        self::assertSame('test', $response->getHeaders()->getHeaderLine('Random-Header'));
        self::assertSame('text/html; charset=utf-8', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    public function testCreateDefaults(): void
    {
        $response = HtmlResponse::create();

        self::assertSame('', $response->getBody()->getContents());
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    public function testCreateKeepsTheContentTheStatusAndTheHeaders(): void
    {
        $response = HtmlResponse::create(
            '<p>test</p>',
            StatusCode::CREATED,
            new HeaderCollection(new Header('Random-Header', 'test'))
        );

        self::assertSame('<p>test</p>', $response->getBody()->getContents());
        self::assertSame(StatusCode::CREATED, $response->getStatusCode());
        self::assertSame('test', $response->getHeaders()->getHeaderLine('Random-Header'));
        self::assertSame('text/html; charset=utf-8', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    public function testCannotReplaceContentTypeFromConstruct(): void
    {
        $response = new HtmlResponse(
            self::HTML,
            headers: HeaderCollection::fromArray([new ContentType('text')])
        );

        self::assertSame('text/html; charset=utf-8', $response->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('html', $input)) {
                $args['html'] = $input['html'];
            }

            return self::projectVectorResponse(new HtmlResponse(...$args), 'status', 'reason', 'protocol', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideCreateVectors')]
    public function testCreateVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('content', $input)) {
                $args['content'] = $input['content'];
            }

            return self::projectVectorResponse(HtmlResponse::create(...$args), 'status', 'reason', 'protocol', 'headers', 'body');
        });
    }
}
