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
use Valkyrja\Type\Uuid\Factory\UuidFactory;
use Valkyrja\Type\Uuid\Factory\UuidV3Factory;
use Valkyrja\Type\Uuid\Throwable\Exception\InvalidUuidV3Exception;
use Valkyrja\Type\Uuid\UuidV3;

use function json_encode;

final class UuidV3Test extends TestCase
{
    /**
     * @throws Exception
     */
    public function testConstruct(): void
    {
        $id = new UuidV3(UuidV3Factory::generate(UuidFactory::v1(), 'test'));

        self::assertTrue(UuidV3Factory::isValid($id->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testFromValue(): void
    {
        $id = UuidV3::fromValue(UuidV3Factory::generate(UuidFactory::v1(), 'test'));

        self::assertTrue(UuidV3Factory::isValid($id->asValue()));
    }

    /**
     * @throws Exception
     */
    public function testFromInvalidValue(): void
    {
        $this->expectException(TypeInvalidArgumentException::class);

        UuidV3::fromValue(1);
    }

    /**
     * @throws Exception
     */
    public function testAsFlatValue(): void
    {
        $id = new UuidV3(UuidV3Factory::generate(UuidFactory::v1(), 'test'));

        self::assertTrue(UuidV3Factory::isValid($id->asFlatValue()));
    }

    /**
     * @throws Exception
     */
    public function testModify(): void
    {
        $value    = UuidV3Factory::generate(UuidFactory::v1(), 'test');
        $type     = new UuidV3($value);
        $newValue = UuidV3Factory::generate(UuidFactory::v1(), 'test');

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
        $value = UuidV3Factory::generate(UuidFactory::v1(), 'test');
        $type  = new UuidV3($value);

        self::assertSame(json_encode($value), json_encode($type));
    }

    public function testConstructWithAnInvalidStringThrows(): void
    {
        $this->expectException(InvalidUuidV3Exception::class);

        new UuidV3('invalid');
    }
}
