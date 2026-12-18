<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Param\Factory;

use function array_is_list;
use function array_shift;
use function explode;
use function implode;
use function is_array;
use function preg_match;
use function preg_match_all;
use function rawurldecode;
use function str_replace;
use function urlencode;

abstract class ParamFactory
{
    /**
     * Parse an application/x-www-form-urlencoded string into each name with the list of its values.
     *
     * @see https://url.spec.whatwg.org/#urlencoded-parsing
     *
     * @return array<array-key, non-empty-list<string>>
     */
    public static function getParsedUrlEncoded(string $input): array
    {
        $params = [];

        foreach (explode('&', $input) as $sequence) {
            if ($sequence === '') {
                continue;
            }

            $pair  = explode('=', $sequence, 2);
            $name  = static::getDecodedUrlEncoded($pair[0]);
            $value = static::getDecodedUrlEncoded($pair[1] ?? '');

            $params[$name][] = $value;
        }

        return $params;
    }

    /**
     * Serialize each name with the list of its values into an application/x-www-form-urlencoded string.
     *
     * @param array<array-key, list<string>> $params The params
     */
    public static function getUrlEncoded(array $params): string
    {
        $pairs = [];

        foreach ($params as $name => $values) {
            foreach ($values as $value) {
                $pairs[] = urlencode((string) $name) . '=' . urlencode($value);
            }
        }

        return implode('&', $pairs);
    }

    /**
     * Flatten a nested array into each bracket name with the list of its values.
     *
     * A list nested under a name takes the name with an empty bracket, and a map
     * nested under a name takes the name with each key in a bracket.
     *
     * @param array<array-key, mixed> $data The nested array
     *
     * @return array<array-key, non-empty-list<scalar|object|null>>
     */
    public static function getFlattened(array $data): array
    {
        $params = [];

        static::flattenInto($params, $data, null);

        return $params;
    }

    /**
     * Nest each bracket name with the list of its values into a tree.
     *
     * An empty bracket appends each value, and a later value replaces an earlier
     * value under any other name.
     *
     * @param array<array-key, list<scalar|object|null>> $params The params
     *
     * @return array<array-key, mixed>
     */
    public static function getNested(array $params): array
    {
        $tree = [];

        foreach ($params as $name => $values) {
            $segments = static::getNameSegments((string) $name);

            foreach ($values as $value) {
                $tree = static::getNestedInto($tree, $segments, $value);
            }
        }

        return $tree;
    }

    /**
     * Decode one name or value of an application/x-www-form-urlencoded string.
     */
    protected static function getDecodedUrlEncoded(string $input): string
    {
        return rawurldecode(str_replace('+', ' ', $input));
    }

    /**
     * Flatten a nested array into the params under a name prefix.
     *
     * @param array<array-key, non-empty-list<scalar|object|null>> $params The params
     * @param array<array-key, mixed>                              $data   The nested array
     * @param string|null                                          $prefix The name prefix
     *
     * @param-out array<array-key, non-empty-list<scalar|object|null>> $params
     */
    protected static function flattenInto(array &$params, array $data, string|null $prefix): void
    {
        $isList = $prefix !== null && array_is_list($data);

        /** @var scalar|object|array<array-key, mixed>|null $value */
        foreach ($data as $key => $value) {
            $name = match (true) {
                $prefix === null => (string) $key,
                $isList          => $prefix . '[]',
                default          => $prefix . '[' . $key . ']',
            };

            if (is_array($value)) {
                static::flattenInto($params, $value, $name);

                continue;
            }

            $params[$name][] = $value;
        }
    }

    /**
     * Get the segments of a bracket name.
     *
     * A name that is not a base followed by brackets is one segment.
     *
     * @return non-empty-list<string>
     */
    protected static function getNameSegments(string $name): array
    {
        if (preg_match('/^([^\[\]]+)((?:\[[^\[\]]*])+)$/', $name, $parts) !== 1) {
            return [$name];
        }

        preg_match_all('/\[([^\[\]]*)]/', $parts[2], $brackets);

        return [$parts[1], ...$brackets[1]];
    }

    /**
     * Nest a value into a tree under the segments of a name.
     *
     * @param array<array-key, mixed> $tree     The tree
     * @param non-empty-list<string>  $segments The segments
     * @param scalar|object|null      $value    The value
     *
     * @return array<array-key, mixed>
     */
    protected static function getNestedInto(array $tree, array $segments, string|int|float|bool|object|null $value): array
    {
        $segment = array_shift($segments);

        if ($segments === []) {
            $child = $value;
        } else {
            $branch = $segment !== '' && isset($tree[$segment]) && is_array($tree[$segment])
                ? $tree[$segment]
                : [];
            $child  = static::getNestedInto($branch, $segments, $value);
        }

        if ($segment === '') {
            $tree[] = $child;
        } else {
            $tree[$segment] = $child;
        }

        return $tree;
    }
}
