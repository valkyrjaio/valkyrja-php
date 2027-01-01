<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\String\Factory;

use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\String\Factory\MbStringFactory;

final class MbStringFactoryTest extends TestCase
{
    protected const string VALUE     = 'Some Words';
    protected const string UPPERCASE = 'UPPERCASE';
    protected const string LOWERCASE = 'lowercase';

    public function testSubstr(): void
    {
        self::assertSame('Some', MbStringFactory::substr(self::VALUE, 0, 4));
    }

    public function testContains(): void
    {
        self::assertTrue(MbStringFactory::contains(self::VALUE, 'Some'));
        self::assertFalse(MbStringFactory::contains(self::VALUE, 'nope'));
    }

    public function testToTitleCase(): void
    {
        self::assertSame('Some Words', MbStringFactory::toTitleCase(self::VALUE));
        self::assertSame('Uppercase', MbStringFactory::toTitleCase(self::UPPERCASE));
        self::assertSame('Lowercase', MbStringFactory::toTitleCase(self::LOWERCASE));
    }

    public function testToLowerCase(): void
    {
        self::assertSame('some words', MbStringFactory::toLowerCase(self::VALUE));
        self::assertSame('uppercase', MbStringFactory::toLowerCase('UPPERCASE'));
    }

    public function testToUpperCase(): void
    {
        self::assertSame('SOME WORDS', MbStringFactory::toUpperCase(self::VALUE));
        self::assertSame('LOWERCASE', MbStringFactory::toUpperCase('lowercase'));
    }

    public function testMultibyteCharacters(): void
    {
        self::assertSame('Ärger', MbStringFactory::substr('Ärgernis', 0, 5));
        self::assertSame('ärger', MbStringFactory::toLowerCase('ÄRGER'));
        self::assertSame('ÄRGER', MbStringFactory::toUpperCase('ärger'));
    }
}
