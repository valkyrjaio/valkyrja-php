<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Application\Entry\RoadRunner;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spiral\RoadRunner\Http\HttpWorker;
use Spiral\RoadRunner\Http\Request;
use Spiral\RoadRunner\WorkerInterface;
use Throwable;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Application\Kernel\Contract\ApplicationContract;
use Valkyrja\Container\Data\ContainerData;
use Valkyrja\Container\Manager\Contract\ContainerContract;
use Valkyrja\Http\Application\Data\HttpConfig;
use Valkyrja\Http\Application\Entry\RoadRunner\RoadRunnerApp;
use Valkyrja\Http\Message\Enum\StatusCode;
use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\SetCookie;
use Valkyrja\Http\Message\Header\Value\Cookie;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Http\Message\Response\Contract\ResponseContract;
use Valkyrja\Http\Message\Response\Response;
use Valkyrja\Http\Message\Response\TextResponse;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Http\Message\Uri\Throwable\Exception\HttpUriInvalidPortException;
use Valkyrja\Http\Routing\Collection\Contract\RouteCollectionContract;
use Valkyrja\Http\Routing\Data\Route;
use Valkyrja\Http\Server\Collection\Contract\ResponseCookieCollectionContract;
use Valkyrja\Http\Server\Handler\Contract\RequestHandlerContract;
use Valkyrja\Tests\Fixtures\Http\Application\Entry\RoadRunner\RoadRunnerAppFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ClosureMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\ResponseSentMiddlewareFixture;
use Valkyrja\Tests\Fixtures\Http\Middleware\SendingResponseMiddlewareChangedFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_keys;
use function preg_match_all;

/**
 * Test the RoadRunnerApp entry point.
 */
final class RoadRunnerAppTest extends TestCase
{
    /**
     * @return array<string, array{bool}>
     */
    public static function provideSendingStages(): array
    {
        return [
            'a stage that passes' => [false],
            'a stage that fails'  => [true],
        ];
    }

    protected function setUp(): void
    {
        RoadRunnerAppFixture::reset();

        $container = self::createStub(ContainerContract::class);
        $container->method('getData')->willReturn(new ContainerData());

        $app = self::createStub(ApplicationContract::class);
        $app->method('getContainer')->willReturn($container);

        RoadRunnerAppFixture::$app    = $app;
        RoadRunnerAppFixture::$worker = new HttpWorker(self::createStub(WorkerInterface::class));
    }

