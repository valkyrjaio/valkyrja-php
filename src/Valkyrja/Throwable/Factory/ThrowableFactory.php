<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Throwable\Factory;

use Throwable;

use function array_map;
use function implode;
use function md5;

class ThrowableFactory
{
    /**
     * Get the trace code for a throwable.
     *
     * @param Throwable $throwable The throwable
     */
    public static function getTraceCode(Throwable $throwable): string
    {
        return md5(implode("\n", [
            $throwable::class,
            $throwable->getFile() . ':' . $throwable->getLine(),
            ...array_map(static fn (array $frame): string => static::getFrameAsString($frame), $throwable->getTrace()),
        ]));
    }

    /**
     * Get a frame of a trace as a string, without the arguments of the call.
     *
     * @param array{args?: array<array-key, mixed>, class?: class-string, file?: string, function?: string, line?: int, type?: '->'|'::'} $frame The frame
     */
    protected static function getFrameAsString(array $frame): string
    {
        $file     = $frame['file'] ?? '';
        $line     = $frame['line'] ?? '';
        $class    = $frame['class'] ?? '';
        $function = $frame['function'] ?? '';

        return "$file:$line $class::$function";
    }
}
