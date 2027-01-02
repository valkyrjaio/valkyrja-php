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
use Valkyrja\Http\Message\Header\Factory\CookieFactory;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class CookieFactoryTest extends TestCase
{
    use VectorTrait;

    protected const string SEPARATOR = '; ';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideCombineKeyAndValueVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.cookie-factory.combine-key-and-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConvertCookieArrayToHeaderStringVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.cookie-factory.convert-cookie-array-to-header-string');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideParseCookieHeaderVectors(): array
    {
        return VectorLoaderFixture::provide('http.message.header.factory.cookie-factory.parse-cookie-header');
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideCombineKeyAndValueVectors')]
    public function testCombineKeyAndValueVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = (array) $input;

            return CookieFactory::combineKeyAndValue((string) $input['key'], (string) $input['value']);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConvertCookieArrayToHeaderStringVectors')]
    public function testConvertCookieArrayToHeaderStringVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            /** @var array<string, string> $cookies */
            $cookies = (array) $input;

            return CookieFactory::convertCookieArrayToHeaderString($cookies);
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideParseCookieHeaderVectors')]
    public function testParseCookieHeaderVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => CookieFactory::parseCookieHeader((string) $input));
    }

    public function testParseCookieHeader(): void
    {
        $single = [
            'test' => 'foo',
        ];
        $multi  = [
            'test'  => 'foo',
            'test2' => 'bar',
        ];

        $singleString = CookieFactory::convertCookieArrayToHeaderString($single);
        $multiString  = CookieFactory::convertCookieArrayToHeaderString($multi);

        self::assertSame(['test' => ['foo']], CookieFactory::parseCookieHeader($singleString));
        self::assertSame(['test' => ['foo'], 'test2' => ['bar']], CookieFactory::parseCookieHeader($multiString));
    }

    public function testParseCookieHeaderKeepsARepeatedName(): void
    {
        self::assertSame(
            ['sid' => ['first', 'second'], 'theme' => ['dark']],
            CookieFactory::parseCookieHeader('sid=first; theme=dark; sid=second')
        );
    }

    public function testConvertCookieArrayToHeaderString(): void
    {
        $single = [
            'test' => 'foo',
        ];
        $multi  = [
            'test'  => 'foo',
            'test2' => 'bar',
        ];

        $singleString = CookieFactory::convertCookieArrayToHeaderString($single);
        $multiString  = CookieFactory::convertCookieArrayToHeaderString($multi);

        self::assertSame('test=foo', $singleString);
        self::assertSame('test=foo; test2=bar', $multiString);
    }

    public function testConvertCookieArrayToHeaderStringRunsAnOverrideOfCombineKeyAndValue(): void
    {
        $factory = new class extends CookieFactory {
            #[Override]
            public static function combineKeyAndValue(string $key, string $value): string
            {
                return 'override';
            }
        };

        self::assertSame('override', $factory::convertCookieArrayToHeaderString(['name' => 'value']));
    }

    public function testParseCookieHeaderReadsAPlusSignAndPercent20AsASpace(): void
    {
        self::assertSame(['name' => ['Jane Doe', 'Jane Doe']], CookieFactory::parseCookieHeader('name=Jane+Doe; name=Jane%20Doe'));
    }
}