    public function testRunHandlesEachRequestUntilNull(): void
    {
        RoadRunnerAppFixture::$requests = [new Request(), new Request(), null];

        RoadRunnerAppFixture::run(new HttpConfig());

        self::assertSame(2, RoadRunnerAppFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(2, RoadRunnerAppFixture::$getRequestFromRoadRunnerRequestCallCount);
        self::assertSame(3, RoadRunnerAppFixture::$waitForRequestCallCount);
        self::assertSame(StatusCode::OK->value, RoadRunnerAppFixture::$sentStatus);
    }

    public function testRunStopsImmediatelyWhenFirstRequestIsNull(): void
    {
        RoadRunnerAppFixture::$requests = [null];

        RoadRunnerAppFixture::run(new HttpConfig());

        self::assertSame(0, RoadRunnerAppFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(1, RoadRunnerAppFixture::$waitForRequestCallCount);
        self::assertNull(RoadRunnerAppFixture::$sentStatus);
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

        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest($roadRunnerRequest);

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
        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(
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
        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(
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
        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(
            new Request(uri: 'http://example.com/users', headers: ['X-Custom' => ['val']], cookies: ['stale' => 'value'])
        );

        self::assertSame([], $request->getCookieParams()->getAll());
        self::assertFalse($request->getHeaders()->has('Cookie'));
        self::assertSame([], $request->getQueryParams()->getAll());
    }

    public function testGetRequestFromRoadRunnerRequestReadsTheUploads(): void
    {
        $upload = ['name' => 'a.txt', 'error' => 0, 'tmpName' => '/tmp/upload', 'size' => 8, 'mime' => 'text/plain'];

        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(
            new Request(
                uploads: ['one' => $upload, 'many' => [$upload, ['name' => 'b.txt'] + $upload], 'last' => $upload],
                body: '[]',
                parsed: true
            )
        );

        $files = $request->getUploadedFiles();
        $file  = $files->get('one');

        self::assertSame('a.txt', $file->getClientFilename());
        self::assertSame('text/plain', $file->getClientMediaType());
        self::assertSame(8, $file->getSize());
        self::assertSame(UploadError::OK, $file->getError());
        self::assertSame(['one', 'many[]', 'last'], array_keys($files->getAll()));
        self::assertSame('b.txt', $files->getValues('many[]')[1]->getClientFilename());
    }

    public function testGetRequestFromRoadRunnerRequestReadsAFailedUpload(): void
    {
        $upload  = ['name' => 'a.exe', 'error' => 8, 'tmpName' => '', 'size' => 0, 'mime' => ''];
        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(new Request(uploads: ['one' => $upload], body: '[]', parsed: true));

        self::assertSame(UploadError::EXTENSION, $request->getUploadedFiles()->get('one')->getError());
    }

    public function testRespondToWorkerWritesStatusHeadersAndBody(): void
    {
        $response = new TextResponse('RR body', StatusCode::ACCEPTED);

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, $response);

        self::assertSame(StatusCode::ACCEPTED->value, RoadRunnerAppFixture::$sentStatus);
        self::assertSame('RR body', RoadRunnerAppFixture::$sentBody);
        self::assertArrayHasKey('Content-Type', RoadRunnerAppFixture::$sentHeaders);
        self::assertSame(
            [$response->getHeaders()->getHeaderLine('Content-Type')],
            RoadRunnerAppFixture::$sentHeaders['Content-Type']
        );
    }

    public function testRespondToWorkerSendsEachCookieOnALineOfItsOwn(): void
    {
        $headers = new HeaderCollection(
            new Header('Vary', 'Accept', 'Origin'),
            new SetCookie(new Cookie('a', '1'), new Cookie('b', '2')),
            new Header('X-Last', 'last'),
        );

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(
            [
                'Vary'       => ['Accept, Origin'],
                'Set-Cookie' => [
                    'a=1; path=/; httponly; samesite=lax',
                    'b=2; path=/; httponly; samesite=lax',
                ],
                'X-Last'     => ['last'],
            ],
            RoadRunnerAppFixture::$sentHeaders
        );
    }

    public function testASetCookieHeaderInAnotherCaseIsSplitToo(): void
    {
        $headers = new HeaderCollection(new Header('set-cookie', 'a=1', 'b=2'));

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(['set-cookie' => ['a=1', 'b=2']], RoadRunnerAppFixture::$sentHeaders);
    }

    public function testOnlyACookieHeaderIsSplit(): void
    {
        $headers = new HeaderCollection(
            new Header('Cache-Control', 'no-store', 'private', 'max-age=0'),
            new Header('Last-Modified', 'Fri, 01 Jan 2027 00:00:00 GMT'),
            new Header('X-Empty'),
            new Header('Set-Cookie'),
        );

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(
            [
                'Cache-Control' => ['no-store, private, max-age=0'],
                'Last-Modified' => ['Fri, 01 Jan 2027 00:00:00 GMT'],
                'X-Empty'       => [''],
            ],
            RoadRunnerAppFixture::$sentHeaders
        );
    }

    public function testASubclassCanOverrideTheStepOfOneHeader(): void
    {
        RoadRunnerAppFixture::$skippedHeader = 'X-First';

        $headers = new HeaderCollection(new Header('X-First', '1'), new Header('X-Second', '2'));

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new TextResponse('body')->withHeaders($headers));

        self::assertSame(['X-Second' => ['2']], RoadRunnerAppFixture::$sentHeaders);
    }

    /**
     * @throws Throwable
     */
    public function testEachResponseHoldsTheCookiesThatItsRequestCollected(): void
    {
        $app       = RoadRunnerApp::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $container = $app->getContainer();
        $visitor   = 0;

        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container) use (&$visitor): ResponseContract {
                $visitor++;
                $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('visitor', "$visitor"));

                return new Response();
            },
        ));

        $data = $container->getData();

        foreach (['1', '2'] as $expected) {
            $response = RoadRunnerApp::handleRoadRunnerRequest($app, $data, new ServerRequest());

            self::assertSame(1, preg_match_all('/visitor=(\d)/', $response->getHeaders()->getHeaderLine('Set-Cookie'), $matches));
            self::assertSame([$expected], $matches[1]);
        }

        self::assertFalse($container->isSingleton(ResponseCookieCollectionContract::class));
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideSendingStages')]
    public function testTheLastStageGetsTheCollectedCookies(bool $fails): void
    {
        $app       = RoadRunnerApp::bootstrap(new HttpConfig(
            dir: Directory::$basePath,
            sendingResponseMiddleware: [ClosureMiddlewareFixture::class],
            responseSentMiddleware: [ClosureMiddlewareFixture::class],
        ));
        $container = $app->getContainer();
        $last      = null;
        $failure   = new RuntimeException('The stage failed');

        $container->setSingleton(ClosureMiddlewareFixture::class, new ClosureMiddlewareFixture(
            received: static fn (): null => null,
            sending: static fn (): null => $fails ? throw $failure : null,
            sent: static function (ResponseContract $response) use (&$last): void {
                $last = $response;
            },
        ));
        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container): ResponseContract {
                $container->getSingleton(ResponseCookieCollectionContract::class)->add(new Cookie('visitor', '1'));

                return new Response();
            },
        ));

        $caught = null;

        try {
            RoadRunnerApp::handleRoadRunnerRequest($app, $container->getData(), new ServerRequest());
        } catch (RuntimeException $exception) {
            $caught = $exception;
        }

        self::assertSame($fails ? $failure : null, $caught);
        self::assertInstanceOf(ResponseContract::class, $last);
        self::assertSame(1, preg_match_all('/visitor=1/', $last->getHeaders()->getHeaderLine('Set-Cookie')));
    }

    /**
     * @throws Throwable
     */
    public function testAHandlerWithoutACookieCollectionKeepsItsResponse(): void
    {
        $response = new Response();
        $handler  = self::createStub(RequestHandlerContract::class);
        $handler->method('handle')->willReturn($response);

        $app       = RoadRunnerApp::bootstrap(new HttpConfig(dir: Directory::$basePath));
        $container = $app->getContainer();
        $container->setSingleton(RequestHandlerContract::class, $handler);

        self::assertSame($response, RoadRunnerApp::handleRoadRunnerRequest($app, $container->getData(), new ServerRequest()));
    }

    /**
     * @throws Throwable
     */
    public function testHandleRoadRunnerRequestGivesEachRequestItsOwnContainer(): void
    {
        $app = RoadRunnerApp::bootstrap(new HttpConfig(
            dir: Directory::$basePath,
            sendingResponseMiddleware: [SendingResponseMiddlewareChangedFixture::class],
            responseSentMiddleware: [ResponseSentMiddlewareFixture::class],
        ));
        $container = $app->getContainer();
        $container->bind(SendingResponseMiddlewareChangedFixture::class, static fn (): SendingResponseMiddlewareChangedFixture => new SendingResponseMiddlewareChangedFixture());
        $container->bind(ResponseSentMiddlewareFixture::class, static fn (): ResponseSentMiddlewareFixture => new ResponseSentMiddlewareFixture());
        ResponseSentMiddlewareFixture::resetCounter();

        $children = [];
        $container->getSingleton(RouteCollectionContract::class)->add(new Route(
            path: '/',
            name: 'home',
            handler: static function (ContainerContract $container) use (&$children): ResponseContract {
                $children[] = $container;

                return new Response();
            },
        ));

        $data = $container->getData();

        RoadRunnerApp::handleRoadRunnerRequest($app, $data, new ServerRequest());
        $response = RoadRunnerApp::handleRoadRunnerRequest($app, $data, new ServerRequest());

        self::assertCount(2, $children);
        self::assertNotSame($children[0], $children[1]);

        $child = $children[1];

        self::assertNotSame($container, $child);
        self::assertSame($child, $child->getSingleton(ContainerContract::class));
        self::assertNotSame($app, $child->getSingleton(ApplicationContract::class));
        // The SendingResponse stage replaced the response of the route
        self::assertSame($response, $child->getSingleton(ResponseContract::class));
        self::assertSame(2, ResponseSentMiddlewareFixture::getAndResetCounter());
    }

    public function testTheBodyOfARequestReadsFromTheStart(): void
    {
        $request = RoadRunnerApp::getRequestFromRoadRunnerRequest(new Request(uri: 'http://example.com/', body: 'payload'));

        self::assertSame('payload', $request->getBody()->getContents());
    }

    public function testRespondToWorkerSendsTheWholeBodyAndEachHeader(): void
    {
        $response = new TextResponse('RR body', headers: new HeaderCollection(new Header('X-First', '1'), new Header('X-Second', '2')));

        // Middleware can read the body before the send
        $response->getBody()->getContents();

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, $response);

        self::assertSame('RR body', RoadRunnerAppFixture::$sentBody);
        self::assertSame(['1'], RoadRunnerAppFixture::$sentHeaders['X-First'] ?? null);
        self::assertSame(['2'], RoadRunnerAppFixture::$sentHeaders['X-Second'] ?? null);
    }

    public function testARequestThatIsNotValidGetsA400AndTheLoopGoesOn(): void
    {
        RoadRunnerAppFixture::$requests         = [new Request(), new Request(), null];
        RoadRunnerAppFixture::$requestThrowable = new HttpUriInvalidPortException('Invalid port');

        RoadRunnerAppFixture::run(new HttpConfig());

        self::assertSame(2, RoadRunnerAppFixture::$getRequestFromRoadRunnerRequestCallCount);
        self::assertSame(0, RoadRunnerAppFixture::$handleRoadRunnerRequestCallCount);
        self::assertSame(StatusCode::BAD_REQUEST->value, RoadRunnerAppFixture::$sentStatus);
        self::assertSame([], RoadRunnerAppFixture::$sentHeaders);
        self::assertSame('', RoadRunnerAppFixture::$sentBody);
    }

    public function testAnErrorThatIsNotAboutTheRequestLeavesTheLoop(): void
    {
        RoadRunnerAppFixture::$requests         = [new Request()];
        RoadRunnerAppFixture::$requestThrowable = $throwable = new RuntimeException('Failure');

        $this->expectExceptionObject($throwable);

        RoadRunnerAppFixture::run(new HttpConfig());
    }

    public function testRespondToWorkerSendsTheWholeBodyAfterAWrite(): void
    {
        $body = new Stream();
        $body->write('test');

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new Response($body));

        self::assertSame('test', RoadRunnerAppFixture::$sentBody);
    }

    public function testRespondToWorkerSendsTheRestOfABodyThatCannotSeek(): void
    {
        $body = new UnseekableStreamExceptionFixture('data:,test', Mode::READ);
        $body->read(1);

        RoadRunnerAppFixture::respondToWorker(RoadRunnerAppFixture::$worker, new Response($body));

        self::assertSame('est', RoadRunnerAppFixture::$sentBody);
    }
}
