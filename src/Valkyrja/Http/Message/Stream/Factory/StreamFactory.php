<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Stream\Factory;

use Throwable;
use Valkyrja\Http\Message\Stream\Contract\StreamContract;
use Valkyrja\Http\Message\Stream\Enum\Mode;
use Valkyrja\Http\Message\Stream\Enum\ModeTranslation;
use Valkyrja\Http\Message\Stream\Enum\PhpWrapper;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamInvalidStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamReadException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamSeekException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamTellException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamStreamWriteException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnreadableStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnseekableStreamException;
use Valkyrja\Http\Message\Stream\Throwable\Exception\HttpStreamUnwritableStreamException;

use function fopen;
use function get_resource_type;
use function in_array;
use function is_resource;
use function str_contains;
use function str_starts_with;

abstract class StreamFactory
{
    /**
     * Get the resource stream.
     *
     * @param PhpWrapper|string $stream          The stream
     * @param Mode              $mode            [optional] The mode
     * @param ModeTranslation   $modeTranslation [optional] The mode translation
     *
     * @throws HttpStreamInvalidStreamException
     *
     * @return resource
     */
    public static function getResourceStream(
        PhpWrapper|string $stream = PhpWrapper::temp,
        Mode $mode = Mode::WRITE_READ,
        ModeTranslation $modeTranslation = ModeTranslation::BINARY_SAFE
    ) {
        $streamType = $stream instanceof PhpWrapper
            ? $stream->value
            : $stream;

        // PHP opens an in-memory stream as read only for these two modes
        if (self::isInMemory($streamType) && in_array($mode, [Mode::CREATE_WRITE, Mode::WRITE_CREATE], true)) {
            $mode = Mode::WRITE;
        }

        // Set the mode
        $fopenMode = $mode->value . $modeTranslation->value;

        // Open a new resource stream
        $resource = self::openStream($streamType, $fopenMode);

        static::validateStream($resource);

        return $resource;
    }

    /**
     * Determine if a given mode is writable.
     */
    public static function isModeWriteable(string $mode): bool
    {
        return str_contains($mode, 'x')
            || str_contains($mode, 'w')
            || str_contains($mode, 'c')
            || str_contains($mode, 'a')
            || str_contains($mode, '+');
    }

    /**
     * Determine if a given mode is readable.
     */
    public static function isModeReadable(string $mode): bool
    {
        return str_contains($mode, 'r')
            || str_contains($mode, '+');
    }

    /**
     * Get a stream as a string.
     */
    public static function toString(StreamContract $stream): string
    {
        // If the stream is not readable
        if (! $stream->isReadable()) {
            // Return an empty string
            return '';
        }

        try {
            // Rewind the stream to the start
            $stream->rewind();

            // Get the stream's contents
            return $stream->getContents();
        } catch (Throwable) {
            // Return a string
            return '';
        }
    }

    /**
     * Verify the stream is writable.
     */
    public static function verifyWritable(StreamContract $stream): void
    {
        // If the stream isn't writable
        if (! $stream->isWritable()) {
            // Throw a new runtime exception
            throw new HttpStreamUnwritableStreamException('Stream is not writable');
        }
    }

    /**
     * Verify the write result.
     *
     * @psalm-assert int   $result
     *
     * @phpstan-assert int $result
     */
    public static function verifyWriteResult(int|false $result): void
    {
        // If the write was not successful
        if ($result === false) {
            // Throw a runtime exception
            throw new HttpStreamStreamWriteException('Error writing to stream');
        }
    }

    /**
     * Verify the stream is seekable.
     */
    public static function verifySeekable(StreamContract $stream): void
    {
        // If the stream isn't seekable
        if (! $stream->isSeekable()) {
            // Throw a new runtime exception
            throw new HttpStreamUnseekableStreamException('Stream is not seekable');
        }
    }

    /**
     * Verify the seek result.
     *
     * @psalm-assert int<1, max>   $result
     *
     * @phpstan-assert int<1, max> $result
     */
    public static function verifySeekResult(int $result): void
    {
        // If the result was not a 0, denoting an error occurred
        if ($result !== 0) {
            // Throw a new runtime exception
            throw new HttpStreamStreamSeekException('Error seeking within stream');
        }
    }

    /**
     * Verify the stream is readable.
     */
    public static function verifyReadable(StreamContract $stream): void
    {
        // If the stream is not readable
        if (! $stream->isReadable()) {
            // Throw a runtime exception
            throw new HttpStreamUnreadableStreamException('Stream is not readable');
        }
    }

    /**
     * Verify the read result.
     *
     * @psalm-assert string   $result
     *
     * @phpstan-assert string $result
     */
    public static function verifyReadResult(string|false $result): void
    {
        // If there was a failure in reading the stream
        if ($result === false) {
            // Throw a runtime exception
            throw new HttpStreamStreamReadException('Error reading stream');
        }
    }

    /**
     * Verify the tell result.
     *
     * @psalm-assert int   $result
     *
     * @phpstan-assert int $result
     */
    public static function verifyTellResult(int|false $result): void
    {
        // If the tell is not an int
        if ($result === false) {
            // Throw a runtime exception
            throw new HttpStreamStreamTellException('Error occurred during tell operation');
        }
    }

    /**
     * Validate a stream resource.
     *
     * @psalm-assert resource $resource
     *
     * @phpstan-assert resource $resource
     */
    public static function validateStream(mixed $resource): void
    {
        if (! self::isStream($resource)) {
            throw new HttpStreamInvalidStreamException('Invalid stream provided');
        }
    }

    /**
     * Open a stream.
     *
     * @return resource|false
     */
    private static function openStream(string $filename, string $mode)
    {
        return fopen($filename, $mode);
    }

    /**
     * Determine if a stream is held in memory.
     */
    private static function isInMemory(string $stream): bool
    {
        return str_starts_with($stream, PhpWrapper::memory->value)
            || str_starts_with($stream, PhpWrapper::temp->value);
    }

    /**
     * Check if a resource is a valid stream resource.
     */
    private static function isStream(mixed $resource): bool
    {
        return is_resource($resource) && get_resource_type($resource) === 'stream';
    }
}
