<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Http\Struct;

use BackedEnum;
use JsonException;
use LogicException;
use ReflectionMethod;
use UnitEnum;
use Valkyrja\Http\Message\Request\Contract\ServerRequestContract;
use Valkyrja\Http\Struct\Request\Contract\RequestStructContract;
use Valkyrja\Tests\Fixtures\Vector\VectorLoaderFixture;
use Valkyrja\Validation\Rule\Contract\RuleContract;

use function array_map;
use function array_values;
use function file_get_contents;
use function json_decode;
use function json_encode;
use function lcfirst;
use function preg_replace;
use function strrchr;
use function strtolower;
use function substr;

use const JSON_THROW_ON_ERROR;

/**
 * Checks that an enum declares the fields of a struct fixture from the vectors.
 */
final class StructVectorFixture
{
    /**
     * Get the path of a struct fixture in the Forseti checkout that the vectors come from.
     */
    public static function fixturePath(string $name): string
    {
        return VectorLoaderFixture::fixturePath('http', "struct/$name");
    }

    /**
     * Check that a response struct enum writes each fixture field under its output name.
     *
     * @param class-string<UnitEnum> $enum The enum
     *
     * @throws JsonException
     */
    public static function checkResponseStruct(string $fixture, string $enum): void
    {
        $fields = [];

        foreach ($enum::cases() as $case) {
            $fields[$case->name] = $case instanceof BackedEnum ? $case->value : $case->name;
        }

        self::check($fixture, $enum, 'fields', $fields);
    }

    /**
     * Check that a request struct enum declares each fixture field with the fixture's rules.
     *
     * @param class-string<RequestStructContract> $enum    The enum
     * @param ServerRequestContract               $request A request of the type the enum reads
     *
     * @throws JsonException
     */
    public static function checkRequestStruct(string $fixture, string $enum, ServerRequestContract $request): void
    {
        $name = static fn (UnitEnum $case): string => (string) ($case instanceof BackedEnum ? $case->value : $case->name);

        self::check($fixture, $enum, 'fields', array_map($name, $enum::cases()));
        self::check($fixture, $enum, 'listFields', new ReflectionMethod($enum, 'getListFields')->invoke(null), []);

        $rules = array_map(
            static fn (array $fieldRules): array => array_values(array_map(self::ruleName(...), $fieldRules)),
            $enum::getValidationRules($request)
        );

        self::check($fixture, $enum, 'rules', $rules, []);
    }

    /**
     * Throw when the enum's value for a fixture key differs from the fixture, or from the default of an absent key.
     *
     * @throws JsonException
     */
    private static function check(string $fixture, string $enum, string $key, mixed $actual, mixed $default = null): void
    {
        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents($fixture), true, flags: JSON_THROW_ON_ERROR);

        if (($data[$key] ?? $default) !== $actual) {
            throw new LogicException(
                "$enum does not match the `$key` of $fixture: " . json_encode($actual, JSON_THROW_ON_ERROR)
            );
        }
    }

    /**
     * Name a rule the way a struct fixture names it, so `NotEmpty` reads `not-empty`.
     */
    private static function ruleName(RuleContract $rule): string
    {
        $short = substr((string) strrchr($rule::class, '\\'), 1);

        return strtolower((string) preg_replace('/[A-Z]/', '-$0', lcfirst($short)));
    }
}
