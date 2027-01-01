<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Cli\Routing\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Cli\Interaction\Argument\Argument;
use Valkyrja\Cli\Routing\Data\ArgumentParameter;
use Valkyrja\Cli\Routing\Enum\ArgumentMode;
use Valkyrja\Cli\Routing\Enum\ArgumentValueMode;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingArgumentValuesValidationException;
use Valkyrja\Cli\Routing\Throwable\Exception\CliRoutingNoCastException;
use Valkyrja\Tests\Fixtures\Cli\Routing\Data\RouteVectorFixture;
use Valkyrja\Tests\Fixtures\Vector\Trait\VectorTrait;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Type\Data\Cast;
use Valkyrja\Type\Enum\CastType;

/**
 * Test the ArgumentParameter class.
 */
final class ArgumentParameterTest extends TestCase
{
    use VectorTrait;

    /** @var non-empty-string */
    protected const string NAME = 'name';
    /** @var non-empty-string */
    protected const string DESCRIPTION = 'Test description';

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideAreValuesValidVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.data.argument-parameter.are-values-valid');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideConstructVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.data.argument-parameter.construct');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetCastVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.data.argument-parameter.get-cast');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideGetFirstValueVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.data.argument-parameter.get-first-value');
    }

    /**
     * @return array<string, array{case: array<string, mixed>}>
     */
    public static function provideValidateValuesVectors(): array
    {
        return VectorLoaderFixture::provide('cli.routing.data.argument-parameter.validate-values');
    }

    public function testDefaults(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;

        $parameter = new ArgumentParameter(
            name: $name,
            description: $description
        );

        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());
    }

    public function testConstructor(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $cast        = new Cast(type: CastType::bool);
        $mode        = ArgumentMode::REQUIRED;
        $valueMode   = ArgumentValueMode::ARRAY;
        $arguments   = [new Argument('test')];

        $parameter = new ArgumentParameter(...[
            'name'        => $name,
            'description' => $description,
            'cast'        => $cast,
            'mode'        => $mode,
            'valueMode'   => $valueMode,
            'arguments'   => $arguments,
        ]);

        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertSame($cast, $parameter->getCast());
        self::assertSame($mode, $parameter->getMode());
        self::assertSame($valueMode, $parameter->getValueMode());
        self::assertSame($arguments, $parameter->getArguments());
        self::assertNotEmpty($parameter->getValues());
        self::assertSame('test', $parameter->getFirstValue());
        self::assertTrue($parameter->areValuesValid());
    }

    public function testName(): void
    {
        $name        = self::NAME;
        $name2       = 'name2';
        $description = self::DESCRIPTION;

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description
        );
        $parameter2 = $parameter->withName($name2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name2, $parameter2->getName());
        self::assertSame($description, $parameter2->getDescription());
        self::assertFalse($parameter2->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter2->getValueMode());
        self::assertEmpty($parameter2->getArguments());
        self::assertEmpty($parameter2->getValues());
        self::assertFalse($parameter2->hasFirstValue());
        self::assertTrue($parameter2->areValuesValid());
    }

    public function testDescription(): void
    {
        $name         = self::NAME;
        $description  = self::DESCRIPTION;
        $description2 = 'description2';

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description
        );
        $parameter2 = $parameter->withDescription($description2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name, $parameter2->getName());
        self::assertSame($description2, $parameter2->getDescription());
        self::assertFalse($parameter2->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter2->getValueMode());
        self::assertEmpty($parameter2->getArguments());
        self::assertEmpty($parameter2->getValues());
        self::assertFalse($parameter2->hasFirstValue());
        self::assertTrue($parameter2->areValuesValid());
    }

    public function testCast(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $cast        = new Cast(type: CastType::bool);

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description,
        );
        $parameter2 = $parameter->withCast($cast);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name, $parameter2->getName());
        self::assertSame($description, $parameter2->getDescription());
        self::assertSame($cast, $parameter2->getCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter2->getValueMode());
        self::assertEmpty($parameter2->getArguments());
        self::assertEmpty($parameter2->getValues());
        self::assertFalse($parameter2->hasFirstValue());
        self::assertTrue($parameter2->areValuesValid());
    }

    public function testMode(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $mode        = ArgumentMode::REQUIRED;

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description
        );
        $parameter2 = $parameter->withMode($mode);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name, $parameter2->getName());
        self::assertSame($description, $parameter2->getDescription());
        self::assertFalse($parameter2->hasCast());
        self::assertSame(ArgumentMode::REQUIRED, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter2->getValueMode());
        self::assertEmpty($parameter2->getArguments());
        self::assertEmpty($parameter2->getValues());
        self::assertFalse($parameter2->hasFirstValue());
        self::assertFalse($parameter2->areValuesValid());
    }

    public function testValueMode(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $mode        = ArgumentValueMode::ARRAY;

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description
        );
        $parameter2 = $parameter->withValueMode($mode);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name, $parameter2->getName());
        self::assertSame($description, $parameter2->getDescription());
        self::assertFalse($parameter2->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::ARRAY, $parameter2->getValueMode());
        self::assertEmpty($parameter2->getArguments());
        self::assertEmpty($parameter2->getValues());
        self::assertFalse($parameter2->hasFirstValue());
        self::assertTrue($parameter2->areValuesValid());
    }

    public function testArguments(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $argument    = new Argument('test');
        $argument2   = new Argument('test2');

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description
        );
        $parameter2 = $parameter->withArguments($argument);
        $parameter3 = $parameter->withAddedArguments($argument2);
        $parameter4 = $parameter2->withAddedArguments($argument2);

        self::assertNotSame($parameter, $parameter2);
        self::assertSame($name, $parameter->getName());
        self::assertSame($description, $parameter->getDescription());
        self::assertFalse($parameter->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter->getValueMode());
        self::assertEmpty($parameter->getArguments());
        self::assertEmpty($parameter->getValues());
        self::assertFalse($parameter->hasFirstValue());
        self::assertTrue($parameter->areValuesValid());

        self::assertSame($name, $parameter2->getName());
        self::assertSame($description, $parameter2->getDescription());
        self::assertFalse($parameter2->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter2->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter2->getValueMode());
        self::assertNotEmpty($parameter2->getArguments());
        self::assertSame([$argument], $parameter2->getArguments());
        self::assertSame(['test'], $parameter2->getValues());
        self::assertSame('test', $parameter2->getFirstValue());
        self::assertTrue($parameter2->areValuesValid());

        self::assertSame($name, $parameter3->getName());
        self::assertSame($description, $parameter3->getDescription());
        self::assertFalse($parameter3->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter3->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter3->getValueMode());
        self::assertNotEmpty($parameter3->getArguments());
        self::assertSame([$argument2], $parameter3->getArguments());
        self::assertSame(['test2'], $parameter3->getValues());
        self::assertSame('test2', $parameter3->getFirstValue());
        self::assertTrue($parameter3->areValuesValid());

        self::assertSame($name, $parameter4->getName());
        self::assertSame($description, $parameter4->getDescription());
        self::assertFalse($parameter4->hasCast());
        self::assertSame(ArgumentMode::OPTIONAL, $parameter4->getMode());
        self::assertSame(ArgumentValueMode::DEFAULT, $parameter4->getValueMode());
        self::assertNotEmpty($parameter4->getArguments());
        self::assertSame([$argument, $argument2], $parameter4->getArguments());
        self::assertSame(['test', 'test2'], $parameter4->getValues());
        self::assertSame('test', $parameter4->getFirstValue());
        self::assertFalse($parameter4->areValuesValid());
    }

    public function testGetFirstValueIsEmptyStringWhenNoArguments(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description,
        );

        self::assertSame('', $parameter->getFirstValue());
    }

    public function testGetValuesReturnsEachRawValue(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $cast        = new Cast(type: CastType::int);
        $argument    = new Argument('1');
        $argument2   = new Argument('2');

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description,
            cast: $cast,
        );
        $parameter2 = $parameter->withArguments($argument, $argument2);

        self::assertEmpty($parameter->getValues());

        self::assertNotEmpty($parameter2->getValues());
        self::assertSame(['1', '2'], $parameter2->getValues());
    }

    public function testGetCastThrowsWhenNoCastSet(): void
    {
        $this->expectException(CliRoutingNoCastException::class);
        $this->expectExceptionMessage('No cast exists');

        $name        = self::NAME;
        $description = self::DESCRIPTION;

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description,
        );

        $parameter->getCast();
    }

    public function testAreValuesValid(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;
        $argument    = new Argument('1');
        $argument2   = new Argument('2');

        $parameter  = new ArgumentParameter(
            name: $name,
            description: $description,
        );
        $parameter2 = $parameter->withArguments($argument);
        $parameter3 = $parameter->withArguments($argument, $argument2);
        $parameter4 = $parameter3->withValueMode(ArgumentValueMode::ARRAY);
        $parameter5 = $parameter->withMode(ArgumentMode::REQUIRED);
        $parameter6 = $parameter3->withMode(ArgumentMode::REQUIRED);

        self::assertTrue($parameter->areValuesValid());
        self::assertTrue($parameter2->areValuesValid());
        self::assertFalse($parameter3->areValuesValid());
        self::assertTrue($parameter4->areValuesValid());
        self::assertFalse($parameter5->areValuesValid());
        self::assertFalse($parameter6->areValuesValid());
    }

    public function testValidateValuesException(): void
    {
        $this->expectException(CliRoutingArgumentValuesValidationException::class);

        $name        = self::NAME;
        $description = self::DESCRIPTION;

        $parameter = new ArgumentParameter(
            name: $name,
            description: $description,
            mode: ArgumentMode::REQUIRED,
        );

        $parameter->validateValues();
    }

    public function testValidateValues(): void
    {
        $name        = self::NAME;
        $description = self::DESCRIPTION;

        $parameter = new ArgumentParameter(
            name: $name,
            description: $description,
        );

        self::assertSame($parameter, $parameter->validateValues());
    }

    public function testIsProvidedAndHasFirstValue(): void
    {
        $parameter = new ArgumentParameter(name: self::NAME, description: self::DESCRIPTION);

        self::assertFalse($parameter->isProvided());
        self::assertFalse($parameter->hasFirstValue());

        $empty = $parameter->withArguments(new Argument(''));

        self::assertTrue($empty->isProvided());
        self::assertFalse($empty->hasFirstValue());

        $withValue = $parameter->withArguments(new Argument('value'));

        self::assertTrue($withValue->isProvided());
        self::assertTrue($withValue->hasFirstValue());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideAreValuesValidVectors')]
    public function testAreValuesValidVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): bool => RouteVectorFixture::argumentParameter((array) $input)->areValuesValid());
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideConstructVectors')]
    public function testConstructVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $input     = (array) $input;
            $parameter = new ArgumentParameter(
                name: (string) $input['name'],
                description: (string) $input['description'],
            );

            return [
                'name'        => $parameter->getName(),
                'description' => $parameter->getDescription(),
                'mode'        => $parameter->getMode()->name,
                'valueMode'   => $parameter->getValueMode()->name,
                'hasCast'     => $parameter->hasCast(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetCastVectors')]
    public function testGetCastVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): Cast {
            $input = (array) $input;

            return new ArgumentParameter(
                name: (string) $input['name'],
                description: (string) $input['description'],
            )->getCast();
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideGetFirstValueVectors')]
    public function testGetFirstValueVectors(array $case): void
    {
        self::assertVector($case, static function (mixed $input): array {
            $parameter = RouteVectorFixture::argumentParameter((array) $input);

            return [
                'isProvided'    => $parameter->isProvided(),
                'hasFirstValue' => $parameter->hasFirstValue(),
                'firstValue'    => $parameter->getFirstValue(),
                'values'        => $parameter->getValues(),
            ];
        });
    }

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('provideValidateValuesVectors')]
    public function testValidateValuesVectors(array $case): void
    {
        self::assertVector($case, static fn (mixed $input): array => RouteVectorFixture::argumentParameter((array) $input)->validateValues()->getValues());
    }

    public function testWithoutCastKeepsTheOriginal(): void
    {
        $parameter = new ArgumentParameter(name: 'name', description: 'description', cast: new Cast(CastType::string));

        self::assertFalse($parameter->withoutCast()->hasCast());
        self::assertTrue($parameter->hasCast());
    }
}
