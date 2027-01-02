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

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as PsrResponse;
use PHPUnit\Framework\MockObject\Exception;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Valkyrja\Http\Client\Manager\GuzzleClient;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Factory\PsrHeaderFactory;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\ParsedJsonParamCollection;
use Valkyrja\Http\Message\Request\JsonServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Factory\ResponseFactory;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Factory\UriFactory;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

/**
 * Test the GuzzleClient service.
 */
final class GuzzleClientTest extends TestCase
{
    /**
     * @throws Exception
     * @throws GuzzleException
     */
    public function testSendRequest(): void
    {
        $contents   = 'test';
        $headers    = new HeaderCollection(new Header('header', 'value'));
        $parsedBody = ['param' => 'value'];
        $stringUri  = 'https://example.com/';

        $guzzle       = $this->createMock(Client::class);
        $psr7Response = $this->createMock(ResponseInterface::class);
        $psr7Body     = $this->createMock(StreamInterface::class);

        $responseFactory = new ResponseFactory();

        $body = new Stream();
        $body->write($contents);
        $body->rewind();

        $uri = UriFactory::fromString($stringUri);

        $client  = new GuzzleClient(
            client: $guzzle,
            responseFactory: $responseFactory
        );
        $request = new ServerRequest(
            uri: $uri,
            body: $body,
            headers: $headers,
            cookies: CookieParamCollection::fromArray(['cookie1' => 'value1']),
            parsedBody: ParsedBodyParamCollection::fromArray($parsedBody),
        );

        $psr7Response->expects($this->once())->method('getHeaders')->willReturn(PsrHeaderFactory::toPsr($headers));
        $psr7Response->expects($this->once())->method('getStatusCode')->willReturn(200);
        $psr7Response->expects($this->once())->method('getBody')->willReturn($psr7Body);
        $psr7Body->expects($this->once())->method('getContents')->willReturn($contents);
        $guzzle->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                $stringUri,
                self::logicalAnd(
                    self::arrayHasKey('headers'),
                    self::callback(static fn (array $options): bool => $options['headers']['Cookie'] === 'cookie1=value1'),
                    // The raw body is sent as is, so the parsed body does not replace it.
                    self::callback(static fn (array $options): bool => $options['body'] === 'test'),
                    self::logicalNot(self::arrayHasKey('form_params')),
                )
            )
            ->willReturn($psr7Response);

        $response = $client->sendRequest($request);

