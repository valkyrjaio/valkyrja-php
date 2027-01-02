<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Header\Factory;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Factory\HeaderFactory;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidHeaderParamException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidNameException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidValueException;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use function array_map;
use function restore_error_handler;
use function set_error_handler;

final class HeaderFactoryTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAssertValidNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.assert-valid-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAssertValidValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.assert-valid-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideFilterValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.filter-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsValidNameVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.is-valid-name');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideIsValidValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.is-valid-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideMarshalHeadersVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.header-factory.marshal-headers');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAssertValidNameVectors')]
    public function testAssertValidNameVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            HeaderFactory::assertValidName((string) $input);

            return null;
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAssertValidValueVectors')]
    public function testAssertValidValueVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            HeaderFactory::assertValidValue((string) $input);

            return null;
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideFilterValueVectors')]
    public function testFilterValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => HeaderFactory::filterValue((string) $input));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsValidNameVectors')]
    public function testIsValidNameVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => HeaderFactory::isValidName((string) $input));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideIsValidValueVectors')]
    public function testIsValidValueVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => HeaderFactory::isValidValue((string) $input));
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideMarshalHeadersVectors')]
    public function testMarshalHeadersVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, string> $server */
            $server = (array) $input;

            return array_map(
                static fn (HeaderContract $header): string => $header->getHeaderLine(),
                HeaderFactory::marshalHeaders($server)
            );
        });
    }

    public function testMarshalHeaders(): void
    {
        $server = [
            'REDIRECT_HTTP_TEST'        => 'REDIRECT_HTTP_TEST',
            'REDIRECT_HTTP_NO_OVERRIDE' => 'REDIRECT_HTTP_NO_OVERRIDE',
            'HTTP_NO_OVERRIDE'          => 'NO_OVERRIDE',
            'HTTP_SOMETHING'            => 'HTTP_SOMETHING',
            'HTTP_SOMETHING_ELSE'       => 'HTTP_SOMETHING_ELSE',
            'CONTENT_TYPE'              => 'CONTENT_TYPE',
            'BLAH'                      => 'BLAH',
        ];

        $headers = HeaderFactory::marshalHeaders($server);

        $expectedHeaders = [
            'test'           => 'REDIRECT_HTTP_TEST',
            'no-override'    => 'NO_OVERRIDE',
            'something'      => 'HTTP_SOMETHING',
            'something-else' => 'HTTP_SOMETHING_ELSE',
            'content-type'   => 'CONTENT_TYPE',
        ];

        self::assertSame($expectedHeaders['test'], $headers['test']->getHeaderLine());
        self::assertSame($expectedHeaders['no-override'], $headers['no-override']->getHeaderLine());
        self::assertSame($expectedHeaders['something'], $headers['something']->getHeaderLine());
        self::assertSame($expectedHeaders['something-else'], $headers['something-else']->getHeaderLine());
        self::assertSame($expectedHeaders['content-type'], $headers['content-type']->getHeaderLine());
    }

    public function testFilter(): void
    {
        self::assertSame('test', HeaderFactory::filterValue('test'));
        self::assertSame('test ', HeaderFactory::filterValue('test '));
        self::assertSame('test foo', HeaderFactory::filterValue('test foo'));
        self::assertSame('test foo', HeaderFactory::filterValue("test\n foo"));
        self::assertSame('test foo', HeaderFactory::filterValue("test\r\n foo"));
        self::assertSame('test   foo', HeaderFactory::filterValue("test\r\n   foo"));
        self::assertSame('test foo', HeaderFactory::filterValue("test foo\n"));
    }

    public function testInvalidHeaderValue(): void
    {
        $this->expectException(HttpHeaderInvalidValueException::class);

        HeaderFactory::assertValidValue("\x0a");
    }

    public function testIsValid(): void
    {
        self::assertTrue(HeaderFactory::isValidValue('test'));
        self::assertTrue(HeaderFactory::isValidValue('Test'));
        self::assertTrue(HeaderFactory::isValidValue('Test-Header'));
        self::assertTrue(HeaderFactory::isValidValue('Test_Header'));

        self::assertFalse(HeaderFactory::isValidValue("\r"));
        self::assertFalse(HeaderFactory::isValidValue("\n"));
        self::assertFalse(HeaderFactory::isValidValue("\r\n"));
        self::assertFalse(HeaderFactory::isValidValue("\n\r"));
        self::assertFalse(HeaderFactory::isValidValue("\r\n "));
        self::assertFalse(HeaderFactory::isValidValue("\r\n  "));

        self::assertTrue(HeaderFactory::isValidValue("\x09"));
        self::assertFalse(HeaderFactory::isValidValue("\x0a"));
        self::assertFalse(HeaderFactory::isValidValue("\x0d"));
        self::assertTrue(HeaderFactory::isValidValue("\x80"));
        self::assertTrue(HeaderFactory::isValidValue("\xFE"));
        self::assertFalse(HeaderFactory::isValidValue("\x7F"));
        self::assertTrue(HeaderFactory::isValidValue("\x7E"));
    }

    public function testInvalidHeaderName(): void
    {
        $this->expectException(HttpHeaderInvalidNameException::class);

        HeaderFactory::assertValidName(' ');
    }

    public function testIsValidName(): void
    {
        self::assertTrue(HeaderFactory::isValidName("a-zA-Z0-9'`#$%&*+.^_|~!-"));
        self::assertFalse(HeaderFactory::isValidName(''));
        self::assertFalse(HeaderFactory::isValidName("\x00"));
        self::assertFalse(HeaderFactory::isValidName(':'));
        self::assertFalse(HeaderFactory::isValidName("\r\n"));
        self::assertFalse(HeaderFactory::isValidName("\n"));
        self::assertFalse(HeaderFactory::isValidName("test\n"));
        self::assertFalse(HeaderFactory::isValidName(' '));
    }

    public function testMarshalHeadersDoesNotSkipEmptyHttpValues(): void
    {
        $server = [
            'HTTP_EMPTY'     => '',
            'HTTP_NOT_EMPTY' => 'value',
        ];

        $headers = HeaderFactory::marshalHeaders($server);

        // Empty value is a valid header value
        self::assertArrayHasKey('empty', $headers);
        self::assertArrayHasKey('not-empty', $headers);
        self::assertSame('value', $headers['not-empty']->getHeaderLine());
    }

    public function testMarshalHeadersDoesNotSkipEmptyContentValues(): void
    {
        $server = [
            'CONTENT_TYPE'   => '',
            'CONTENT_LENGTH' => '100',
        ];

        $headers = HeaderFactory::marshalHeaders($server);

        // Empty value is a valid header value
        self::assertArrayHasKey('content-type', $headers);
        self::assertArrayHasKey('content-length', $headers);
        self::assertSame('100', $headers['content-length']->getHeaderLine());
    }

    public function testFilterValueRemovesDelCharacter(): void
    {
        // ASCII 127 is DEL character and should be removed
        self::assertSame('test', HeaderFactory::filterValue("te\x7Fst"));
    }

    public function testFilterValueRemovesNullByte(): void
    {
        // ASCII 255 (0xFF) should be removed
        self::assertSame('test', HeaderFactory::filterValue("te\xFFst"));
    }

    public function testFilterValueRemovesControlCharacters(): void
    {
        // Control characters below 32 (except tab at 9) should be removed
        self::assertSame('test', HeaderFactory::filterValue("te\x00st"));
        self::assertSame('test', HeaderFactory::filterValue("te\x01st"));
        self::assertSame('test', HeaderFactory::filterValue("te\x1Fst"));
    }

    public function testFilterValuePreservesTab(): void
    {
        // Tab (ASCII 9) should be preserved
        self::assertSame("te\tst", HeaderFactory::filterValue("te\tst"));
    }

    public function testFilterValuePreservesVisibleCharacters(): void
    {
        // Characters 32-126 and 128-254 should be preserved
        self::assertSame(' !"#$%&', HeaderFactory::filterValue(' !"#$%&'));
        self::assertSame('~', HeaderFactory::filterValue('~'));
        self::assertSame("\x80\xFE", HeaderFactory::filterValue("\x80\xFE"));
    }

    public function testAssertValidValueDoesNotThrowForValidValue(): void
    {
        HeaderFactory::assertValidValue('valid-value');

        self::assertTrue(true); // If we reach here, no exception was thrown
    }

    public function testAssertValidNameDoesNotThrowForValidName(): void
    {
        HeaderFactory::assertValidName('Content-Type');
        HeaderFactory::assertValidName('X-Custom-Header');
        HeaderFactory::assertValidName("a-zA-Z0-9'`#\$%&*+.^_|~!-");

        self::assertTrue(true); // If we reach here, no exception was thrown
    }

    public function testMarshalHeadersWithRedirectThatHasOriginal(): void
    {
        // When REDIRECT_ prefixed version exists but original also exists,
        // the original should be used (not the redirect)
        $server = [
            'REDIRECT_HTTP_HOST' => 'redirect.example.com',
            'HTTP_HOST'          => 'original.example.com',
        ];

        $headers = HeaderFactory::marshalHeaders($server);

        self::assertArrayHasKey('host', $headers);
        self::assertSame('original.example.com', $headers['host']->getHeaderLine());
    }

    public function testAssertValidValueThrowsForAFoldedLine(): void
    {
        $this->expectException(HttpHeaderInvalidValueException::class);

        HeaderFactory::assertValidValue("value\r\n with continuation");
    }

    public function testFilterValueRemovesTheLineBreakOfAFoldedLine(): void
    {
        self::assertSame('test value', HeaderFactory::filterValue("test\r\n value"));
        self::assertSame("test\tvalue", HeaderFactory::filterValue("test\r\n\tvalue"));
    }

    public function testFilterValueRemovesCrWithoutLf(): void
    {
        // CR not followed by LF should be removed
        self::assertSame('testvalue', HeaderFactory::filterValue("test\rvalue"));
    }

    public function testFilterValueReadsNothingPastTheEndOfTheValue(): void
    {
        $errors = [];

        set_error_handler(static function (int $level, string $message) use (&$errors): bool {
            $errors[] = $message;

            return true;
        });

        try {
            self::assertSame('test', HeaderFactory::filterValue("test\r"));
            self::assertSame('test', HeaderFactory::filterValue("test\r\n"));
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $errors);
    }

    public function testAssertValidHeaderDoesNotThrowForHeader(): void
    {
        HeaderFactory::assertValidHeader(Header::fromValue('test: value'));

        self::assertTrue(true); // If we reach here, no exception was thrown
    }

    public function testAssertValidHeaderThrowsForNonHeader(): void
    {
        $this->expectException(HttpHeaderInvalidHeaderParamException::class);
        $this->expectExceptionMessage('Param must be header');

        HeaderFactory::assertValidHeader('test');
    }

    public function testMarshalHeadersKeepsTheOriginalBeforeItsRedirect(): void
    {
        $original = ['HTTP_HOST' => 'original.example.com'];
        $redirect = ['REDIRECT_HTTP_HOST' => 'redirect.example.com'];

        foreach ([$original + $redirect, $redirect + $original] as $server) {
            self::assertSame('original.example.com', HeaderFactory::marshalHeaders($server)['host']->getHeaderLine());
        }
    }

    public function testMarshalHeadersSkipsAServerVariableThatIsNotAHeader(): void
    {
        self::assertSame([], HeaderFactory::marshalHeaders(['SERVER_NAME' => 'example.com']));
    }

    public function testAssertValidValueRunsAnOverrideOfIsValidValue(): void
    {
        $factory = new class extends HeaderFactory {
            #[Override]
            public static function isValidValue(string $value): bool
            {
                return false;
            }
        };

        $this->expectException(HttpHeaderInvalidValueException::class);

        $factory::assertValidValue('valid');
    }
}
