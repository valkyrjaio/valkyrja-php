<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Http\Message\Header\Factory;

use Valkyrja\Http\Message\Header\Contract\HeaderContract;
use Valkyrja\Http\Message\Header\Header;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidHeaderParamException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidNameException;
use Valkyrja\Http\Message\Header\Throwable\Exception\HttpHeaderInvalidValueException;
use Valkyrja\Http\Message\Throwable\Exception\Abstract\HttpMessageInvalidArgumentException;

use function array_key_exists;
use function in_array;
use function is_string;
use function ord;
use function preg_match;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;

abstract class HeaderFactory
{
    /**
     * Marshal headers from $_SERVER.
     *
     * @param array<string, string|int|float|array<scalar>> $server
     *
     * @return array<lowercase-string, HeaderContract>
     */
    public static function marshalHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            self::marshalHeader($server, $headers, $key, $value);
        }

        return $headers;
    }

    /**
     * Filter a header value.
     *
     * @see http://en.wikipedia.org/wiki/HTTP_response_splitting
     */
    public static function filterValue(string $value): string
    {
        $length = strlen($value);
        $string = '';

        for ($i = 0; $i < $length; $i++) {
            $ascii = ord($value[$i]);

            // Detect continuation sequences
            if ($ascii === 13) {
                if (in_array(substr($value, $i + 1, 2), ["\n\t", "\n "], true)) {
                    $string .= $value[$i] . $value[$i + 1];
                    $i++;
                }

                continue;
            }

            if (self::isInvalidValueAscii($ascii)) {
                continue;
            }

            $string .= $value[$i];
        }

        return $string;
    }

    /**
     * Assert a param is a header.
     *
     * @throws HttpHeaderInvalidHeaderParamException for a param that is not a header
     *
     * @psalm-assert HeaderContract $param
     *
     * @phpstan-assert HeaderContract $param
     */
    public static function assertValidHeader(mixed $param): void
    {
        if (! $param instanceof HeaderContract) {
            throw new HttpHeaderInvalidHeaderParamException('Param must be header');
        }
    }

    /**
     * Assert a header value is valid.
     *
     * @throws HttpMessageInvalidArgumentException for invalid values
     */
    public static function assertValidValue(string $value): void
    {
        if (! self::isValidValue($value)) {
            throw new HttpHeaderInvalidValueException(sprintf('"%s" is not valid header value', $value));
        }
    }

    /**
     * Validate a header value.
     * Per RFC 7230, only VISIBLE ASCII characters, spaces, and horizontal
     * tabs are allowed in values; header continuations MUST consist of
     * a single CRLF sequence followed by a space or horizontal tab.
     *
     * @see http://en.wikipedia.org/wiki/HTTP_response_splitting
     */
    public static function isValidValue(string $value): bool
    {
        // Look for:
        // \n not preceded by \r, OR
        // \r not followed by \n, OR
        // \r\n not followed by space or horizontal tab; these are all CRLF attacks
        if (preg_match("#(?:(?:(?<!\r)\n)|(?:\r(?!\n))|(?:\r\n(?![ \t])))#", $value)) {
            return false;
        }

        // Non-visible, non-whitespace characters
        // 9 === horizontal tab
        // 10 === line feed
        // 13 === carriage return
        // 32-126, 128-254 === visible
        // 127 === DEL (disallowed)
        // 255 === null byte (disallowed)
        if (preg_match('/[^\x09\x0a\x0d\x20-\x7E\x80-\xFE]/', $value)) {
            return false;
        }

        return true;
    }

    /**
     * Assert whether or not a header name is valid.
     *
     * @see http://tools.ietf.org/html/rfc7230#section-3.2
     *
     * @throws HttpMessageInvalidArgumentException
     *
     * @psalm-assert non-empty-string $name
     *
     * @phpstan-assert non-empty-string $name
     */
    public static function assertValidName(string $name): void
    {
        if (! self::isValidName($name)) {
            throw new HttpHeaderInvalidNameException(sprintf('"%s" is not valid header name', $name));
        }
    }

    /**
     * Determine if a header name is valid.
     */
    public static function isValidName(string $name): bool
    {
        return preg_match('/^[a-zA-Z0-9\'`#$%&*+.^_|~!-]+$/D', $name)
            && $name !== '';
    }

    /**
     * Determine if a given ASCII character is an invalid header value character.
     */
    protected static function isInvalidValueAscii(int $ascii): bool
    {
        // Non-visible, non-whitespace characters
        // 9 === horizontal tab
        // 32-126, 128-254 === visible
        // 127 === DEL
        // 255 === null byte
        return ($ascii < 32 && $ascii !== 9)
            || $ascii === 127
            || $ascii > 254;
    }

    /**
     * Marshal headers from $_SERVER.
     *
     * @param array<string, string|int|float|array<scalar>> $server  The server variables
     * @param array<lowercase-string, HeaderContract>       $headers The headers
     * @param string|int|float|array<scalar>                $value   The value
     */
    protected static function marshalHeader(array $server, array &$headers, string $key, string|float|int|array $value): void
    {
        // Apache prefixes environment variables with REDIRECT_
        // if they are added by rewrite rules
        if (str_starts_with($key, 'REDIRECT_')) {
            $key = substr($key, 9);

            // We will not overwrite existing variables with the
            // prefixed versions, though
            if (array_key_exists($key, $server)) {
                return;
            }
        }

        if (static::isValidHttpHeader($key, $value)) {
            /**
             * @var non-empty-lowercase-string $name
             * @var string                     $value
             */
            $name           = str_replace('_', '-', strtolower(substr($key, 5)));
            $headers[$name] = new Header($name, $value);

            return;
        }

        if (static::isValidHttpContentHeader($key, $value)) {
            /** @var string $value */
            $name           = 'content-' . strtolower(substr($key, 8));
            $headers[$name] = new Header($name, $value);
        }
    }

    /**
     * Determine if a given server name is a valid http header.
     *
     * @param string|int|float|array<scalar> $value The value
     */
    protected static function isValidHttpHeader(string $name, string|float|int|array $value): bool
    {
        return is_string($value) && str_starts_with($name, 'HTTP_');
    }

    /**
     * Determine if a given server name is a valid http content header.
     *
     * @param string|int|float|array<scalar> $value The value
     */
    protected static function isValidHttpContentHeader(string $name, string|float|int|array $value): bool
    {
        return is_string($value) && str_starts_with($name, 'CONTENT_');
    }
}
