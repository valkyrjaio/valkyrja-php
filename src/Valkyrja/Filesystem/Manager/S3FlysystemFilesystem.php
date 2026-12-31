<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Framework package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Filesystem\Manager;

use Override;

class S3FlysystemFilesystem extends FlysystemFilesystem
{
    /**
     * @inheritDoc
     */
    #[Override]
    protected function isChangeable(string $path): bool
    {
        // No S3 object exists at the path of a directory, so there is nothing to change
        return $this->flysystem->fileExists($path);
    }
}
