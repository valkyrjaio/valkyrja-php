<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Application\Entry\RoadRunner;

use RuntimeException;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Spiral\RoadRunner\WorkerInterface;
use Valkyrja\Application\Data\HttpConfig;
use Valkyrja\Application\Entry\RoadRunner\RoadRunnerHttp;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\SetCookie;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Tests\Fixtures\Application\Entry\RoadRunner\RoadRunnerHttpFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;

/**
 * Test the RoadRunnerHttp entry point.
 */
final class RoadRunnerHttpTest extends TestCase
{
    protected function setUp(): void
    {
        RoadRunnerHttpFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        RoadRunnerHttpFixture::$app    = $app;
        RoadRunnerHttpFixture::$worker = new HttpWorker(self::createStub(WorkerInterface::class));
    }

    public function testRunHandlesEachRequestUntilNull(): void
    {
        RoadRunnerHttpFixture::$requests = [new Request(), new Request(), null];

        RoadRunnerHttpFixture::run(new HttpConfig());

        self::assertSame(2, RoadRunnerHttpFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(2, RoadRunnerHttpFixture::$getRequestFromRoadRunnerRequestCallCount);
        self::assertSame(3, RoadRunnerHttpFixture::$waitForRequestCallCount);
        self::assertSame(StatusCode::OK->value, RoadRunnerHttpFixture::$sentStatus);
    }

    public function testRunStopsImmediatelyWhenFirstRequestIsNull(): void
    {
        RoadRunnerHttpFixture::$requests = [null];

        RoadRunnerHttpFixture::run(new HttpConfig());

        self::assertSame(0, RoadRunnerHttpFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(1, RoadRunnerHttpFixture::$waitForRequestCallCount);
        self::assertNull(RoadRunnerHttpFixture::$sentStatus);
    }

    public function testGetRequestFromRoadRunnerRequestBuildsServerRequest(): void
    {
        $roadRunnerRequest = new Request(
            uri: 'http://example.com/users?foo=bar&foo=baz',
            headers: ['Cookie' => ['session=abc; theme=dark', 'session=def']],
            cookies: ['session' => 'abc'],
            query: ['foo' => 'bar'],
            body: 'payload',
        );

        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest($roadRunnerRequest);

        self::assertInstanceOf(ServerRequestContract::class, $request);
        self::assertSame('payload', (string) $request->getBody());
        // The query comes from the request uri, and the cookies from each raw Cookie header line.
        self::assertSame('foo=bar&foo=baz', $request->getUri()->getQuery());
        self::assertSame(['foo' => ['bar', 'baz']], $request->getQueryParams()->getAll());
        self::assertSame(['session' => ['abc', 'def'], 'theme' => ['dark']], $request->getCookieParams()->getAll());
    }

    public function testGetRequestFromRoadRunnerRequestReadsAParsedFormFromTheParsedBody(): void
    {
        // RoadRunner sends the form it parsed as JSON in the body, and marks the request as parsed.
        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest(
            new Request(
                uri: 'http://example.com/users',
                method: 'POST',
                headers: ['Content-Type' => ['application/x-www-form-urlencoded']],
                body: '{"title":"Hello","filter":{"tag":"a"}}',
                parsed: true,
            )
        );

        self::assertSame(['title' => ['Hello'], 'filter[tag]' => ['a']], $request->getParsedBody()->getAll());
    }

    public function testGetRequestFromRoadRunnerRequestReadsARawFormFromTheBody(): void
    {
        // With http.raw_body on, RoadRunner sends the raw form and does not mark the request as parsed.
        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest(
            new Request(
                uri: 'http://example.com/users',
                method: 'POST',
                headers: ['Content-Type' => ['application/x-www-form-urlencoded']],
                body: 'id=42&id=43',
            )
        );

        self::assertSame(['id' => ['42', '43']], $request->getParsedBody()->getAll());
    }

    public function testGetRequestFromRoadRunnerRequestWithNoCookieHeaderHasNoCookies(): void
    {
        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest(
            new Request(uri: 'http://example.com/users', headers: ['X-Custom' => ['val']], cookies: ['stale' => 'value'])
        );

        self::assertSame([], $request->getCookieParams()->getAll());
        self::assertFalse($request->getHeaders()->has('Cookie'));
        self::assertSame([], $request->getQueryParams()->getAll());
    }

    public function testRespondToWorkerWritesStatusHeadersAndBody(): void
    {
        $response = new TextResponse('RR body', StatusCode::ACCEPTED);

        RoadRunnerHttpFixture::respondToWorker(RoadRunnerHttpFixture::$worker, $response);

        self::assertSame(StatusCode::ACCEPTED->value, RoadRunnerHttpFixture::$sentStatus);
        self::assertSame('RR body', RoadRunnerHttpFixture::$sentBody);
        self::assertArrayHasKey('Content-Type', RoadRunnerHttpFixture::$sentHeaders);
        self::assertSame(
            [$response->getHeaders()->getHeaderLine('Content-Type')],
            RoadRunnerHttpFixture::$sentHeaders['Content-Type']
        );
    }

    public function testARequestThatIsNotValidGetsA400AndTheLoopGoesOn(): void
    {
        RoadRunnerHttpFixture::$requests         = [new Request(), new Request(), null];
        RoadRunnerHttpFixture::$requestThrowable = new HttpUriInvalidPortException('Invalid port');

        RoadRunnerHttpFixture::run(new HttpConfig());

        self::assertSame(2, RoadRunnerHttpFixture::$getRequestFromRoadRunnerRequestCallCount);
        self::assertSame(0, RoadRunnerHttpFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, RoadRunnerHttpFixture::$sentStatus);
        self::assertSame([], RoadRunnerHttpFixture::$sentHeaders);
        self::assertSame('', RoadRunnerHttpFixture::$sentBody);
    }

    public function testAnErrorThatIsNotAboutTheRequestLeavesTheLoop(): void
    {
        RoadRunnerHttpFixture::$requests         = [new Request()];
        RoadRunnerHttpFixture::$requestThrowable = $throwable = new RuntimeException('Failure');

        $this->expectExceptionObject($throwable);

        RoadRunnerHttpFixture::run(new HttpConfig());
    }

    public function testGetRequestFromRoadRunnerRequestReadsTheUploads(): void
    {
        $upload = ['name' => 'a.txt', 'error' => 0, 'tmpName' => '/tmp/upload', 'size' => 8, 'mime' => 'text/plain'];

        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest(
            new Request(uploads: ['one' => $upload, 'many' => [$upload, ['name' => 'b.txt'] + $upload]], body: '[]', parsed: true)
        );

        $files = $request->getUploadedFiles();
        $file  = $files->get('one');

        self::assertSame('a.txt', $file->getClientFilename());
        self::assertSame('text/plain', $file->getClientMediaType());
        self::assertSame(8, $file->getSize());
        self::assertSame(UploadError::OK, $file->getError());
        self::assertSame(['one', 'many[]'], array_keys($files->getAll()));
        self::assertSame('b.txt', $files->getValues('many[]')[1]->getClientFilename());
    }

    public function testGetRequestFromRoadRunnerRequestReadsAFailedUpload(): void
    {
        $upload  = ['name' => 'a.exe', 'error' => 8, 'tmpName' => '', 'size' => 0, 'mime' => ''];
        $request = RoadRunnerHttp::getRequestFromRoadRunnerRequest(new Request(uploads: ['one' => $upload], body: '[]', parsed: true));

        self::assertSame(UploadError::EXTENSION, $request->getUploadedFiles()->get('one')->getError());
    }

    public function testRespondToWorkerSendsTheWholeBodyAfterAWrite(): void
    {
        $body = new Stream();
        $body->write('test');

        RoadRunnerHttpFixture::respondToWorker(RoadRunnerHttpFixture::$worker, new Response($body));

        self::assertSame('test', RoadRunnerHttpFixture::$sentBody);
    }

    public function testRespondToWorkerSendsTheRestOfABodyThatCannotSeek(): void
    {
        $body = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $body->read(1);

        RoadRunnerHttpFixture::respondToWorker(RoadRunnerHttpFixture::$worker, new Response($body));

        self::assertSame('est', RoadRunnerHttpFixture::$sentBody);
    }

    public function testRespondToWorkerSendsEachCookieOnALineOfItsOwn(): void
    {
        $headers = new HeaderCollection(
            new Header('Vary', 'Accept', 'Origin'),
            new SetCookie(new Cookie('a', '1'), new Cookie('b', '2')),
            new Header('X-Last', 'last'),
        );

        RoadRunnerHttpFixture::respondToWorker(RoadRunnerHttpFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(
            [
                'Vary'       => ['Accept, Origin'],
                'Set-Cookie' => [
                    'a=1; path=/; httponly; samesite=lax',
                    'b=2; path=/; httponly; samesite=lax',
                ],
                'X-Last'     => ['last'],
            ],
            RoadRunnerHttpFixture::$sentHeaders
        );
    }

    public function testASetCookieHeaderInAnotherCaseIsSplitToo(): void
    {
        $headers = new HeaderCollection(new Header('set-cookie', 'a=1', 'b=2'));

        RoadRunnerHttpFixture::respondToWorker(RoadRunnerHttpFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(['set-cookie' => ['a=1', 'b=2']], RoadRunnerHttpFixture::$sentHeaders);
    }
}
