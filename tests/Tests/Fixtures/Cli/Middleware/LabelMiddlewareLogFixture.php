<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Fixtures\Cli\Middleware;

use function array_map;
use function array_search;
use function array_values;

/**
 * Records the label of each label middleware fixture that runs, and maps a vector label to its class.
 */
final class LabelMiddlewareLogFixture
{
    /**
     * The middleware fixture class of each vector label.
     *
     * @var array<string, class-string>
     */
    public const array CLASSES = [
        'first'  => FirstLabelMiddlewareFixture::class,
        'second' => SecondLabelMiddlewareFixture::class,
        'stop'   => StopLabelMiddlewareFixture::class,
    ];

    /**
     * @var list<string>
     */
    private static array $labels = [];

    /**
     * Record that the middleware with the label ran.
     */
    public static function record(string $label): void
    {
        self::$labels[] = $label;
    }

    /**
     * Clear the recorded labels.
     */
    public static function reset(): void
    {
        self::$labels = [];
    }

    /**
     * Get the recorded labels, in the order the middleware ran.
     *
     * @return list<string>
     */
    public static function getLabels(): array
    {
        return self::$labels;
    }

    /**
     * Get the middleware fixture class of each label.
     *
     * @param array<array-key, mixed> $labels The vector labels
     *
     * @return list<class-string>
     */
    public static function classesOf(array $labels): array
    {
        return array_map(static fn (mixed $label): string => self::CLASSES[(string) $label], array_values($labels));
    }

    /**
     * Get the label of each middleware fixture class.
     *
     * @param array<array-key, string> $classes The middleware classes
     *
     * @return list<string>
     */
    public static function labelsOf(array $classes): array
    {
        return array_map(static fn (string $class): string => (string) array_search($class, self::CLASSES, true), array_values($classes));
    }
}
