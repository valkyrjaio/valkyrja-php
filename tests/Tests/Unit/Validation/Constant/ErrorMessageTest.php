<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Validation\Constant;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Tests\Unit\Abstract\TestCase;
use Valkyrja\Validation\Constant\ErrorMessage;

final class ErrorMessageTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function messageProvider(): array
    {
        return [
            'REQUIRED'           => ['This field is required.', ErrorMessage::REQUIRED],
            'INT_GREATER_THAN'   => ['This field value is too low.', ErrorMessage::INT_GREATER_THAN],
            'INT_LESS_THAN'      => ['This field value is too high.', ErrorMessage::INT_LESS_THAN],
            'IS_EMAIL'           => ['This field must be a valid email.', ErrorMessage::IS_EMAIL],
            'IS_EQUAL'           => ['This field must be the same.', ErrorMessage::IS_EQUAL],
            'IS_BOOL'            => ['This field must be a boolean.', ErrorMessage::IS_BOOL],
            'IS_EMPTY'           => ['This field must be empty.', ErrorMessage::IS_EMPTY],
            'IS_NUMERIC'         => ['This field must be numeric.', ErrorMessage::IS_NUMERIC],
            'IS_STRING'          => ['This field must be a string.', ErrorMessage::IS_STRING],
            'IS_NOT_EMPTY'       => ['This field must not be empty.', ErrorMessage::IS_NOT_EMPTY],
            'IS_NOT_EQUAL'       => ['This field must not be the same.', ErrorMessage::IS_NOT_EQUAL],
            'ENTITY_EXISTS'      => ['This field must match an existing entity.', ErrorMessage::ENTITY_EXISTS],
            'ENTITY_NOT_EXISTS'  => ['This field must not match an existing entity.', ErrorMessage::ENTITY_NOT_EXISTS],
            'STRING_ALPHA'       => ['This field must contain only letters.', ErrorMessage::STRING_ALPHA],
            'STRING_CONTAINS'    => ['This field must contain another string.', ErrorMessage::STRING_CONTAINS],
            'STRING_ENDS_WITH'   => ['This field must end with another string.', ErrorMessage::STRING_ENDS_WITH],
            'STRING_LOWERCASE'   => ['This field must be lowercase.', ErrorMessage::STRING_LOWERCASE],
            'STRING_MAX'         => ['This field is too long.', ErrorMessage::STRING_MAX],
            'STRING_MIN'         => ['This field is too short.', ErrorMessage::STRING_MIN],
            'STRING_REGEX'       => ['This field must match the regex.', ErrorMessage::STRING_REGEX],
            'STRING_STARTS_WITH' => ['This field must start with another string.', ErrorMessage::STRING_STARTS_WITH],
            'STRING_UPPERCASE'   => ['This field must be uppercase.', ErrorMessage::STRING_UPPERCASE],
        ];
    }

    #[DataProvider('messageProvider')]
    public function testMessage(string $expected, string $actual): void
    {
        self::assertSame($expected, $actual);
    }
}
