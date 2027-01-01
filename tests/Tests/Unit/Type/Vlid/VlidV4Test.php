<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Vlid;

use Exception;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Vlid\Factory\VlidV4Factory;
use Valkyrja\Type\Vlid\Throwable\Exception\InvalidVlidV4Exception;
use Valkyrja\Type\Vlid\VlidV4;

use function json_encode;

final class VlidV4Test extends TestCase
{
    /**
     * @throws Exception
     */
    public function testConstruct(): void
    {
        $vlid = new VlidV4();

        self::assertTrue(VlidV4Factory::isValid($vlid->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testLowercase(): void
    {
        $vlid = new VlidV4(VlidV4Factory::generateLowerCase());

        self::assertTrue(VlidV4Factory::isValid($vlid->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testFromValue(): void
    {
        $id = VlidV4::fromValue(VlidV4Factory::generate());

        self::assertTrue(VlidV4Factory::isValid($id->asValue()));
    }

    public function testAsFlatValue(): void
    {
        $id = new VlidV4();

        self::assertTrue(VlidV4Factory::isValid($id->asFlatValue()));
    }

    /**
     * @throws Exception
     */
    public function testModify(): void
    {
        $value    = VlidV4Factory::generate();
        $type     = new VlidV4($value);
        $newValue = VlidV4Factory::generate();

        $modified = $type->modify(static fn (string $subject): string => $newValue);

        self::assertNotSame($type->asValue(), $modified->asValue());
        // Original should be unmodified
        self::assertSame($value, $type->asValue());
        // New should be modified
        self::assertSame($newValue, $modified->asValue());
    }

    /**
     * @throws Exception
     */
    public function testIntJsonSerialize(): void
    {
        $value = VlidV4Factory::generate();
        $type  = new VlidV4($value);

        self::assertSame(json_encode($value), json_encode($type));
    }

    public function testConstructWithAnInvalidStringThrows(): void
    {
        $this->expectException(InvalidVlidV4Exception::class);

        new VlidV4('invalid');
    }
}
