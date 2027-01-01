<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Request\Psr;

use Valkyrja\Application\Directory\Directory;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\Psr\UploadedFile as PsrUploadedFile;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Param\ServerParamCollection;
use Valkyrja\Http\Message\Request\Psr\ServerRequest as PsrServerRequest;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function file_put_contents;
use function unlink;

final class ServerRequestTest extends TestCase
{
    public function testServerParam(): void
    {
        $server     = ['test' => 'value'];
        $request    = new ServerRequest(server: ServerParamCollection::fromArray($server));
        $psrRequest = new PsrServerRequest($request);

        self::assertSame($request->getServerParams()->getAll(), $psrRequest->getServerParams());
        self::assertSame($server, $request->getServerParams()->getAll());
        self::assertSame($server, $psrRequest->getServerParams());
    }

    public function testCookies(): void
    {
        $cookies    = ['test' => 'value'];
        $request    = new ServerRequest(cookies: CookieParamCollection::fromArray($cookies));
        $psrRequest = new PsrServerRequest($request);

        $cookies2 = ['test2' => 'value2'];

        $psrRequest2 = $psrRequest->withCookieParams($cookies2);

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertSame(['test' => ['value']], $request->getCookieParams()->getAll());
        self::assertSame($cookies, $psrRequest->getCookieParams());
        self::assertSame($cookies2, $psrRequest2->getCookieParams());
    }

    public function testQuery(): void
    {
        $query      = ['test' => 'value'];
        $request    = new ServerRequest(query: QueryParamCollection::fromArray($query));
        $psrRequest = new PsrServerRequest($request);

        $query2 = ['test2' => 'value2'];

        $psrRequest2 = $psrRequest->withQueryParams($query2);

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertSame(['test' => ['value']], $request->getQueryParams()->getAll());
        self::assertSame($query, $psrRequest->getQueryParams());
        self::assertSame($query2, $psrRequest2->getQueryParams());
    }

    public function testUploadedFiles(): void
    {
        $file = Directory::storagePath('/serverRequestTest-testUploadedFiles.txt');
        file_put_contents($file, 'test');

        $uploadedFiles = [
            new UploadedFile(file: $file),
            new UploadedFile(file: $file),
        ];
        $request       = new ServerRequest()->withUploadedFiles(UploadedFileCollection::fromArray($uploadedFiles));
        $psrRequest    = new PsrServerRequest($request);

        $uploadedFiles2 = [
            new PsrUploadedFile(new UploadedFile(file: $file)),
            new PsrUploadedFile(new UploadedFile(file: $file)),
        ];

        $psrRequest2 = $psrRequest->withUploadedFiles($uploadedFiles2);

        unlink($file);

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertCount(2, $psrRequest->getUploadedFiles());
        self::assertCount(2, $psrRequest2->getUploadedFiles());
    }

    public function testParsedBody(): void
    {
        $parsedBody = ['test' => 'value'];
        $request    = new ServerRequest(parsedBody: ParsedBodyParamCollection::fromArray($parsedBody));
        $psrRequest = new PsrServerRequest($request);

        $parsedBody2 = ['test2' => 'value2'];

        $psrRequest2 = $psrRequest->withParsedBody($parsedBody2);

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertSame(['test' => ['value']], $request->getParsedBody()->getAll());
        self::assertSame($parsedBody, $psrRequest->getParsedBody());
        self::assertSame($parsedBody2, $psrRequest2->getParsedBody());
    }

    /**
     * A null parsed body is normalized to an empty collection rather than cast, which is
     * how PSR-7 signals the body has no parsed representation.
     */
    public function testParsedBodyWithNull(): void
    {
        $request    = new ServerRequest(parsedBody: ParsedBodyParamCollection::fromArray(['test' => 'value']));
        $psrRequest = new PsrServerRequest($request);

        $psrRequest2 = $psrRequest->withParsedBody(null);

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertSame(['test' => 'value'], $psrRequest->getParsedBody());
        self::assertSame([], $psrRequest2->getParsedBody());
    }

    public function testAttributes(): void
    {
        $attributes = ['test' => 'value'];
        $request    = new ServerRequest()->withAttributes(AttributeParamCollection::fromArray($attributes));
        $psrRequest = new PsrServerRequest($request);

        $attributes2 = ['test2' => 'value2'];

        $psrRequest2 = $psrRequest->withAttribute('test2', 'value2');
        $psrRequest3 = $psrRequest2->withoutAttribute('test');

        self::assertNotSame($psrRequest, $psrRequest2);
        self::assertNotSame($psrRequest2, $psrRequest3);
        self::assertSame($request->getAttributes()->getAll(), $psrRequest->getAttributes());
        self::assertSame($attributes, $psrRequest->getAttributes());
        self::assertSame($attributes + $attributes2, $psrRequest2->getAttributes());
        self::assertSame($attributes2, $psrRequest3->getAttributes());

        self::assertSame('value', $psrRequest->getAttribute('test'));

        self::assertSame('value', $psrRequest2->getAttribute('test'));
        self::assertSame('value2', $psrRequest2->getAttribute('test2'));

        self::assertNull($psrRequest3->getAttribute('test'));
        self::assertSame('value2', $psrRequest3->getAttribute('test2'));
    }

    public function testGetAttributeReturnsTheDefaultForAMissingName(): void
    {
        self::assertSame('default', new PsrServerRequest(new ServerRequest())->getAttribute('missing', 'default'));
    }
}