        self::assertInstanceOf(Response::class, $response);
        self::assertSame($contents, $response->getBody()->getContents());
        self::assertSame('value', $response->getHeaders()->getHeaderLine('header'));
        self::assertSame(StatusCode::OK, $response->getStatusCode());
    }

    /**
     * A JSON request that carries parsed JSON is sent as JSON, so its parsed body must not
     * also be attached as form params.
     */
    public function testSendJsonRequestWithParsedJsonOmitsFormParams(): void
    {
        $contents  = 'test';
        $stringUri = 'https://example.com/';

        $guzzle       = $this->createMock(Client::class);
        $psr7Response = $this->createMock(ResponseInterface::class);
        $psr7Body     = $this->createMock(StreamInterface::class);

        $body = new Stream();
        $body->write($contents);
        $body->rewind();

        $client  = new GuzzleClient(
            client: $guzzle,
            responseFactory: new ResponseFactory()
        );
        $request = new JsonServerRequest(
            uri: UriFactory::fromString($stringUri),
            body: $body,
            parsedBody: ParsedBodyParamCollection::fromArray(['param' => 'value']),
            parsedJson: ParsedJsonParamCollection::fromArray(['json' => 'value']),
        );

        $psr7Response->expects($this->once())->method('getHeaders')->willReturn([]);
        $psr7Response->expects($this->once())->method('getStatusCode')->willReturn(200);
        $psr7Response->expects($this->once())->method('getBody')->willReturn($psr7Body);
        $psr7Body->expects($this->once())->method('getContents')->willReturn($contents);
        $guzzle->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                $stringUri,
                self::logicalNot(self::arrayHasKey('form_params'))
            )
            ->willReturn($psr7Response);

        $response = $client->sendRequest($request);

        self::assertInstanceOf(Response::class, $response);
        self::assertSame(StatusCode::OK, $response->getStatusCode());
    }

    /**
     * A request with no raw body sends its parsed body as a urlencoded form,
     * with every value of a repeated name.
     */
    public function testSendRequestWithNoBodySendsTheParsedBodyAsAForm(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                parsedBody: new ParsedBodyParamCollection(['id' => ['1', '2'], 'filter[tag]' => ['a b']]),
            ),
            [
                'headers' => ['Host' => 'example.com', 'Content-Type' => 'application/x-www-form-urlencoded'],
                'body'    => 'id=1&id=2&filter%5Btag%5D=a+b',
            ]
        );
    }

    /**
     * A content type the request carries is not replaced.
     */
    public function testSendRequestWithNoBodyKeepsTheContentType(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                headers: new HeaderCollection(new Header('Content-Type', 'application/x-www-form-urlencoded; charset=utf-8')),
                parsedBody: new ParsedBodyParamCollection(['id' => ['1']]),
            ),
            [
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8', 'Host' => 'example.com'],
                'body'    => 'id=1',
            ]
        );
    }

    /**
     * A JSON request with parsed JSON and no raw body sends no form.
     */
    public function testSendJsonRequestWithNoBodyOmitsTheForm(): void
    {
        $this->assertGuzzleOptions(
            new JsonServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                parsedBody: new ParsedBodyParamCollection(['id' => ['1']]),
                parsedJson: ParsedJsonParamCollection::fromArray(['json' => 'value']),
            ),
            ['headers' => ['Host' => 'example.com']]
        );
    }

    /**
     * Each cookie of the request reaches the server, with a value that the server decodes to the same text.
     */
    public function testSendRequestSendsEachCookie(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                cookies: new CookieParamCollection(['first' => ['1', '2'], 'second' => ['x; admin=1']]),
            ),
            ['headers' => ['Host' => 'example.com', 'Cookie' => 'first=1; first=2; second=x%3B%20admin%3D1']]
        );
    }

    /**
     * A server that keeps a plus sign still reads a space as a space, and a plus sign as a plus sign.
     */
    public function testSendRequestWritesASpaceInACookieValueAsPercent20(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                cookies: new CookieParamCollection(['name' => ['Jane Doe', 'a+b']]),
            ),
            ['headers' => ['Host' => 'example.com', 'Cookie' => 'name=Jane%20Doe; name=a%2Bb']]
        );
    }

    /**
     * A cookie name cannot add a second cookie, and a name that a header can hold stays as it is.
     */
    public function testSendRequestEncodesTheNameOfACookie(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                cookies: new CookieParamCollection(['a=1; admin' => ['1'], 'user%5Bid%5D' => ['2']]),
            ),
            ['headers' => ['Host' => 'example.com', 'Cookie' => 'a%3D1%3B%20admin=1; user%5Bid%5D=2']]
        );
    }

    /**
     * A cookie header that the request carries is not replaced.
     */
    public function testSendRequestKeepsTheCookieHeader(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                headers: new HeaderCollection(new Header('Cookie', 'first=1; second=2')),
                cookies: new CookieParamCollection(['first' => ['1']]),
            ),
            ['headers' => ['Cookie' => 'first=1; second=2', 'Host' => 'example.com']]
        );
    }

    /**
     * A client with a base URI takes a request whose URI has no host, so the request has no Host header.
     */
    public function testSendRequestSendsTheCookiesOfARequestWithoutAHeader(): void
    {
        $this->assertGuzzleOptions(
            new ServerRequest(uri: UriFactory::fromString('/path'), cookies: CookieParamCollection::fromArray(['first' => 'one'])),
            ['headers' => ['Cookie' => 'first=one']],
            '/path'
        );
    }

    /**
     * A redirect to another host does not get the cookies.
     */
    public function testSendRequestKeepsTheCookiesFromAnotherHost(): void
    {
        $handler = new MockHandler([
            new PsrResponse(302, ['Location' => 'https://other.example.com/']),
            new PsrResponse(),
        ]);
        $client  = new GuzzleClient(
            client: new Client(['handler' => HandlerStack::create($handler)]),
            responseFactory: new ResponseFactory()
        );

        $client->sendRequest(new ServerRequest(
            uri: UriFactory::fromString('https://example.com/'),
            cookies: CookieParamCollection::fromArray(['first' => 'one']),
        ));

        $request = $handler->getLastRequest();

        self::assertNotNull($request);
        self::assertSame('other.example.com', $request->getUri()->getHost());
        self::assertSame('', $request->getHeaderLine('Cookie'));
    }

    /**
     * PHP reads the string `0` as false, and it is still a body.
     */
    public function testSendRequestSendsABodyOfZero(): void
    {
        $body = new Stream();
        $body->write('0');

        $this->assertGuzzleOptions(
            new ServerRequest(
                uri: UriFactory::fromString('https://example.com/'),
                body: $body,
                parsedBody: new ParsedBodyParamCollection(['id' => ['1']]),
            ),
            [
                'headers' => ['Host' => 'example.com'],
                'body'    => '0',
            ]
        );
    }

    public function testSendRequestSendsTheRestOfABodyThatCannotSeek(): void
    {
        $body = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $body->read(1);

        $this->assertGuzzleOptions(
            new ServerRequest(uri: UriFactory::fromString('https://example.com/'), body: $body),
            [
                'headers' => ['Host' => 'example.com'],
                'body'    => 'est',
            ]
        );
    }

    /**
     * Assert the options the client passes to Guzzle for a request.
     *
     * @param array<string, mixed> $expected The expected options
     */
    private function assertGuzzleOptions(ServerRequest $request, array $expected, string $uri = 'https://example.com/'): void
    {
        $guzzle       = $this->createMock(Client::class);
        $psr7Response = self::createStub(ResponseInterface::class);
        $psr7Body     = self::createStub(StreamInterface::class);

        $psr7Response->method('getHeaders')->willReturn([]);
        $psr7Response->method('getStatusCode')->willReturn(200);
        $psr7Response->method('getBody')->willReturn($psr7Body);
        $psr7Body->method('getContents')->willReturn('');
        $guzzle->expects($this->once())
            ->method('request')
            ->with('GET', $uri, $expected)
            ->willReturn($psr7Response);

        new GuzzleClient(client: $guzzle, responseFactory: new ResponseFactory())->sendRequest($request);
    }
}
