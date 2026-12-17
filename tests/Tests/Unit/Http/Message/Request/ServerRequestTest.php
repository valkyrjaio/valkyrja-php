<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Application\Directory\Directory;
use Valkyrja\Http\Message\Constant\HeaderName;
use Valkyrja\Http\Message\File\Collection\UploadedFileCollection;
use Valkyrja\Http\Message\File\UploadedFile;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Param\AttributeParamCollection;
use Valkyrja\Http\Message\Param\CookieParamCollection;
use Valkyrja\Http\Message\Param\ParsedBodyParamCollection;
use Valkyrja\Http\Message\Param\QueryParamCollection;
use Valkyrja\Http\Message\Param\ServerParamCollection;
use Valkyrja\Http\Message\Request\ServerRequest;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_filter;
use function array_map;

use const ARRAY_FILTER_USE_KEY;

final class ServerRequestTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsXmlHttpRequestVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.request.server-request.is-xml-http-request');
    }

    public function testServerParams(): void
    {
        $server = [
            'test'  => 'value',
            'test2' => 'foo',
            'bar'   => [],
            'int'   => 1,
            'float' => 1.0,
        ];
        $request  = new ServerRequest();
        $request2 = new ServerRequest(
            server: ServerParamCollection::fromArray($server)
        );
        $request3 = $request2->withServerParams(
            ServerParamCollection::fromArray([
                'test4' => 'test',
                'test5' => 'value',
            ])
        );
        $request4 = $request2->withServerParams(
            $request2->getServerParams()->withAdded(['test6' => 'null'])
        );
        $request5 = $request2->withServerParams(
            $request2->getServerParams()->withAdded(['test6' => 'value5'])
        );

        self::assertNotSame($request, $request2);
        self::assertNotSame($request2, $request3);
        self::assertNotSame($request2, $request4);
        self::assertNotSame($request2, $request5);

        self::assertEmpty($request->getServerParams()->getAll());
        self::assertNotEmpty($request2->getServerParams()->getAll());
        self::assertNotEmpty($request3->getServerParams()->getAll());
        self::assertNotEmpty($request4->getServerParams()->getAll());
        self::assertNotEmpty($request5->getServerParams()->getAll());

        self::assertTrue($request2->getServerParams()->has('test'));
        self::assertTrue($request2->getServerParams()->has('test2'));
        self::assertTrue($request2->getServerParams()->has('bar'));
        self::assertTrue($request2->getServerParams()->has('int'));
        self::assertTrue($request2->getServerParams()->has('float'));
        self::assertFalse($request2->getServerParams()->has('null'));
        self::assertFalse($request2->getServerParams()->has('nonexistent'));

        self::assertFalse($request3->getServerParams()->has('test'));
        self::assertFalse($request3->getServerParams()->has('test2'));
        self::assertTrue($request3->getServerParams()->has('test4'));
        self::assertTrue($request3->getServerParams()->has('test5'));

        self::assertTrue($request4->getServerParams()->has('test'));
        self::assertTrue($request4->getServerParams()->has('test2'));
        self::assertFalse($request4->getServerParams()->has('test4'));
        self::assertFalse($request4->getServerParams()->has('test5'));
        self::assertTrue($request4->getServerParams()->has('test6'));

        self::assertTrue($request5->getServerParams()->has('test'));
        self::assertTrue($request5->getServerParams()->has('test2'));
        self::assertFalse($request5->getServerParams()->has('test4'));
        self::assertFalse($request5->getServerParams()->has('test5'));
        self::assertTrue($request5->getServerParams()->has('test6'));

        self::assertSame('value', $request2->getServerParams()->get('test'));
        self::assertSame('foo', $request2->getServerParams()->get('test2'));
        self::assertInstanceOf(ServerParamCollection::class, $request2->getServerParams()->get('bar'));
        self::assertSame(1, $request2->getServerParams()->get('int'));
        self::assertSame(1.0, $request2->getServerParams()->get('float'));
        self::assertFalse($request2->getServerParams()->has('null'));

        self::assertSame('test', $request3->getServerParams()->get('test4'));
        self::assertSame('value', $request3->getServerParams()->get('test5'));

        self::assertSame('value', $request4->getServerParams()->get('test'));
        self::assertSame('foo', $request4->getServerParams()->get('test2'));
        self::assertSame('null', $request4->getServerParams()->get('test6'));

        self::assertSame('value', $request5->getServerParams()->get('test'));
        self::assertSame('foo', $request5->getServerParams()->get('test2'));
        self::assertSame('value5', $request5->getServerParams()->get('test6'));
    }

    public function testCookies(): void
    {
        $request  = new ServerRequest();
        $request2 = new ServerRequest(
            cookies: CookieParamCollection::fromArray(['test' => 'value', 'ids' => ['1', '2'], 2 => 'number'])
        );
        $request3 = $request2->withCookieParams(new CookieParamCollection(['param' => ['test']]));
        $request4 = $request2->withCookieParams($request2->getCookieParams()->withAdded(['test' => ['more'], 'param' => ['new']]));

        self::assertNotSame($request, $request2);
        self::assertNotSame($request2, $request3);
        self::assertNotSame($request2, $request4);

        self::assertSame([], $request->getCookieParams()->getAll());
        self::assertSame(
            ['test' => ['value'], 'ids[]' => ['1', '2'], 2 => ['number']],
            $request2->getCookieParams()->getAll()
        );
        self::assertSame(['ids[]' => ['1', '2']], $request2->getCookieParams()->getOnly('ids[]', 'missing'));
        self::assertSame(['test' => ['value'], 2 => ['number']], $request2->getCookieParams()->getAllExcept('ids[]'));

        self::assertSame('value', $request2->getCookieParams()->get('test'));
        self::assertSame('number', $request2->getCookieParams()->get(2));
        self::assertSame(['1', '2'], $request2->getCookieParams()->getValues('ids[]'));
        self::assertFalse($request2->getCookieParams()->has('ids'));
        self::assertNull($request2->getCookieParams()->get('missing'));

        self::assertSame(['param' => ['test']], $request3->getCookieParams()->getAll());

        self::assertSame(['value', 'more'], $request4->getCookieParams()->getValues('test'));
        self::assertSame(['new'], $request4->getCookieParams()->getValues('param'));
        self::assertSame(['value'], $request2->getCookieParams()->getValues('test'));
    }

    public function testQuery(): void
    {
        $request  = new ServerRequest();
        $request2 = new ServerRequest(
            query: QueryParamCollection::fromArray(['test' => 'value', 'ids' => ['1', '2'], 2 => 'number'])
        );
        $request3 = $request2->withQueryParams(new QueryParamCollection(['param' => ['test']]));
        $request4 = $request2->withQueryParams($request2->getQueryParams()->withAdded(['test' => ['more'], 'param' => ['new']]));

        self::assertNotSame($request, $request2);
        self::assertNotSame($request2, $request3);
        self::assertNotSame($request2, $request4);

        self::assertSame([], $request->getQueryParams()->getAll());
        self::assertSame(
            ['test' => ['value'], 'ids[]' => ['1', '2'], 2 => ['number']],
            $request2->getQueryParams()->getAll()
        );
        self::assertSame(['ids[]' => ['1', '2']], $request2->getQueryParams()->getOnly('ids[]', 'missing'));
        self::assertSame(['test' => ['value'], 2 => ['number']], $request2->getQueryParams()->getAllExcept('ids[]'));

        self::assertSame('value', $request2->getQueryParams()->get('test'));
        self::assertSame('number', $request2->getQueryParams()->get(2));
        self::assertSame(['1', '2'], $request2->getQueryParams()->getValues('ids[]'));
        self::assertFalse($request2->getQueryParams()->has('ids'));
        self::assertNull($request2->getQueryParams()->get('missing'));

        self::assertSame(['param' => ['test']], $request3->getQueryParams()->getAll());

        self::assertSame(['value', 'more'], $request4->getQueryParams()->getValues('test'));
        self::assertSame(['new'], $request4->getQueryParams()->getValues('param'));
        self::assertSame(['value'], $request2->getQueryParams()->getValues('test'));
    }

    public function testUploadedFiles(): void
    {
        $file = Directory::storagePath('/serverRequestTest-testUploadedFiles.txt');

        $first  = new UploadedFile(file: $file);
        $second = new UploadedFile(file: $file);

        $request  = new ServerRequest();
        $request2 = $request->withUploadedFiles(
            new UploadedFileCollection(['docs[]' => [$first, $second]])
        );
        $request3 = $request->withUploadedFiles(
            $request->getUploadedFiles()->withAdded(['avatar' => [$first]])
        );

        self::assertNotSame($request, $request2);
        self::assertNotSame($request, $request3);

        self::assertSame([], $request->getUploadedFiles()->getAll());
        self::assertSame([$first, $second], $request2->getUploadedFiles()->getValues('docs[]'));
        self::assertSame($first, $request3->getUploadedFiles()->get('avatar'));
    }

    public function testParsedBody(): void
    {
        $request  = new ServerRequest();
        $request2 = new ServerRequest(
            parsedBody: ParsedBodyParamCollection::fromArray(['test' => 'value', 'ids' => ['1', '2'], 2 => 'number'])
        );
        $request3 = $request2->withParsedBody(new ParsedBodyParamCollection(['param' => ['test']]));
        $request4 = $request2->withParsedBody($request2->getParsedBody()->withAdded(['test' => ['more'], 'param' => ['new']]));

        self::assertNotSame($request, $request2);
        self::assertNotSame($request2, $request3);
        self::assertNotSame($request2, $request4);

        self::assertSame([], $request->getParsedBody()->getAll());
        self::assertSame(
            ['test' => ['value'], 'ids[]' => ['1', '2'], 2 => ['number']],
            $request2->getParsedBody()->getAll()
        );
        self::assertSame(['ids[]' => ['1', '2']], $request2->getParsedBody()->getOnly('ids[]', 'missing'));
        self::assertSame(['test' => ['value'], 2 => ['number']], $request2->getParsedBody()->getAllExcept('ids[]'));

        self::assertSame('value', $request2->getParsedBody()->get('test'));
        self::assertSame('number', $request2->getParsedBody()->get(2));
        self::assertSame(['1', '2'], $request2->getParsedBody()->getValues('ids[]'));
        self::assertFalse($request2->getParsedBody()->has('ids'));
        self::assertNull($request2->getParsedBody()->get('missing'));

        self::assertSame(['param' => ['test']], $request3->getParsedBody()->getAll());

        self::assertSame(['value', 'more'], $request4->getParsedBody()->getValues('test'));
        self::assertSame(['new'], $request4->getParsedBody()->getValues('param'));
        self::assertSame(['value'], $request2->getParsedBody()->getValues('test'));
    }

    public function testAttributes(): void
    {
        $attributes        = [
            'test' => 'foo',
            'foo'  => 2,
            'bar'  => [],
            'null' => null,
        ];
        $attributes2       = [
            'test2' => 'bar',
            'foo2'  => 1,
        ];
        $request  = new ServerRequest();
        $request2 = new ServerRequest(
            attributes: AttributeParamCollection::fromArray($attributes)
        );
        $request3 = $request->withAttributes(
            AttributeParamCollection::fromArray($attributes2)
        );
        $request4 = $request->withAttributes(
            $request2->getAttributes()->withAdded(['test3' => 'fire'])
        );

        self::assertNotSame($request, $request3);
        self::assertNotSame($request, $request4);

        self::assertEmpty($request->getAttributes()->getAll());
        self::assertNotEmpty($request2->getAttributes()->getAll());
        self::assertNotEmpty($request3->getAttributes()->getAll());
        self::assertNotEmpty($request4->getAttributes()->getAll());

        self::assertSame(
            array_filter(
                $attributes,
                static fn (string|int $name): bool => $name === 'test' || $name === 'null',
                ARRAY_FILTER_USE_KEY
            ),
            $request2->getAttributes()->getOnly('test', 'null')
        );
        self::assertSameCount(
            array_filter(
                $attributes,
                static fn (string|int $name): bool => $name !== 'test' && $name !== 'null',
                ARRAY_FILTER_USE_KEY
            ),
            $request2->getAttributes()->getAllExcept('test', 'null')
        );

        self::assertNotEmpty($request3->getAttributes()->getAll());
        self::assertNotEmpty($request4->getAttributes()->getAll());

        self::assertFalse($request3->getAttributes()->has('test'));
        self::assertFalse($request3->getAttributes()->has('foo'));
        self::assertFalse($request3->getAttributes()->has('bar'));
        self::assertFalse($request3->getAttributes()->has('null'));
        self::assertTrue($request3->getAttributes()->has('test2'));
        self::assertTrue($request3->getAttributes()->has('foo2'));

        self::assertTrue($request4->getAttributes()->has('test'));
        self::assertTrue($request4->getAttributes()->has('foo'));
        self::assertTrue($request4->getAttributes()->has('bar'));
        self::assertTrue($request4->getAttributes()->has('null'));
        self::assertNull($request4->getAttributes()->get('null'));
        self::assertTrue($request4->getAttributes()->has('test3'));

        self::assertSame('bar', $request3->getAttributes()->get('test2'));
        self::assertSame(1, $request3->getAttributes()->get('foo2'));

        self::assertSame('fire', $request4->getAttributes()->get('test3'));
    }

    public function testIsXmlHttpRequest(): void
    {
        $request  = new ServerRequest();
        $request2 = new ServerRequest(headers: new HeaderCollection(new Header(HeaderName::X_REQUESTED_WITH, 'XMLHttpRequest')));
        $request3 = $request->withHeaders(
            $request->getHeaders()->withHeader(new Header(HeaderName::X_REQUESTED_WITH, 'XMLHttpRequest'))
        );
        $request4 = $request->withHeaders(
            $request->getHeaders()->withoutHeader(HeaderName::X_REQUESTED_WITH)
        );

        self::assertNotSame($request, $request2);
        self::assertNotSame($request, $request3);
        self::assertNotSame($request, $request4);

        self::assertFalse($request->isXmlHttpRequest());
        self::assertTrue($request2->isXmlHttpRequest());
        self::assertTrue($request3->isXmlHttpRequest());
        self::assertFalse($request4->isXmlHttpRequest());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideIsXmlHttpRequestVectors')]
    public function testIsXmlHttpRequestVectors(array $case): void
    {
        self::assertVector($case, static function (array $input): bool {
            $headers = new HeaderCollection(
                ...array_map(
                    static fn (array $header): Header => new Header($header['name'], ...$header['values']),
                    $input['headers'] ?? []
                )
            );

            return new ServerRequest(headers: $headers)->isXmlHttpRequest();
        });
    }
}
