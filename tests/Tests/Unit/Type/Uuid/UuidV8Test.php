<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Type\Uuid;

use Exception;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Throwable\Exception\Abstract\TypeInvalidArgumentException;
use Valkyrja\Type\Uuid\Factory\UuidV8Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV8Exception;
use Valkyrja\Type\Uuid\UuidV8;

use function json_encode;

final class UuidV8Test extends TestCase
{
    /**
     * @throws Exception
     */
    public function testConstruct(): void
    {
        $id = new UuidV8(UuidV8Factory::generate());

        self::assertTrue(UuidV8Factory::isValid($id->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testFromValue(): void
    {
        $id = UuidV8::fromValue(UuidV8Factory::generate());

        self::assertTrue(UuidV8Factory::isValid($id->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testFromInvalidValue(): void
    {
        $this->expectException(TypeInvalidArgumentException::class);

        UuidV8::fromValue(1);
    }

    /**
     * @throws Exception
     */
    public function testAsFlatValue(): void
    {
        $id = new UuidV8(UuidV8Factory::generate());

        self::assertTrue(UuidV8Factory::isValid($id->asFlatValue()));
    }

    /**
     * @throws Exception
     */
    public function testModify(): void
    {
        $value    = UuidV8Factory::generate();
        $type     = new UuidV8($value);
        $newValue = UuidV8Factory::generate();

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
        $value = UuidV8Factory::generate();
        $type  = new UuidV8($value);

        self::assertSame(json_encode($value), json_encode($type));
    }

    public function testConstructWithAnInvalidStringThrows(): void
    {
        $this->expectException(InvalidUuidV8Exception::class);

        new UuidV8('invalid');
    }
}
