<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Routing\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Http\Routing\Constant\Regex;
use Valkyrja\Http\Routing\Data\Parameter;
use Valkyrja\Http\Routing\Throwable\Exception\HttpRoutingNoCastException;
use Valkyrja\Tests\Fixtures\Http\Routing\Vector\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Enum\CastType;

/**
 * Test the Parameter service.
 */
final class ParameterTest extends TestCase
{
    use VectorTrait;

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.parameter.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCastVectors(): array
    {
        return VectorLoaderFixture::provide('http.routing.data.parameter.get-cast');
    }

    public function testDefaultValues(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;

        $parameter = new Parameter(name: $name, regex: $regex);

        self::assertSame($name, $parameter->getName());
        self::assertSame($regex, $parameter->getRegex());
        self::assertFalse($parameter->hasCast());
        self::assertFalse($parameter->isOptional());
        self::assertTrue($parameter->shouldCapture());
        self::assertNull($parameter->getDefault());
    }

    public function testConstructor(): void
    {
        $name          = 'name';
        $regex         = 'regex';
        $cast          = new Cast(CastType::false);
        $isOptional    = true;
        $shouldCapture = false;
        $default       = 'default';
        $value         = 'value';

        $parameter = new Parameter(...[
            'name'          => $name,
            'regex'         => $regex,
            'cast'          => $cast,
            'isOptional'    => $isOptional,
            'shouldCapture' => $shouldCapture,
            'default'       => $default,
            'value'         => $value,
        ]);

        self::assertSame($name, $parameter->getName());
        self::assertSame($regex, $parameter->getRegex());
        self::assertSame($cast, $parameter->getCast());
        self::assertSame($isOptional, $parameter->isOptional());
        self::assertSame($shouldCapture, $parameter->shouldCapture());
        self::assertSame($default, $parameter->getDefault());
        self::assertSame($value, $parameter->getValue());
    }

    public function testName(): void
    {
        $name  = 'name';
        $name2 = 'name2';
        $regex = Regex::ALPHA;

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withName($name2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($name2, $parameter2->getName());
    }

    public function testRegex(): void
    {
        $name   = 'name';
        $regex  = Regex::ALPHA;
        $regex2 = Regex::ALPHA_NUM;

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withRegex($regex2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($regex, $parameter->getRegex());
        self::assertSame($regex2, $parameter2->getRegex());
    }

    public function testCast(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;
        $cast  = new Cast(CastType::false);
        $cast2 = new Cast(CastType::true);

        $parameter  = new Parameter(name: $name, regex: $regex, cast: $cast);
        $parameter2 = $parameter->withCast($cast2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($cast, $parameter->getCast());
        self::assertSame($cast2, $parameter2->getCast());
    }

    public function testCastThrowsWhenNotSet(): void
    {
        $this->expectException(HttpRoutingNoCastException::class);
        $this->expectExceptionMessage('No cast exists');

        $name  = 'name';
        $regex = Regex::ALPHA;

        $parameter  = new Parameter(name: $name, regex: $regex);

        $parameter->getCast();
    }

    public function testOptional(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withIsOptional(true);

        self::assertNotSame($parameter, $parameter2);
        self::assertFalse($parameter->isOptional());
        self::assertTrue($parameter2->isOptional());
    }

    public function testShouldCapture(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withShouldCapture(false);

        self::assertNotSame($parameter, $parameter2);
        self::assertTrue($parameter->shouldCapture());
        self::assertFalse($parameter2->shouldCapture());
    }

    public function testDefault(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;

        $default = 'test';

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withDefault($default);

        self::assertNotSame($parameter, $parameter2);
        self::assertNull($parameter->getDefault());
        self::assertSame($default, $parameter2->getDefault());
    }

    public function testValue(): void
    {
        $name  = 'name';
        $regex = Regex::ALPHA;

        $value = 'test';

        $parameter  = new Parameter(name: $name, regex: $regex);
        $parameter2 = $parameter->withValue($value);

        self::assertNotSame($parameter, $parameter2);
        self::assertNull($parameter->getValue());
        self::assertSame($value, $parameter2->getValue());
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input     = RouteVectorFixture::map($input);
            $parameter = RouteVectorFixture::parameter($input);

            return [
                'name'          => $parameter->getName(),
                'regex'         => RouteVectorFixture::regexName($parameter->getRegex()),
                'hasCast'       => $parameter->hasCast(),
                'isOptional'    => $parameter->isOptional(),
                'shouldCapture' => $parameter->shouldCapture(),
                'default'       => $parameter->getDefault(),
                'value'         => $parameter->getValue(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case The vector case
     */
    #[DataProvider('provideGetCastVectors')]
    public function testGetCastVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): mixed {
            $input = RouteVectorFixture::map($input);
            $cast  = RouteVectorFixture::parameter($input)->getCast();

            return [
                'type'    => RouteVectorFixture::castTypeName($cast),
                'convert' => $cast->convert,
            ];
        });
    }
}
