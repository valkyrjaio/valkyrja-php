<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Vector\Trait;

use Closure;
use Error;
use LogicException;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionClass;
use Throwable;

use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_map;
use function count;
use function dirname;
use function hex2bin;
use function is_array;
use function ksort;
use function sort;
use function str_starts_with;
use function var_export;

use const DIRECTORY_SEPARATOR;
use const SORT_STRING;

trait VectorTrait
{
    /**
     * Run one vector case against a closure that calls this port's code and projects the result.
     *
     * @param array<string, mixed>  $case The case, as VectorLoaderFixture::provide() returns it
     * @param Closure(mixed): mixed $run  Calls the code with the input, and returns the projected result
     */
    protected static function assertVector(array $case, Closure $run): void
    {
        if (($case['declared'] ?? true) === true) {
            self::assertVectorCase($case, $run);

            return;
        }

        // A component that parity.json does not declare is a gap: its failures are reported, not failed.
        try {
            self::assertVectorCase($case, $run);
        } catch (Throwable $throwable) {
            $diff = $throwable instanceof ExpectationFailedException
                ? (string) $throwable->getComparisonFailure()?->getDiff()
                : '';

            self::markTestIncomplete('Gap: parity.json does not declare this component. ' . $throwable->getMessage() . $diff);
        }
    }

    /**
     * Replace each map whose only key is `hex` with the bytes that it holds.
     */
    protected static function decodeVectorBytes(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_keys($value) === ['hex']) {
            return hex2bin($value['hex']);
        }

        return array_map(self::decodeVectorBytes(...), $value);
    }

    /**
     * Run each step of a sequence on one object, and return the result of each step.
     *
     * @param list<array{call: string, args?: list<mixed>}> $steps   The steps of the case
     * @param (Closure(string, mixed): mixed)|null          $project Projects the result of one call
     *
     * @return list<mixed>
     */
    protected static function runVectorSteps(object $object, array $steps, Closure|null $project = null): array
    {
        $results = [];

        $last = count($steps) - 1;

        foreach ($steps as $index => $step) {
            $call = $step['call'] === 'toString' ? '__toString' : $step['call'];

            try {
                $result = $object->{$call}(...($step['args'] ?? []));
            } catch (Throwable $throwable) {
                // A throws or fails case applies to the last step only, so an earlier throw is a failure of its own.
                if ($index === $last) {
                    throw $throwable;
                }

                throw new LogicException("Step $index `{$step['call']}` threw " . $throwable::class . ' before the last step: ' . $throwable->getMessage(), 0, $throwable);
            }

            $results[] = $project !== null ? $project($step['call'], $result) : $result;
        }

        return $results;
    }

    /**
     * Assert a vector case whose list of strings the vector compares as a set, so the order does not count.
     *
     * @param array<string, mixed>          $case The vector case
     * @param callable(mixed): list<string> $run  Runs the operation on the case input
     */
    protected static function assertVectorSet(array $case, callable $run): void
    {
        if (is_array($case['expect'] ?? null)) {
            sort($case['expect'], SORT_STRING);
        }

        self::assertVector($case, static function (mixed $input) use ($run): array {
            $actual = $run($input);

            sort($actual, SORT_STRING);

            return $actual;
        });
    }

    /**
     * Run one vector case, and fail when the result differs from the case.
     *
     * @param array<string, mixed>  $case The case, as VectorLoaderFixture::provide() returns it
     * @param Closure(mixed): mixed $run  Calls the code with the input, and returns the projected result
     */
    private static function assertVectorCase(array $case, Closure $run): void
    {
        $input = $case['input'] ?? null;

        if (array_key_exists('throws', $case)) {
            try {
                $run($input);
            } catch (Throwable $throwable) {
                self::assertSame(
                    $case['throws'],
                    new ReflectionClass($throwable)->getShortName(),
                    'The operation threw the wrong throwable: ' . $throwable->getMessage()
                );

                return;
            }

            self::fail("Expected `{$case['throws']}`, and the operation did not throw");
        }

        if (($case['fails'] ?? false) === true) {
            try {
                $result = $run($input);
            } catch (Throwable $throwable) {
                self::assertFalse(
                    self::isConsumerError($throwable),
                    'The test itself failed, not the operation: ' . $throwable->getMessage()
                );

                return;
            }

            self::fail('Expected the operation to fail, and it returned ' . var_export($result, true));
        }

        $expected = $case['expect'] ?? null;
        $actual   = $run($input);

        if (($case['compare'] ?? 'exact') === 'subset') {
            $actual = self::subsetOfVector($expected, $actual);
        }

        self::assertSame(self::normalizeVector($expected), self::normalizeVector($actual));
    }

    /**
     * Report whether a throwable comes from the test rather than from the operation under test.
     */
    private static function isConsumerError(Throwable $throwable): bool
    {
        if ($throwable::class === LogicException::class) {
            return true;
        }

        // An error raised in the framework is the operation failing; one raised in the tests is a defect of the test.
        return $throwable instanceof Error
            && str_starts_with($throwable->getFile(), dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
    }

    /**
     * Keep only the keys of the actual result that the expected result lists.
     */
    private static function subsetOfVector(mixed $expected, mixed $actual): mixed
    {
        // A list and an empty map compare in full, so an extra element or key still fails.
        if (! is_array($expected) || ! is_array($actual) || $expected === [] || array_is_list($expected)) {
            return $actual;
        }

        $subset = [];

        foreach ($expected as $key => $value) {
            if (array_key_exists($key, $actual)) {
                $subset[$key] = self::subsetOfVector($value, $actual[$key]);
            }
        }

        return $subset;
    }

    /**
     * Sort the keys of every map, so that two maps compare equal regardless of key order.
     */
    private static function normalizeVector(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(self::normalizeVector(...), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
