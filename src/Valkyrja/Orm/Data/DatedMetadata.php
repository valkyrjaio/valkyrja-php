<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Orm\Data;

use Valkyrja\Orm\Constant\DateFormat;

readonly class DatedMetadata
{
    /**
     * @param non-empty-string $format         The format for the created and modified date
     * @param non-empty-string $createdAtField The created at field
     * @param non-empty-string $updatedAtField The updated at field
     */
    public function __construct(
        public string $format = DateFormat::DEFAULT,
        public string $createdAtField = 'created_at',
        public string $updatedAtField = 'updated_at',
    ) {
    }
}
