<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Trait;

use Valkyrja\Http\Message\Enum\ProtocolVersion;
use Valkyrja\Http\Message\Header\Collection\HeaderCollection;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Stream;
use Valkyrja\Tests\Fixtures\Http\Message\MessageFixture;
use Valkyrja\Tests\Fixtures\Http\Message\Stream\UnseekableStreamExceptionFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function file_put_contents;
use function implode;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class MessageTest extends TestCase
{
    protected const string HEADER_NAME   = 'test';
    protected const string HEADER_VALUE  = 'foo';
    protected const string HEADER_VALUE2 = 'bar';

    protected static function assertEmptyHeaders(MessageFixture $message): void
    {
        self::assertEmpty($message->getHeaders()->getAll());
        self::assertFalse($message->getHeaders()->has(self::HEADER_NAME));
        self::assertSame('', $message->getHeaders()->getHeaderLine(self::HEADER_NAME));
    }

    protected static function assertNotEmptyHeaders(MessageFixture $message): void
    {
        self::assertNotEmpty($message->getHeaders()->getAll());
        self::assertNotEmpty($message->getHeaders()->get(self::HEADER_NAME));
        self::assertNotEmpty($message->getHeaders()->getHeaderLine(self::HEADER_NAME));
    }

    protected static function assertHeaderValues(MessageFixture $message, string ...$values): void
    {
        self::assertSame(implode(', ', $values), $message->getHeaders()->get(self::HEADER_NAME)->getHeaderLine());
        self::assertSame(implode(', ', $values), $message->getHeaders()->getHeaderLine(self::HEADER_NAME));
    }

    public function testProtocolVersion(): void
    {
        $message = new MessageFixture();

        self::assertSame(ProtocolVersion::V1_1, $message->getProtocolVersion());

        $message2 = $message->withProtocolVersion(ProtocolVersion::V2);

        self::assertNotSame($message, $message2);
        self::assertSame(ProtocolVersion::V2, $message2->getProtocolVersion());

        $message3 = $message2->withProtocolVersion(ProtocolVersion::V3);

        self::assertNotSame($message, $message3);
        self::assertNotSame($message2, $message3);
        self::assertSame(ProtocolVersion::V3, $message3->getProtocolVersion());
    }

    public function testHeaders(): void
    {
        $message = new MessageFixture();

        self::assertEmptyHeaders($message);

        $message2 = $message->withHeaders(
            $message->getHeaders()->withHeader(new Header(self::HEADER_NAME, self::HEADER_VALUE))
        );

        self::assertNotSame($message, $message2);

        self::assertEmptyHeaders($message);
        self::assertNotEmptyHeaders($message2);

        self::assertHeaderValues($message2, self::HEADER_VALUE);

        $message3 = $message2->withHeaders(
            $message2->getHeaders()->withAddedHeaders(new Header(self::HEADER_NAME, self::HEADER_VALUE2))
        );

        self::assertNotSame($message, $message2);
        self::assertNotSame($message2, $message3);

        self::assertEmptyHeaders($message);
        self::assertNotEmptyHeaders($message2);
        self::assertNotEmptyHeaders($message3);

        self::assertHeaderValues($message2, self::HEADER_VALUE);
        self::assertHeaderValues($message3, self::HEADER_VALUE, self::HEADER_VALUE2);

        $message4 = $message->withHeaders(
            $message->getHeaders()->withAddedHeaders(new Header(self::HEADER_NAME, self::HEADER_VALUE2))
        );

        self::assertNotSame($message, $message4);

        self::assertEmptyHeaders($message);
        self::assertNotEmptyHeaders($message4);

        self::assertHeaderValues($message4, self::HEADER_VALUE2);

        $message5 = $message2->withHeaders(
            $message2->getHeaders()->withoutHeader(self::HEADER_NAME)
        );
        $message6 = $message3->withHeaders(
            $message3->getHeaders()->withoutHeader(self::HEADER_NAME)
        );
        $message7 = $message4->withHeaders(
            $message4->getHeaders()->withoutHeader(self::HEADER_NAME)
        );
        $message8 = $message->withHeaders(
            $message->getHeaders()->withoutHeader(self::HEADER_NAME)
        );

        self::assertNotSame($message, $message5);
        self::assertNotSame($message2, $message5);
        self::assertNotSame($message, $message6);
        self::assertNotSame($message3, $message6);
        self::assertNotSame($message, $message7);
        self::assertNotSame($message4, $message7);
        self::assertNotSame($message, $message8);

        self::assertEmptyHeaders($message5);
        self::assertEmptyHeaders($message6);
        self::assertEmptyHeaders($message7);
        self::assertEmptyHeaders($message8);

        $message9 = $message2->withHeaders(
            $message2->getHeaders()->withHeader(new Header(self::HEADER_NAME, self::HEADER_VALUE2))
        );

        self::assertNotSame($message, $message9);

        self::assertEmptyHeaders($message);
        self::assertNotEmptyHeaders($message9);

        self::assertHeaderValues($message9, self::HEADER_VALUE2);
    }

    public function testBody(): void
    {
        $message = new MessageFixture();

        $message2 = $message->withBody(new Stream(PhpWrapper::input));

        self::assertNotSame($message, $message2);
        self::assertNotSame($message->getBody(), $message2->getBody());
    }

    public function testOverrideHeaders(): void
    {
        $testHeader         = 'test-header-override';
        $testHeaderOverride = 'test-header-override-override';

        $message = new MessageFixture(
            headers: HeaderCollection::fromArray([
                new Header('Test-Header', 'test-header-original'),
                new Header('Test-Header-Override', 'test-header-override-original'),
            ]),
            testHeader: $testHeader,
            testHeaderOverride: $testHeaderOverride
        );

        // This shouldn't be overridden since injectHeader is called without the override flag
        self::assertSame('test-header-original, test-header-override', $message->getHeaders()->getHeaderLine('Test-Header'));
        // This should be overridden since injectHeader is called with the override flag
        self::assertSame($testHeaderOverride, $message->getHeaders()->getHeaderLine('Test-Header-Override'));
    }

    public function testWithABodyThatCannotSeekKeepsItsPosition(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'valkyrja');
        file_put_contents($file, 'test');

        $body = new UnseekableStreamExceptionFixture($file, Mode::READ);
        $body->read(1);

        $message = new MessageFixture()->withBody($body);

        unlink($file);

        self::assertSame($body, $message->getBody());
        self::assertSame('est', $message->getBody()->getContents());
    }

    public function testWithBodyRewindsTheBody(): void
    {
        $body = new Stream();
        $body->write('test');

        self::assertSame('test', new MessageFixture()->withBody($body)->getBody()->getContents());
    }

    public function testDetachingTheBodyOfACopyKeepsTheBodyOfTheOriginal(): void
    {
        $message = new MessageFixture();
        $copy    = $message->withProtocolVersion(ProtocolVersion::V2);

        $copy->getBody()->detach();

        self::assertTrue($message->getBody()->isReadable());
    }
}
