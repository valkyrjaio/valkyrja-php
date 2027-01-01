<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\Param\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Message\Param\Factory\ParamFactory;
use Valkyrja\Tests\Unit\Abstract\TestCase;

final class ParamFactoryTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<array-key, list<string>>}>
     */
    public static function urlEncodedProvider(): array
    {
        return [
            'an empty string'                   => ['', []],
            'a repeated name keeps each value'  => ['id=42&id=43', ['id' => ['42', '43']]],
            'a bracket name is literal'         => ['filter%5Btag%5D=a&filter[tag]=b', ['filter[tag]' => ['a', 'b']]],
            'a dot and a space stay in a name'  => ['a.b=1&a+b=2', ['a.b' => ['1'], 'a b' => ['2']]],
            'a plus decodes to a space'         => ['q=a+b%2Bc', ['q' => ['a b+c']]],
            'a pair with no equals sign'        => ['flag', ['flag' => ['']]],
            'a value keeps a later equals'      => ['a=b=c', ['a' => ['b=c']]],
            'empty sequences are skipped'       => ['&a=1&&b=2&', ['a' => ['1'], 'b' => ['2']]],
            'names keep first-appearance order' => ['b=1&a=2&b=3', ['b' => ['1', '3'], 'a' => ['2']]],
        ];
    }

    /**
     * @param array<array-key, list<string>> $expected The expected params
     */
    #[DataProvider('urlEncodedProvider')]
    public function testGetParsedUrlEncoded(string $input, array $expected): void
    {
        self::assertSame($expected, ParamFactory::getParsedUrlEncoded($input));
    }

    public function testGetUrlEncoded(): void
    {
        self::assertSame(
            'id=42&id=43&filter%5Btag%5D=a+b&0=zero',
            ParamFactory::getUrlEncoded(['id' => ['42', '43'], 'filter[tag]' => ['a b'], 0 => ['zero']])
        );
    }

    public function testGetUrlEncodedRoundTripsThroughGetParsedUrlEncoded(): void
    {
        $params = ['id' => ['42', '43'], 'q' => ['a b+c&d=e']];

        self::assertSame($params, ParamFactory::getParsedUrlEncoded(ParamFactory::getUrlEncoded($params)));
    }

    public function testGetFlattened(): void
    {
        self::assertSame(
            [
                'page'                  => [1],
                'filter[tag]'           => ['a'],
                'ids[]'                 => ['1', '2'],
                'form[details][photo]'  => [null],
                'form[details][list][]' => ['x'],
                3                       => ['three'],
            ],
            ParamFactory::getFlattened([
                'page'   => 1,
                'filter' => ['tag' => 'a'],
                'ids'    => ['1', '2'],
                'form'   => ['details' => ['photo' => null, 'list' => ['x']]],
                3        => 'three',
            ])
        );
    }

    public function testGetNested(): void
    {
        self::assertSame(
            [
                'page'   => '2',
                'filter' => ['tag' => 'a'],
                'ids'    => ['1', '2'],
                'form'   => ['details' => ['photo' => 'p', 'list' => [['a' => 'x']]]],
                'plain'  => 'value',
                'bad[x'  => 'kept',
                3        => 'three',
            ],
            ParamFactory::getNested([
                'page'                     => ['1', '2'],
                'filter[tag]'              => ['a'],
                'ids[]'                    => ['1', '2'],
                'form[details][photo]'     => ['p'],
                'form[details][list][][a]' => ['x'],
                'plain'                    => ['value'],
                'bad[x'                    => ['kept'],
                3                          => ['three'],
            ])
        );
    }

    public function testGetNestedReplacesAValueWithABranch(): void
    {
        self::assertSame(
            ['a' => ['b' => '2']],
            ParamFactory::getNested(['a' => ['1'], 'a[b]' => ['2']])
        );
    }

    public function testGetNestedKeepsANameWithTextAfterTheBracketsAsOneName(): void
    {
        self::assertSame(['a[b]c' => '1'], ParamFactory::getNested(['a[b]c' => ['1']]));
    }
}
