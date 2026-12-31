<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Tests\Unit\Http\Message\File\Enum;

use Valkyrja\Http\Message\File\Enum\UploadError;
use Valkyrja\Tests\Unit\Abstract\TestCase;

use const UPLOAD_ERR_CANT_WRITE;
use const UPLOAD_ERR_EXTENSION;
use const UPLOAD_ERR_FORM_SIZE;
use const UPLOAD_ERR_INI_SIZE;
use const UPLOAD_ERR_NO_FILE;
use const UPLOAD_ERR_NO_TMP_DIR;
use const UPLOAD_ERR_OK;
use const UPLOAD_ERR_PARTIAL;

final class UploadErrorTest extends TestCase
{
    public function testEachCaseHasTheValueThatPhpReports(): void
    {
        self::assertCount(8, UploadError::cases());
        self::assertSame(UPLOAD_ERR_OK, UploadError::OK->value);
        self::assertSame(UPLOAD_ERR_INI_SIZE, UploadError::INI_SIZE->value);
        self::assertSame(UPLOAD_ERR_FORM_SIZE, UploadError::FORM_SIZE->value);
        self::assertSame(UPLOAD_ERR_PARTIAL, UploadError::PARTIAL->value);
        self::assertSame(UPLOAD_ERR_NO_FILE, UploadError::NO_FILE->value);
        self::assertSame(UPLOAD_ERR_NO_TMP_DIR, UploadError::NO_TMP_DIR->value);
        self::assertSame(UPLOAD_ERR_CANT_WRITE, UploadError::CANT_WRITE->value);
        self::assertSame(UPLOAD_ERR_EXTENSION, UploadError::EXTENSION->value);
    }
}
