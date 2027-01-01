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
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\Contract\HeaderCollectionContract;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\ContentType;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Support\Time\Time;
use Valkyrja\Tests\Fixtures\Http\Message\Response\ResponseSendRecorderFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;
use function file_put_contents;
use function http_response_code;
use function ob_get_clean;
use function ob_start;
use function strtolower;
use function strval;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class ResponseTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCreateVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.create');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.send-headers');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideSendHttpLineVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.send-http-line');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithBodyVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.with-body');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithCookieVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.with-cookie');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithProtocolVersionVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.with-protocol-version');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithReasonPhraseVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.with-reason-phrase');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithStatusCodeVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.with-status-code');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideWithoutCookieVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.response.response.without-cookie');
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

    /**
     * Build a stream that holds the given content.
     */
    private static function vectorStream(string $content): Stream
    {
        $stream = new Stream();
        $stream->write($content);
        $stream->rewind();

        return $stream;
    }

    public function testCreate(): void
    {
        $response  = Response::create();
        $response2 = Response::create('test', StatusCode::CREATED, HeaderCollection::fromArray([new ContentType('text/html')]));

        self::assertEmpty($response->getBody()->getContents());
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertEmpty($response->getHeaders()->getAll());

        self::assertSame('test', $response2->getBody()->getContents());
        self::assertSame(StatusCode::CREATED, $response2->getStatusCode());

        self::assertSame('text/html', $response2->getHeaders()->getHeaderLine(HeaderName::CONTENT_TYPE));
    }

    public function testGetStatusCode(): void
    {
        $response  = Response::create();
        $response2 = Response::create('test', StatusCode::CREATED, HeaderCollection::fromArray([new ContentType('text/html')]));

        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame(StatusCode::CREATED, $response2->getStatusCode());
    }

    public function testWithStatus(): void
    {
        $response  = Response::create();
        $response2 = $response->withStatusCode(StatusCode::CREATED);

        self::assertNotSame($response, $response2);
        self::assertSame(StatusCode::OK, $response->getStatusCode());
        self::assertSame(StatusCode::CREATED, $response2->getStatusCode());
    }

    public function testGetReasonPhrase(): void
    {
        $response  = Response::create();
        $response2 = $response->withStatusCode(StatusCode::CREATED);
        $response3 = $response2->withReasonPhrase('pie');

        self::assertNotSame($response, $response2);
        self::assertNotSame($response2, $response3);
        self::assertSame(StatusCode::OK->asPhrase(), $response->getReasonPhrase());
        self::assertSame(StatusCode::CREATED->asPhrase(), $response2->getReasonPhrase());
        self::assertSame('pie', $response3->getReasonPhrase());
    }

    public function testWithCookie(): void
    {
        $cookie = new Cookie(name: 'foo', value: 'bar');

        $response  = Response::create();
        $response2 = $response->withCookie($cookie);

        self::assertNotSame($response, $response2);
        self::assertSame('foo=bar; path=/; httponly; samesite=lax', $response2->getHeaders()->getHeaderLine(HeaderName::SET_COOKIE));
    }

    public function testWithoutCookie(): void
    {
        Time::freeze(1734553175);

        $cookie        = new Cookie(name: 'foo', value: 'bar');
        $deletedCookie = $cookie->delete();

        $response  = Response::create();
        $response2 = $response->withoutCookie($cookie);

        self::assertNotSame($response, $response2);
        self::assertSame((string) $deletedCookie, $response2->getHeaders()->getHeaderLine(HeaderName::SET_COOKIE));

        Time::unfreeze();
    }

    public function testSendHttpLine(): void
    {
        $response = new ResponseSendRecorderFixture(new Stream(), StatusCode::CREATED, HeaderCollection::fromArray([new ContentType('text/html')]));
        $response = $response->withStatusCode(StatusCode::CREATED)->withReasonPhrase('Created Phrase');

        $response->sendHttpLine();

        self::assertSame(['HTTP/1.1 201 Created Phrase', true], $response->sentHeaders);
        self::assertSame(201, $response->responseCode);
    }

    public function testSendHeaders(): void
    {
        $response = new ResponseSendRecorderFixture(new Stream(), StatusCode::OK, HeaderCollection::fromArray([new ContentType('text/html')]));

        $response->sendHeaders();

        self::assertSame(['Content-Type: text/html', false], $response->sentHeaders);
    }

    public function testSendHeadersSendsEachCookieOnALineOfItsOwn(): void
    {
        $response = new ResponseSendRecorderFixture(new Stream(), StatusCode::OK, HeaderCollection::fromArray([new Header('Vary', 'Accept', 'Origin')]))
            ->withCookie(new Cookie('a', '1'))
            ->withCookie(new Cookie('b', '2'));
        $response = $response->withHeaders($response->getHeaders()->withAddedHeaders(new ContentType('text/html')));

        $response->sendHeaders();

        self::assertSame(
            [
                'Vary: Accept, Origin',
                false,
                'Set-Cookie: a=1; path=/; httponly; samesite=lax',
                false,
                'Set-Cookie: b=2; path=/; httponly; samesite=lax',
                false,
                'Content-Type: text/html',
                false,
            ],
            $response->sentHeaders
        );
    }

    public function testSendHeadersSplitsASetCookieHeaderInAnyCase(): void
    {
        $response = new ResponseSendRecorderFixture(new Stream(), StatusCode::OK, HeaderCollection::fromArray([new Header('set-cookie', 'a=1', 'b=2')]));

        $response->sendHeaders();

        self::assertSame(['set-cookie: a=1', false, 'set-cookie: b=2', false], $response->sentHeaders);
    }

    public function testASubclassCanOverrideTheSendOfOneHeader(): void
    {
        $response                = new ResponseSendRecorderFixture(new Stream(), StatusCode::OK, HeaderCollection::fromArray([new Header('X-First', '1'), new Header('X-Second', '2')]));
        $response->skippedHeader = 'X-First';

        $response->sendHeaders();

        self::assertSame(['X-Second: 2', false], $response->sentHeaders);
    }

    public function testSendBody(): void
    {
        $stream = new Stream();
        $stream->write('test');
        $stream->rewind();

        $response = new ResponseSendRecorderFixture($stream, StatusCode::OK, HeaderCollection::fromArray([new ContentType('text/html')]));

        self::assertSame('test', $stream->getContents());

        ob_start();
        $response->sendBody();
        $contents = ob_get_clean();

        self::assertSame('test', $contents);
        self::assertSame('test', $stream->getContents());
        self::assertTrue($response->obFlushCalled);
        self::assertTrue($response->flushCalled);
    }

    public function testSendBodyOfAStreamThatCannotSeek(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'valkyrja');
        file_put_contents($file, 'test');

        $stream = new UnseekableStreamExceptionFixture($file, Mode::READ);
        $stream->read(1);

        $response = new ResponseSendRecorderFixture()->withBody($stream);

        ob_start();

        try {
            $response->sendBody();
        } finally {
            $contents = ob_get_clean();
            unlink($file);
        }

        self::assertSame('est', $contents);
        self::assertTrue($response->flushCalled);
    }

    public function testSendBodyWithoutObFlush(): void
    {
        $stream = new Stream();
        $stream->write('test');
        $stream->rewind();

        $response          = new ResponseSendRecorderFixture($stream, StatusCode::OK, HeaderCollection::fromArray([new ContentType('text/html')]));
        $response->obLevel = 0;

        self::assertSame('test', $stream->getContents());

        ob_start();
        $response->sendBody();
        $contents = ob_get_clean();

        self::assertSame('test', $contents);
        self::assertSame('test', $stream->getContents());
        self::assertFalse($response->obFlushCalled);
        self::assertTrue($response->flushCalled);
    }

    public function testSend(): void
    {
        $stream = new Stream();
        $stream->write('test');
        $stream->rewind();

        $response = new ResponseSendRecorderFixture($stream, StatusCode::CREATED, HeaderCollection::fromArray([new ContentType('text/html')]));

        self::assertSame('test', $stream->getContents());

        ob_start();
        $response->send();
        $contents = ob_get_clean();

        self::assertSame('test', $contents);
        self::assertSame('test', $stream->getContents());
        self::assertSame([
            'HTTP/1.1 201 Created',
            true,
            'Content-Type: text/html',
            false,
        ], $response->sentHeaders);
        self::assertTrue($response->obFlushCalled);
        self::assertTrue($response->flushCalled);
    }

    public function testSendExecutesNativeIoSeams(): void
    {
        $stream = new Stream();
        $stream->write('test');
        $stream->rewind();

        $response = new Response($stream, StatusCode::OK, HeaderCollection::fromArray([new ContentType('text/html')]));

        // Exercises the real header()/ob_get_level()/ob_flush()/flush() seam
        // bodies. header() is a no-op under the CLI SAPI; the nested output
        // buffers capture and discard the flushed body so no stray output leaks.
        ob_start();
        ob_start();
        $result = $response->send();
        ob_get_clean();
        ob_get_clean();

        self::assertSame($response, $result);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $args = self::vectorResponseArgs($input);

            if (array_key_exists('body', $input)) {
                $args['body'] = self::vectorStream($input['body']);
            }

            return self::projectVectorResponse(new Response(...$args), 'status', 'reason', 'protocol', 'headers', 'body');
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

            return self::projectVectorResponse(Response::create(...$args), 'status', 'reason', 'protocol', 'headers', 'body');
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendHeadersVectors')]
    public function testSendHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new ResponseSendRecorderFixture(...self::vectorResponseArgs($input));

            foreach ($input['cookies'] ?? [] as $cookie) {
                $response = $response->withCookie(new Cookie($cookie['name'], $cookie['value']));
            }

            $response->sendHeaders();

            return array_values(array_filter($response->sentHeaders, is_string(...)));
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideSendHttpLineVectors')]
    public function testSendHttpLineVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): string {
            $response = new ResponseSendRecorderFixture(...self::vectorResponseArgs($input));

            if (array_key_exists('protocol', $input)) {
                $response = $response->withProtocolVersion(ProtocolVersion::from($input['protocol']));
            }

            if (array_key_exists('reason', $input)) {
                $response = $response->withReasonPhrase($input['reason']);
            }

            $response->sendHttpLine();

            return (string) $response->sentHeaders[0];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithBodyVectors')]
    public function testWithBodyVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): string => new Response(self::vectorStream($input['body']))
            ->withBody(self::vectorStream($input['newBody']))
            ->getBody()
            ->__toString());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithCookieVectors')]
    public function testWithCookieVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new Response();

            foreach ($input['cookies'] as $cookie) {
                $response = $response->withCookie(new Cookie($cookie['name'], $cookie['value']));
            }

            return self::projectVectorHeaders($response->getHeaders());
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithProtocolVersionVectors')]
    public function testWithProtocolVersionVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): string => new Response()
            ->withProtocolVersion(ProtocolVersion::from($input['protocol']))
            ->getProtocolVersion()
            ->value);
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithReasonPhraseVectors')]
    public function testWithReasonPhraseVectors(array $case): void
    {
        self::assertVector($case, static fn (array $input): array => self::projectVectorResponse(
            new Response(...self::vectorResponseArgs($input))->withReasonPhrase($input['reason']),
            'status',
            'reason'
        ));
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithStatusCodeVectors')]
    public function testWithStatusCodeVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            $response = new Response(...self::vectorResponseArgs($input));

            if (array_key_exists('reason', $input)) {
                $response = $response->withReasonPhrase($input['reason']);
            }

            return self::projectVectorResponse(
                $response->withStatusCode(StatusCode::from($input['newStatus'])),
                'status',
                'reason'
            );
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideWithoutCookieVectors')]
    public function testWithoutCookieVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): array {
            Time::freeze($input['now']);

            try {
                $cookie = new Cookie($input['cookie']['name'], $input['cookie']['value']);

                return self::projectVectorHeaders(new Response()->withoutCookie($cookie)->getHeaders());
            } finally {
                Time::unfreeze();
            }
        });
    }

    #[RunInSeparateProcess]
    public function testSendHeadersKeepsTheStatusCode(): void
    {
        $response = new Response(statusCode: StatusCode::CREATED, headers: HeaderCollection::fromArray([new ContentType('text/html')]));

        $response->sendHttpLine();

        self::assertSame(StatusCode::CREATED->value, http_response_code());

        $response->sendHeaders();

        self::assertSame(StatusCode::CREATED->value, http_response_code());
    }

    public function testSendBodyMovesTheContentOutOfTheInnerOutputBuffer(): void
    {
        ob_start();
        ob_start();

        new TextResponse('test')->sendBody();

        $inner = ob_get_clean();
        $outer = ob_get_clean();

        self::assertSame('', $inner);
        self::assertSame('test', $outer);
    }
}
